# CLAUDE.md — Ekkon

Interne Hinweise für die Arbeit an Ekkon (Entwickler + KI-Assistenten).
Die Kurzfassung für Modul-Autoren steht in [EKKON.md](../../EKKON.md).

Ekkon ist **kein Fachmodul, sondern die Laufzeit für wiederkehrende Aufgaben**. Fachmodule
melden ihre Tasks bei der Registry an und nutzen Protokoll, Sperren und Benachrichtigungen.
Seit 2026-09 fester Bestandteil des Cores: Code hier in `app/Ekkon/`, Views in
`resources/views/ekkon/` (Namensraum `ekkon::`), Routen in `routes/ekkon.php`, Konfiguration
in `config/ekkon.php`, Migrationen zwischen denen des Cores. Pfadangaben `src/…` weiter unten
meinen `app/Ekkon/…`.

⚠️ **Altnamen:** Fachmodule erben zum Teil noch von `Intranet\Modules\Ekkon\…` (altes Paket
`do1emu/module-ekkon`). `Altnamen.php` bildet das per `class_alias` ab; der Provider bindet die
TaskRegistry unter BEIDEN Namen auf dieselbe Instanz. Wer hier eine Klasse umbenennt oder
verschiebt, bricht diese Module. Liegt das alte Paket noch MIT Code in `vendor/`, hält sich der
Core-Provider komplett zurück (`Altnamen::altesPaketAktiv()`).

⚠️ **Migrationen** tragen dieselben Dateinamen wie im alten Paket – auf bestehenden Instanzen
gelten sie dadurch als gelaufen. Nicht umbenennen.

```bash
php artisan ekkon:task <Gruppe/Name>   # einen Task von Hand starten
```

## Der Task-Vertrag

Ein Task erbt von `EkkonTask` (`src/Tasks/EkkonTask.php`) und liefert:

- `schedule()` — Cron-Ausdruck
- `run(): array` — die eigentliche Arbeit

Darin:

| Aufruf | Wirkung |
|---|---|
| `$this->msg(...)` | Klartext ins Protokoll |
| `$this->debug[...]` | strukturierte Daten zum Lauf |
| `$this->benachrichtige(...)` | Meldung an die Routing-Tabelle |

⚠️ Die Registry hält Tasks als **Singleton** — `resetChannels()` leert die Kanäle vor jedem Lauf.
Ohne das schleppt ein Task Meldungen des Vorlaufs mit.

`TaskRegistry::addSource($dir, $ns, $paket)` meldet die Tasks eines Fachmoduls an
(`src/Support/TaskRegistry.php`). Die Registry wird mit **`singletonIf`** gebunden — dieselbe
Provider-Reihenfolge-Falle wie im Core: Paket-Provider laufen **vor** dem `AppServiceProvider`,
ein hartes `singleton` würde die bereits gefüllte Registry mit einer leeren überschreiben.

## Läufe und Sperren

`TaskRunner` (`src/Support/TaskRunner.php`) schreibt jeden Lauf nach `ekkon_task_runs`
(Status, Dauer, `messages`, `debug`) und sperrt gegen Überlappung.

⚠️ **`lockSeconds()` muss länger sein als der längste Lauf** (Default 600 s). Sonst verfällt die
Sperre mitten im Lauf, ein zweiter Lauf startet parallel und beide schreiben dieselben
Schlüssel — der Fehler sieht dann wie ein Datenproblem aus, nicht wie ein Sperrproblem.

**Aufbewahrung:** `debug` nur für die letzten **10 Läufe** je Task (`TaskRunner::pruneDebug`),
die Lauf-Historie **14 Tage** (Scheduler-Eintrag im `EkkonServiceProvider`).
Ein auffälliger Lauf eines Minuten-Tasks ist also schnell weg — vorher rauskopieren.

## Benachrichtigungen

Das Routing passiert beim **Anlegen** (`src/Services/Benachrichtiger.php`), der Versand ist
bewusst dumm (`src/Tasks/Notifications/SendNotifications.php`).

- Kein `if ($meldungsart === …)` im Versand — Fallunterscheidung gehört in die Routing-Tabelle.
- **Zusätzliche Zustellwege** (seit 2026-12-09, `Services/Zustellwege`): Module melden im `boot()` einen
  Typ samt Zustellfunktion an (erster: `kira` aus dem RAV-KI-Modul = Hinweis im Teams-Chat der Person).
  Ziel wählt man wie bei Mail, es kommt als Mailadresse in `ziel`. `mail`/`teams`/`ohne`/`keins` sind
  reserviert. Versand: `SendNotifications::zustellen` → `default` fragt die Zustellwege.
- Meldungsarten deklariert der Task selbst (`public array $meldungsarten`); die Maske bietet
  nur diese an.
- Teams läuft über einen **Workflow**, nicht über den klassischen Connector (der ist abgekündigt).
- Zustellung über eigene Tabelle + Task, bewusst **nicht** über die Laravel-Queue.
- Liegengebliebene Meldungen (`failed`, `ohne_ziel`) meldet der Provider an die **Glocke** des
  Cores (`App\Support\Hinweise`, `hinweiseAnmelden()`), nur für Admins. Ohne die Klasse
  (älterer Core) passiert nichts.

## Webhook-Eingang

`POST /webhooks/ekkon/{schluessel}` (Route `ekkon.webhook.empfangen`, bewusst OHNE `web`-Middleware:
keine Session, kein CSRF; Drossel 600/min – Carrier-Push-Dienste schicken je Ereignis eine Nachricht,
in Wellen). Der Schlüssel in der URL ist das Passwort, unbekannt/inaktiv
→ 404. Alles wird roh gespeichert (`ekkon_webhook_eingaenge`: Header ohne Authorization/Cookie, Body
bis 1 MB, IP gekürzt); Admin-Seite „Webhook-Eingang" zeigt und löscht. Fachlogik (z. B. Sally.io-
Zusammenfassungen nach Titel routen) kommt als Task obendrauf, nicht in den Empfang.

**Signatur (optional je Quelle, seit 13.10.2026):** Admin-Seite → „Signatur einschalten" erzeugt
`signatur_geheimnis` (verschlüsselt, einmal angezeigt). Dann nur noch Aufrufe mit
`X-Intranet-Zeit` (Unix-Sekunden, ±300 s) und `X-Intranet-Signatur: sha256=<HMAC-SHA256(geheimnis,
zeit + "." + body)>`, jede Signatur nur einmal (Cache) → sonst 401/409. Nur für Absender, die selbst
signieren können (eigene Skripte); DHL/Sally können es nicht und bleiben beim URL-Schlüssel.
Das Lebenszeichen (GET) ist davon nicht betroffen.

Erster Task darauf (liegt im **RAV-Fachmodul `module-ekkon-jtl`**, nicht hier — die Basis bleibt
firmenneutral): `Webhooks/SallyZusammenfassung` (alle 5 Min): erkennt Sally-Eingänge am Inhalt
(`recordingSummaryId` + `appointmentSubject`), macht je Termin-Titel eine Meldungsart `sally-<slug>`
(WG/AW-Präfixe entfernt; Liste entsteht aus den bisher gesehenen Titeln → erster Eingang landet auf
`ohne_ziel`, danach Route anlegen). Benachrichtigungen tragen seitdem optional `html`: Mail = HTML +
Klartext (`VorlagenMailer` mit `$textWerte`), Teams = Markdown (`SupportHtmlText`).

## Anhang an einer Benachrichtigung (Datei nach Teams/Mail)

`benachrichtige(…, anhang: ['name' => 'x.docx', 'inhalt' => $bytes])` legt die Datei einmal unter
`storage/app/ekkon/anhaenge/<JJJJ-MM>/` ab; alle Zielzeilen zeigen darauf (`anhang_pfad`/`anhang_name`).
Mail hängt sie an (`VorlagenMailer::senden(…, anhaenge: …)`, der Ausgangskorb speichert sie mit).
Teams: Eine Adaptive Card kann keine Datei tragen – `TeamsWebhookClient` schickt sie **Base64 im Feld
`datei`** neben `type`/`attachments` mit. Der Workflow muss sie selbst ablegen, sonst ignoriert er das
Feld stillschweigend. Prune nach 14 Tagen löscht die Datei, sobald keine Zeile mehr darauf zeigt.

**Workflow in Power Automate erweitern** (Teams-Kanal → ⋯ → Workflows → den vorhandenen „Post to a
channel when a webhook request is received" bearbeiten):
1. Trigger „When a Teams webhook request is received" behalten. Beim JSON-Schema nichts ändern
   (Zusatzfelder kommen über `triggerBody()` trotzdem durch).
2. Vor „Post card in a chat or channel" einen Schritt **Bedingung**: `empty(triggerBody()?['datei'])`
   ist gleich `false`.
3. Im Ja-Zweig **SharePoint → „Datei erstellen"**: Websiteadresse = SharePoint-Site des Teams,
   Ordnerpfad = `/Freigegebene Dokumente/<Kanalname>` (Kanalordner), Dateiname =
   `triggerBody()?['datei']?['name']`, Dateiinhalt = `base64ToBinary(triggerBody()?['datei']?['inhalt'])`.
4. Danach der bisherige Post-Schritt; optional im Kartentext den Link aus „Datei erstellen"
   (`outputs('Datei_erstellen')?['body/{Link}']`) ergänzen. Die Datei ist im Reiter **Dateien** des
   Kanals sichtbar.
5. Grüner HTTP-Status beweist nichts (s. `TeamsWebhookClient`): Nach dem Umbau eine echte Meldung
   auslösen und im Kanal nachsehen (Benachrichtigungen → „nochmal senden").

Soll im Kanal **nur der Link** statt der ganzen Karte stehen (Sally-Daily): den Block „Attachments is
null" samt Post-Card entfernen; im Ja-Zweig nach „Datei erstellen" **Teams → „Nachricht in einem Chat
oder Kanal posten"** mit `triggerBody()?['titel']` + Link; im Nein-Zweig dieselbe Aktion mit
`triggerBody()?['text']`. Der Umschlag trägt `titel` und `text` dafür flach neben `attachments`.
„Datei erstellen" liefert **keinen** Link, nur `body/Path` – der Link wird gebaut, `?web=1` öffnet
die Datei in Word Online statt sie herunterzuladen (so läuft es seit 22.09.2026 im Daily-Kanal):
`concat('<a href="SITE/', replace(outputs('Datei_erstellen')?['body/Path'], ' ', '%20'), '?web=1">Zusammenfassung als Word-Dokument</a>')`

Erster Nutzer: `SallyZusammenfassung` (RAV, `module-ekkon-jtl`) baut die Zusammenfassung per PhpWord
als `.docx` (`Support/SallyWordDokument`).

## Teams über Graph (Chat-ID statt Webhook) – echte Dateikarte

Power Automate kann in **Besprechungschats** nicht posten (Office-365-Groups-Connector: nur `groups`;
generische HTTP-Aktion = Premium) und eine Datei nie als Dateikarte anhängen. Deshalb zweiter Weg:
`ekkon_teams_channels.chat_id` gesetzt → `TeamsGraphClient` postet direkt über Microsoft Graph im
Namen des verbundenen Kontos (`ekkon_graph_konten`, Refresh-Token verschlüsselt, `GraphKontoVerbindung`
erneuert den Access-Token stündlich). Anhang: Upload ins **OneDrive des Bots** (`/me/drive`, Ordner `Intranet-Anhaenge`, Scope
`Files.ReadWrite`), Organisationslink (`/createLink`, edit, organization; **dessen webUrl wird contentUrl der Karte**, die direkte
Dateiadresse gäbe anderen „Zugriff verweigert") und als `reference`-Anhang mit
der GUID aus dem eTag an die Nachricht – genau wie beim manuellen Teilen in Teams, öffnet dort. Kein
SharePoint-Ordner mehr nötig (Emanuels Entscheidung 22.09.2026; die Spalte `ablage_url` bleibt ungenutzt).
Mit Datei bleibt die Nachricht kurz (Titel + Fakten + Karte); ohne Datei Text/HTML wie bisher.

Ziel-ID: Chat `19:…@thread.v2` (Link auf eine Nachricht kopieren), Team-Kanal `<Team-GUID>/19:…@thread.tacv2`,
**Person** = ihre E-Mail-Adresse: dann legt Graph den 1:1-Chat zwischen verbundenem Konto und Person an
(`POST /chats`, oneOnOne, ID einen Tag gecacht). Das verbundene Konto darf ein neutraler M365-Benutzer
sein; er braucht eine Teams-Lizenz und Mitgliedschaft in den Ziel-Chats (OneDrive kommt mit der Lizenz).
Einmalig in der Entra-App der Anmeldung: Umleitungs-URI `…/modules/ekkon/benachrichtigungen/microsoft/callback`
und delegierte Berechtigungen `offline_access`, `Chat.ReadWrite`, `ChannelMessage.Send`, `Files.ReadWrite`, `Sites.ReadWrite.All`,
`Team.ReadBasic.All`, `Channel.ReadBasic.All` (letztere für „Zugriffe anzeigen": `GraphAuskunft` listet Chats,
Teams/Kanäle und Sites samt IDs/Bibliotheks-URLs zum Kopieren)
(Admin-Zustimmung). Danach Benachrichtigungen → Teams-Channels → „Microsoft-Konto verbinden".
„Test senden" postet auf diesem Weg eine Nachricht mit kleiner Textdatei. Refresh-Token ungültig
(Passwortwechsel, Entzug) → `letzter_fehler` in der Maske, neu verbinden.

## Teams-Chat-Eingang (Lauscher)

Was andere dem Bot-Konto in Teams schreiben, holt `TeamsLauscher` per Graph ab: eine Runde = `GET
/me/chats?$expand=lastMessagePreview` (ein Aufruf), dann nur für Chats mit Neuem seit dem Stand
(`ekkon_teams_chat_stand`) die Nachrichten. Fremde Nachrichten landen in `ekkon_teams_nachrichten`
(HTML + Klartext, Anhänge als Liste) und feuern **`App\Ekkon\Events\TeamsNachrichtEmpfangen`** –
dort hängt sich die Fachlogik ein (später: KI). Antworten über
`TeamsGraphClient::nachrichtPosten($chatId, $html)`; die Admin-Seite „Teams-Chat" zeigt alles und
kann von Hand antworten. Eigene Nachrichten des Bots und Systemnachrichten werden übersprungen;
beim ersten Blick auf einen Chat nur die letzten 10 Minuten.

**Bewusst kein Ekkon-Task** (Emanuels Entscheidung, 22.09.2026): Der Lauscher läuft als Dauerdienst
`php artisan teams:lauschen` (alle 5 s; `--einmal` zum Testen) unter systemd. Er beendet sich nach
`--max-laufzeit` (Standard 1 h) selbst, systemd startet ihn neu – so greift ein Deploy spätestens nach
einer Stunde; sofort mit `systemctl restart intranet-teams`. Bei Fehlern verdoppelt er die Pause bis 5 min.

```ini
# /etc/systemd/system/intranet-teams.service  (RAV: PHP 8.5 aus Plesk, Benutzer rav)
[Unit]
Description=Intranet Teams-Lauscher
After=network-online.target

[Service]
User=rav
WorkingDirectory=/pfad/zum/intranet
ExecStart=/opt/plesk/php/8.5/bin/php artisan teams:lauschen
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

`systemctl daemon-reload && systemctl enable --now intranet-teams`, Log: `journalctl -u intranet-teams -f`.
`deploy.sh` startet ihn neu, wenn `DIENSTE="intranet-teams"` in der `deploy.env` steht (sudoers-Regel).

**KI-Antworten (DeutschlandGPT):** Listener `Listeners/KiAntwortet` auf `TeamsNachrichtEmpfangen`
schickt Verlauf (letzte 12 Nachrichten des Chats + Antworten) an `Services/KiClient` – OpenAI-
kompatibel, Basis `https://api.deutschlandgpt.de/v2`, `POST /chat/completions`, `GET /models`,
Bearer-Token. Einstellungen in `settings` (Ekkon → Teams-Chat): URL, Schlüssel (verschlüsselt),
Modell (Liste per „Modelle laden"), Systemprompt, Schalter „aktiv", „Gruppen nur bei @-Erwähnung"
(`bot_erwaehnt` aus den `mentions` der Nachricht). 1:1-Chats werden immer beantwortet. Fehler →
`verarbeitung = Fehler: …` und eine kurze Entschuldigung im Chat. „Schreibt gerade": Graph hat für
Benutzerkonten keinen Tipp-Indikator → 👀-Reaktion (`setReaction`) + Platzhalter „…", der per
`PATCH …/messages/{id}` durch die Antwort ersetzt wird. Der Aufruf läuft im Lauscher-Prozess
(blockiert dessen Schleife bis zu 90 s) – bei viel Verkehr auf eine Queue umstellen.
**Spezialanwendung (Custom GPT):** per API nicht direkt befragbar (OpenAPI-Spec geprüft 22.09.2026: kein Feld
in /chat/completions, /responses, /anthropic/v1/messages). `KiClient` übernimmt stattdessen `instructions`
+ `modelId` (UUID → Modell-Kennung über /models/all) aus `GET /custom-gpts/{id}` (10 min Cache) und holt
Kontextwissen per `POST /document-folders/{id}/search` (6 Treffer, max. 12k Zeichen) in den Systemprompt.
Einstellungen `ekkon.ki.spezialanwendung` / `ekkon.ki.ordner`; beide müssen im Dashboard für den Key
freigegeben sein (Custom-GPT-/Ordnerberechtigungen, Enterprise).
**Intranet-Wissen:** `Support/Wissensquellen` – Module melden `anmelden(name, fn($frage, ?$benutzer, $limit))`
an (Wiki: `WikiWissen`, Stichwortsuche mit Rollenfilter über `Rechte::rollenIds`). `KiAntwortet` ordnet den
Teams-Absender über `users.microsoft_id` zu; ohne Konto bekommt die Quelle `null` und darf nur Allgemeines
liefern. Schalter `ekkon.ki.wissensquellen`. Intranet-Treffer kommen vor den Ordner-Treffern, gemeinsam
max. 12k Zeichen.

## Sicherheitsschalter

Ohne **`EKKON_TASKS_ENABLED=true`** läuft **kein** Task — auch nicht „jetzt ausführen" in der
Oberfläche und auch nicht `artisan ekkon:task`. In Entwicklungsumgebungen bewusst nicht setzen.

Der Laravel-Scheduler braucht außerdem genau **einen** Cron-Eintrag
(`* * * * * php artisan schedule:run`) — ohne ihn läuft kein Task.

⚠️ Cron kann denselben Eintrag zweimal in einer Sekunde starten, wenn er hinkt und eine Minute
nachholt (RAV 2026-10-21: Runde 67 s, Abhilfe `systemctl restart cron`). Der Core lässt je Minute
nur einen `schedule:run` durch (`App\Support\SchedulerTakt`, Tabelle `scheduler_takt`) und meldet
einen unregelmäßigen oder stehenden Takt an die Glocke; Kasten „Cron-Takt" auf Ekkon → Aufgaben.

## MSSQL: immer über PDO_ODBC

Nie nativ, sondern über `MSSQL_ODBC_DSN` — so haben alle Umgebungen dieselben Treiber-Macken.
Bekannte Fallen:

- SQL-`NULL` kommt als **Leerstring** an, Zahlen als String. `=== null` läuft ins Leere, ein
  `UPDATE` trifft dann lautlos 0 Zeilen → Rohzeile an der Grenze normalisieren und die Wirkung
  per `COUNT` prüfen.
- Rohe `datetime`-Spalten in einem größeren SELECT können den Puffer zerlegen (die
  *Nachbar*-Spalte kommt mit Binärmüll zurück) → `CONVERT(varchar(19), …, 120)` nutzen.
- `[` ist im `LIKE`-Muster ein Sonderzeichen: `LIKE '[%'` matcht lautlos **nichts**.
  JSON-Array-Prüfung stattdessen über `LEFT(LTRIM(x),1) = '['`.
- Ein nicht indexfähiger Vergleich (z. B. `REPLACE()` um die Spalte) kippt einen Seek in einen
  Vollscan; bei leerer Treffermenge fehlt zusätzlich der frühe Abbruch. Dann in zwei Schritte
  zerlegen statt eine große Abfrage zu bauen.
