# Changelog

Alle nennenswerten Änderungen am **Core** der modularen Intranet-Plattform.
Das Format orientiert sich an [Keep a Changelog](https://keepachangelog.com/de/1.1.0/);
Datumsangaben nach ISO (JJJJ-MM-TT). Module (z. B. `do1emu/module-news`,
`do1emu/module-userimport`) pflegen ihre Änderungen in ihren eigenen Repositories.

## [Unveröffentlicht]

## [1.8.0] – 2026-12-18

### Hinzugefügt
- Seitenleiste: Menüpunkte können Unterpunkte zur Laufzeit liefern (`ModuleManifest::item(…, unterpunkte: fn () => [...])`, je Eintrag `label`, `url`, `aktiv`, `punkt`). Sie stehen aufklappbar unter dem Punkt; offen, wenn einer aktiv ist, sonst merkt sich der Browser den Zustand. Erster Nutzer: Projekte zeigt alle Projekte.

## [1.7.1] – 2026-12-11

### Behoben
- Ekkon-Übersicht: Das Fenster „Logs“ lädt sich neu, sobald ein darin als laufend gezeigter Lauf fertig ist – vorher drehte der Kreis bis zum Neuladen der Seite.

## [1.7.0] – 2026-12-09

### Hinzugefügt
- Ekkon-Benachrichtigungen: Module können eigene Zustellwege anmelden (`App\Ekkon\Services\Zustellwege`). Sie erscheinen im Routen-Formular als weiterer Typ, das Ziel wird wie bei Mail gewählt; der Versand-Task fragt sie für jeden Typ außer Mail und Teams.

## [1.6.2] – 2026-12-09

### Geändert
- Ekkon-Taskliste: ⌀-Dauer als erste Spalte, Aktionen (ausführen, pausieren, Einstellungen, Logs, Warnungen) direkt hinter dem Tasknamen statt am Zeilenende; Dauer, Task und Aktionen bleiben schmal, Zeilen abwechselnd hinterlegt – bei breitem Fenster ist klar, welcher Wert zu welchem Task gehört.

## [1.6.1] – 2026-12-06

### Geändert
- `backup.sh`: weitere Datenbanken desselben DB-Benutzers über `BACKUP_DATENBANKEN` (je eigene Snapshot-Reihe mit Pfad `/<name>.sql`); Ausdünnen gruppiert jetzt nach Host, Tags **und** Pfad, damit sich die Datenbanken nicht gegenseitig verdrängen.

## [1.6.0] – 2026-12-06

### Hinzugefügt
- `backup.sh`: Sicherung einer Instanz mit restic – Datenbank per `mysqldump`, `.env`, `storage/app`, `composer.json`/`.lock` –, verschlüsselt und dedupliziert, mit Ausdünnen alter Stände und optionaler Datenstichprobe (`--pruefen`). Einstellungen in der nicht versionierten `backup.env` (Vorlage `backup.env.example`).

## [1.5.0] – 2026-12-04

### Hinzugefügt
- Ekkon-Übersicht: Schalter **gruppiert** (Standard an, wird gemerkt). Ohne Gruppierung stehen alle Tasks in einer Liste nach dem nächsten Lauf, mit Modul-Spalte, und ein Suchfeld erscheint (filtert ab 3 Zeichen ohne Enter). Die Zeile liegt dafür in `ekkon::tasks.teil-zeile`.

## [1.4.3] – 2026-12-04

### Geändert
- Ekkon-Übersicht: Als „läuft" gilt auch, was in den letzten 8 s gestartet ist – so zeigt der 5-s-Puls alle Tasks einer Minute als laufend, auch die, die nach einer Sekunde schon fertig sind.

## [1.4.2] – 2026-12-04

### Geändert
- Ekkon-Übersicht: laufende Tasks werden nicht mehr vorgezogen – es zählt allein der nächste Lauf.

## [1.4.1] – 2026-12-04

### Geändert
- Ekkon-Übersicht: laufende Tasks stehen in ihrer Karte ganz oben. Jede Zeile, deren letzter Lauf sich seit der vorigen Aktualisierung geändert hat, blinkt kurz grün auf – auch Läufe, die schneller fertig waren, als der 5-s-Puls sie als „läuft" sehen konnte.

## [1.4.0] – 2026-12-04

### Geändert
- **Ekkon: Detailseite durch Fenster ersetzt.** Neue Spalten in der Übersicht: Warnungen (Fehler in den letzten 10 Läufen, Zahl + Farbe), Einstellungen (Zahnrad) und Logs (Liste); beide öffnen ein Fenster, das seinen Inhalt per AJAX lädt (`task.einstellungen.teil`, `task.logs`; Blättern und „alle Läufe" laden im Fenster nach, Skripte eingebetteter Fachmodul-Einstellungen laufen mit). `task.show` bleibt als Adresse und leitet auf `?task=…&ansicht=einstellungen|logs` um, das Fenster öffnet sich dann von selbst – Links und Rückleitungen der Fachmodule funktionieren weiter.
- **Sortierung nach nächstem Lauf** je Karte (pausierte am Ende), ohne Kategorie-Zwischenüberschriften; beim Live-Update gleiten Zeilen an ihren neuen Platz (FLIP-Animation).
- Filterknopf **Warnungen** in der Zählerleiste.

### Entfernt
- Selbsttests `Demo/Ping` und `Mssql/Ping`.

## [1.3.0] – 2026-12-04

### Hinzugefügt
- **Ekkon-Aufgaben live:** Die Übersicht fragt alle 5 s einen leichten Puls ab (`module.ekkon.puls`: höchste Lauf-ID + laufende Tasks) und lädt Zähler und Tabelle nur bei Änderung neu. Laufende Tasks sind grün hinterlegt, das Läufer-Symbol rennt, „läuft N s" zählt mit.
- **Manueller Lauf im Fenster:** „Jetzt ausführen" auf der Übersicht bleibt auf der Seite und zeigt Verlauf und Ergebnis (Meldungen, JSON, Debug) in einem Modal. `task.run` antwortet bei `Accept: application/json` mit den Abfrage-Adressen, `task.stand` liefert das Ergebnis des fertigen Laufs gleich mit.

## [1.2.0] – 2026-12-04

### Geändert
- **Ekkon-Aufgaben kompakt:** statt großer Kacheln eine Zeile je Task (Statuspunkt, letzter/nächster Lauf, Läufe, ⌀-Dauer, Symbole für Ausführen/Pause), Module in zwei Spalten. Oben Zähler-Leiste als Filter (Fehler/Pausiert/OK/Nie gelaufen) und Suche; Filter und auf-/zugeklappte Module merkt sich der Browser. Der Cron-Takt ist im Normalfall nur noch eine Zeile, der große Kasten erscheint nur bei Problemen.

## [1.1.1] – 2026-12-04

### Geändert
- **deploy.sh: Zusammenfassung am Ende:** Ganz unten steht farbig, welche Core- und Modulversionen sich bewegt haben (grün alt → neu, grau unverändert, gelb entfernt). Bewegt sich nichts, folgt der Hinweis, dass Packagist/VCS hinterherhinken kann.

## [1.1.0] – 2026-11-29

### Hinzugefügt
- **2FA: Mail-Code statt Authenticator-App:** Auf der Code-Abfrage führt „Kein Zugriff auf die App? Code per E-Mail" für diese Anmeldung zum Mail-Code (Sitzungsmerker `two_factor_per_mail`, Routen `two-factor.per-mail`/`per-app`); die App lässt sich danach im Profil neu einrichten.
- **Briefanrede je Benutzer:** neue Spalte `users.anrede` (z. B. „Frau Dr. Muster"), gesetzt von Importen; leer = unbekannt. Module nutzen sie für persönliche Mails und fallen ohne sie auf eine neutrale Anrede zurück.
- **„Antworten an" für Vorlagen-Mails:** `VorlagenMailer::senden(..., antwortAn: [adresse, name])` setzt den Reply-To-Header – für Mails, die im Namen einer Person gehen.
- **Mail-Platzhalter `{{ konto_einrichten }}`:** in jeder Mailvorlage verfügbar (nicht im Rahmen). Hat der Empfänger noch kein Passwort und meldet sich nicht über Microsoft an, erscheint ein gelb markierter Absatz mit Anleitung und Link „Passwort festlegen"; sonst bleibt er leer. Der Link (`konto.einrichten`, signiert, ohne Mailadresse in der URL) führt auf „Passwort vergessen" mit vorbelegter Adresse. Ermittelt in `VorlagenMailer::senden()` und `VorlagenMail` anhand der Empfängeradresse (`App\Mail\Vorlagen\KontoEinrichten`).
- **Mailvorlagen nach Modul in Reitern:** Die Übersicht gruppiert Rahmen und Mails je Modul (Core zuerst); der zuletzt gewählte Reiter bleibt gemerkt.
- **Modulversion in der Modul-Verwaltung:** Unter jedem Modul steht neben Schlüssel und Unterseiten die installierte Paketversion (`App\Support\Version::jeModul()` – Paket = das, in dessen Ordner der Provider liegt). Module im Core (Ekkon) zeigen keine.

### Geändert
- **Passkey-Anmeldung bleibt bis zu 90 Tage bestehen,** solange zwischen zwei Aktionen höchstens 24 Stunden liegen (`PasskeySitzungPruefen`, Zeitstempel in den Cookies `intranet_anmeldeweg` und `intranet_letzte_aktion`). Passkey-Anmeldungen setzen das Dauer-Cookie immer, auch ohne Haken „Angemeldet bleiben"; Abmeldung nach Leerlauf nur auf diesem Gerät. Während der Anmeldung gilt das Passwort als bestätigt – sensible Bereiche (RMM/IRMM) fragen nicht erneut.
- **Modulliste in der Fußzeile nur für Admins:** Die Versionsangabe sehen alle, die aufklappbare Liste der installierten Module nur Administratoren – für alle anderen steht sie nicht im HTML.
- **Falsche Zugangsdaten → Weg zum neuen Passwort:** Die Meldung steht nicht mehr unter dem E-Mail-Feld (wirkte, als sei nur die Adresse falsch), sondern unter dem Passwortfeld in einem roten Kasten mit „E-Mail-Adresse oder Passwort falsch" und dem Knopf „Neues Passwort anfordern". Fehlerschlüssel dafür `zugangsdaten` statt `email` (`LoginRequest`); gesperrt/Microsoft/Drosselung bleiben am E-Mail-Feld.

### Behoben
- **Ekkon „Jetzt ausführen" lief bei langen Tasks in ein 504:** Der Lauf startet jetzt nach der Antwort (`afterResponse`); die Detailseite zeigt einen Spinner, fragt `task.stand` alle 2 s ab und lädt mit `?lauf=<id>` neu, sobald der Lauf fertig ist. Läuft beim Öffnen der Seite gerade ein Lauf, wird ebenfalls nachgefragt.
- **Ekkon: Läufe blieben ewig auf „running", wenn der Prozess starb** (Speicher, Zeitlimit, Neustart): Der nächste Lauf desselben Tasks schließt sie beim Start als Fehler „abgebrochen" ab (`TaskRunner::verwaisteAbschliessen`); die Detailseite hört nach Ablauf der Sperrzeit auf zu warten.
- **Unsichtbare Knöpfe in älteren Browsern (Samsung-Tablet):** Tailwind 4 schreibt Farben als `oklch()`; Browser ohne oklch verwarfen sie, Knöpfe (Anmelden, Cookie-Hinweis …) hatten weiße Schrift auf Weiß. `resources/css/farben-alt.css` (erzeugt von `tools/farben-alt-css.mjs` aus theme.css und dunkel.css) liefert die Palette als Hex in `@supports not (color: oklch(…))` – moderne Browser sehen sie nicht. Nach Tailwind-Update oder neuer dunkel.css neu erzeugen.
- **Ekkon: Deadlock beim Aufräumen der Debug-Daten (Waldorf, Waechter/Lebenszeichen):** `TaskRunner::pruneDebug` ändert nur noch einzelne Zeilen per Primärschlüssel statt eines Bereichs-UPDATE; ein Deadlock dort wird übergangen und beim nächsten Lauf nachgeholt.

## [1.0.0] – 2026-11-06

### Hinzugefügt
- **Versionsangabe in der Fußzeile zählt mit:** Statt fest „v1.0" steht dort die Plattform-Version aus `git describe` – letzter Tag plus Commits danach als Patch-Stufe (`v1.0.0` + 12 Commits = `v1.0.12`). `deploy.sh` holt die Tags und schreibt den Wert nach `storage/app/version.txt`; lokal fragt `App\Support\Version` git selbst. Ein Klick auf die Angabe zeigt die installierten `do1emu/*`-Module mit Version.
- **Passwort einblenden per Auge:** Neue Komponente `x-password-input` mit Augensymbol zum Ein- und Ausblenden; genutzt bei Anmeldung, Registrierung, Passwort bestätigen/zurücksetzen und im Profil (Passwort ändern, aktuelles Passwort, 2FA, Passkey, Konto löschen). `class` gilt für die Hülle, übrige Attribute fürs Feld.
- **Abgelaufener Passwort-Link → ein Klick zum neuen:** Ist ein Link zum Zurücksetzen bzw. Einladungslink abgelaufen oder schon benutzt, zeigt die Seite statt des Passwortformulars gleich den Hinweis und den Knopf „Neuen Link per E-Mail senden" mit der Adresse aus dem Link (wie „Passwort vergessen"). Erkannt wird das schon beim Öffnen (`NewPasswordController::create`, beide Broker). „Passwort vergessen" leitet nach dem Absenden fest auf seine Warteseite statt `back()`.
- **Admin vergibt Passwort direkt:** Auf der Bearbeiten-Seite eines Benutzers steht unter „Link senden" ein Formular „Passwort setzen" (Passwort + Wiederholung, anzeigbar). Für Benutzer, bei denen der Link nicht ankommt. Route `admin.users.passwort`, Audit-Aktion `passwort.gesetzt`.
- **Deploy ohne Neuigkeiten hört früh auf:** `deploy.sh` prüft nach Pull und `composer update` (neuer Commit, geänderte `composer.lock`, offene Migrationen). Ohne Neuigkeit endet es mit „Nichts Neues" – kein Asset-Bau, kein Wartungsmodus, keine Caches. `./deploy.sh --immer` erzwingt den vollen Lauf (z. B. nach `.env`-Änderungen).
- **Cron-Takt (nur ein `schedule:run` je Minute):** Jeder Start belegt seine Minute in der neuen Tabelle `scheduler_takt` (Migration `create_scheduler_takt_table`, `App\Support\SchedulerTakt`). Ein zweiter Start derselben Minute beendet sich sofort und wird als `doppelt` gezählt. Hintergrund: Auf dem RAV-Server dauerte eine cron-Runde 67 statt 60 Sekunden, cron holte etwa alle 9 Minuten eine ausgefallene Minute nach und startete jeden Minuten-Job doppelt (Ekkon3-Mails kamen doppelt). Die Glocke meldet Admins einen unregelmäßigen Takt (Doppelstart oder ab 2 ausgefallenen Minuten in der letzten Stunde) und einen stehenden Scheduler (über 5 Minuten kein Start); Kasten „Cron-Takt" mit den letzten Startzeiten oben auf Ekkon → Aufgaben. Protokoll 2 Tage.

### Geändert
- **„Passwort vergessen" in Sie-Form:** Einleitungstext, Wartehinweis nach dem Absenden und die Meldungen aus `lang/de/passwords.php` siezen jetzt – die Seite nutzen auch Eltern.
- **Audit-Log: Filter „Modul":** Zu welchem Modul eine Aktion gehört, erkennt `Audit::benennen()` am Namensraum des Aufrufers (`Intranet\Modules\<Name>`), Core-Aktionen laufen unter „Intranet (Kern)". Mit gewähltem Modul zeigt die Aktionsliste nur dessen Aktionen; ohne Aktion filtert das Modul auf alle seine Aktionen.
- **Einladungen nicht an schon Angemeldete:** Beim Verschicken (einzeln oder „Alle verschicken") wird eine wartende Einladung an jemanden, der sich bereits angemeldet hat (`users.zuletzt_angemeldet_am`, z. B. über „Passwort vergessen"), nicht mehr verschickt, sondern mit Status `schon angemeldet` abgeschlossen; die Meldung nennt die Zahl der Aussortierten.

### Sicherheit
- **npm audit:** vite 8.1.x → 8.3.5 (launch-editor im Entwicklungsserver, nur Windows/`npm run dev` betroffen; Build und Betrieb nie). Nur `package-lock.json`.
- **Eigene E-Mail nur mit Bestätigung:** Wer im Profil seine Adresse ändert, braucht das aktuelle Passwort (sofern das Konto eins hat) und bekommt einen Link an die NEUE Adresse (Vorlage `email_bestaetigen`, 60 Minuten gültig, Schlüssel nur als SHA-256 in `users.email_neu_token`). Erst der Klick übernimmt sie nach `email` und setzt `email_verified_at`; die alte Adresse erhält `login_geaendert`. Bis dahin steht sie in `users.email_neu` (Migration `add_email_neu_to_users_table`), im Profil mit „Änderung zurückziehen". Microsoft-Konten können die Adresse nicht selbst ändern. Hintergrund: Die E-Mail ist Ausweis für Nextcloud-/Linear-Abgleich, Absenderfreigabe und „Passwort vergessen" – bisher ließ sie sich ohne jede Prüfung auf eine fremde Adresse setzen. Audit `profil.email_angefragt`.
- **2FA nicht mehr ratbar:** `two-factor.verify` gedrosselt (10/min), Authenticator-Code mit Versuchszähler je Benutzer (5 Fehlversuche → 15 Minuten Pause) und Replay-Schutz (`Totp::zeitschritt`, ein Code gilt nur einmal). Mail-Code zählt Fehlversuche atomar; Neuladen der Abfrage verschickt keinen frischen Code vor Ablauf der Versandpause.
- **2FA für Admins Pflicht:** `FORCE_2FA_ADMINS` (Standard an) – Admins bekommen den Code-Schritt und können 2FA nicht abschalten (`User::zweiFaktorErzwungen()`).
- **Microsoft-SSO:** Zuordnung über die E-Mail nur noch für Konten ohne Microsoft-Kennung, nie für Admin-Konten und nur mit freigegebener Gruppe (sofern Gruppen eingestellt). Wer aus allen Gruppen entfernt wurde, kommt auch mit verknüpftem Konto nicht mehr herein. Tenant-ID im Token ist Pflicht und muss passen; `common`/`organizations` werden abgewiesen. Neues Protokoll-Ergebnis `konflikt`.
- **Modul-Auffang auf niedrigste Stufe:** Modulrouten ohne zuständigen Menüpunkt bekommen die NIEDRIGSTE Stufe des Benutzers im Modul statt der höchsten (`Module::stufeFuer`, `Zugriffsstufe::niedrigste`). Aktionen, die mehr brauchen, binden Module per `->gehoertZu()`.
- **Passwort vergessen verrät keine Konten:** immer dieselbe Antwort (auch für Microsoft-Konten und gedrosselte Anfragen), Route gedrosselt (6/min); der Microsoft-Hinweis steht fest im Formular. Links in Mails im Produktivbetrieb immer auf `APP_URL` (`URL::forceRootUrl`), nie aus dem Host-Header.
- **Grundschutz-Header** an jeder Antwort (`Sicherheitsheader`): X-Frame-Options, nosniff, Referrer-Policy, `frame-ancestors 'self'`, im Produktivbetrieb HSTS. Was der Webserver schon setzt, bleibt.
- **Reverse-Proxy:** `TRUSTED_PROXIES` (config `intranet.trusted_proxies`) für Proxys, die die Client-IP nur per X-Forwarded-For mitgeben. Leer = keinem glauben (richtig bei nginx `set_real_ip_from`).
- **IPs gekürzt (Datenschutz):** Audit-Log und Microsoft-Anmeldeprotokoll speichern nur noch die ersten beiden Blöcke (`App\Support\IpKuerzung`); Migration `kuerze_gespeicherte_ips` kürzt den Altbestand.
- **SVG-Logo/Favicon** nur noch ohne Skripte, Ereignis-Attribute, eingebettete Inhalte und Verweise nach außen.
- **`.env.example`** als Server-Vorlage: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, dazu `TRUSTED_PROXIES`, `FORCE_2FA_ADMINS`.
- Teams-Webhook: `sig=` aus Fehlermeldungen im Log entfernt.
- **Webhook-Signatur je Quelle (optional):** Ekkon → Webhook-Eingang → „Signatur einschalten" erzeugt ein Geheimnis (verschlüsselt, einmal angezeigt). Danach nimmt die Quelle nur noch Aufrufe mit `X-Intranet-Zeit` (±5 min) und `X-Intranet-Signatur: sha256=HMAC(geheimnis, zeit.body)` an, jede Signatur nur einmal. Migration `add_signatur_geheimnis_to_ekkon_webhook_quellen`.

### Behoben
- **„Einladungen senden" brach bei vielen Einladungen ab** („Maximum execution time of 30 seconds exceeded" in `BcryptHasher`): Jeder Zugangslink wird mit bcrypt gespeichert (≈ ¼ s). Jetzt je Klick höchstens 20 s (`EinladungController::SEKUNDEN_JE_KLICK`, rund 70 Einladungen); der Rest bleibt „wartend", die Meldung nennt die Zahl und bittet um einen weiteren Klick.

### Neu
- **Maillog: „Alle erneut senden":** Unter „Fehlgeschlagen" stellt ein Knopf alle gescheiterten Mails des aktuellen Filters (Suche, Modul, Auslöser, Absender) auf einmal zurück in die Warteschlange (`POST admin/mails/alle-erneut`), mit Rückfrage. Anlass: ein ganzer Newsletter (415 Mails) scheiterte an einem falsch eingetragenen SMTP-Server.
- **Ekkon-Benachrichtigungen stumm schalten und sammeln löschen:** Routen-Typ „ohne (stumm)" (`NotificationRoute::TYP_OHNE`) verwirft Meldungen dieser Art – kein Versand, kein `ohne_ziel`; andere aktive Ziele derselben Art gelten weiter. Unter „Offene Meldungen → Meldungsarten ohne Route" je Art „🔇 stumm schalten" und „alle N löschen" (Route `module.ekkon.notifications.ohne-ziel.destroy`, nur Status `ohne_ziel`; Altbestand je Quelle).
- **Geschützte Bereiche per Passkey:** Die Passwort-Bestätigung (`password.confirm`) bietet, wenn hinterlegt, zuerst „Mit Passkey bestätigen" an; „Passwort eingeben" klappt das bisherige Formular auf. Routen `password.confirm.passkey(.optionen)`, nur Passkeys des angemeldeten Benutzers.
- **Footer-Links und eigene Seiten:** Systemeinstellungen → Footer. Links stehen mittig im Footer und unter dem Anmeldefeld. Intern = eigene Seite unter `/seite/{slug}` (Route `seiten.show`, ohne Anmeldung) mit HTML aus dem neuen Editor `<x-html-editor>` (Werkzeugleiste + Quelltext) und optionaler roher Einbindung für Dienstleister-Skripte; extern = Adresse im neuen Tab. Migration `footer_links` legt Impressum und Datenschutz mit Platzhaltertext an. Wiki-Hilfe `20-footer.md`.

### Geändert
- **Passwort vergessen:** Nach dem Absenden verschwindet das Eingabefeld; stattdessen läuft ein 3-Minuten-Zähler („bis die Mail eintrifft"), danach ein Link zum erneuten Anfordern.
- **Kopfzeile auf schmalen Handys:** Unter `md` stehen die Modul-Symbole (`Kopfleiste`, z. B. BBB/Nextcloud/Vaultwarden/Webmail) hinter einem eigenen runden Kachel-Knopf mit Klappfeld; Glocke, Hilfe und Profil bleiben immer sichtbar. Die linke Seite (Logo/Titel) gibt bei Platzmangel nach.
- **Kürzerer Wartungsmodus beim Deploy:** `deploy.sh` holt Code, PHP-Pakete und Assets, während die Seite läuft; erst Migration, Modulabgleich und Caches laufen im Wartungsmodus (wenige Sekunden statt einer halben Minute). Eigene Wartungsseite `resources/views/errors/503.blade.php` (deutsch, hell/dunkel), per `artisan down --render="errors::503" --refresh=15` vorgerendert – der Browser lädt nach 15 s selbst neu.
- **Systemeinstellungen überall:** Der Link unten in der Seitenleiste steht jetzt auch innerhalb von Modulen, nicht nur auf der Startseite.
- **„Nur noch über Microsoft" nur mit Microsoft-SSO:** Der Umschalter in der Benutzerliste erscheint nur, wenn Microsoft-SSO eingerichtet ist (bzw. ein Konto schon auf Microsoft steht – dann zum Zurückstellen).
- **Gesperrt = keine Einladung:** `User::sperren()` verwirft eine wartende Einladung; gesperrte Konten werden nicht vorgemerkt und beim Freigeben übersprungen. Migration verwirft wartende Einladungen bereits gesperrter Konten (Dubletten).
- **2FA nur nach Passwort-Anmeldung:** Wer über Microsoft oder per Passkey (mit „Angemeldet bleiben") hereinkam, wird bei der stillen Rückkehr über das Dauer-Cookie nach Sitzungsablauf nicht mehr nach dem Code gefragt – jetzt auch bei Konten, die zusätzlich ein Passwort haben (Admins). Das verschlüsselte Cookie `intranet_anmeldeweg` (an Benutzer + `remember_token` gebunden, `App\Support\Anmeldeweg`) merkt sich den Weg; Passwort-Anmeldung und Abmelden löschen es.
- **Rückfrage-Dialog im dunklen Design:** Der Hintergrund hinter dem Dialog wird jetzt in beiden Designs abgedunkelt (feste Farbe statt `bg-gray-900/50`, das im dunklen Design zu einem hellen Schleier wurde).
- **Hilfe im Fenster:** Der „?"-Knopf öffnet die Hilfe als Modal über der Seite, statt wegzunavigieren. Er lädt die Adresse des Hilfe-Anbieters mit der Kopfzeile `X-Hilfe-Modal: 1`; der Anbieter (Wiki ab v1.5.0) liefert dann nur den Text. Bei Fehler führt der Link wie bisher auf die Hilfeseite.
- **Systemeinstellungen statt „Verwaltung":** Der Admin-Bereich heißt in der Seitenleiste und im Seitentitel „Systemeinstellungen" (Verwechslung mit Modulen namens „Verwaltung"). Der bisherige Reiter „Einstellungen" ist aufgeteilt in **Erscheinungsbild** (Haupttitel, Logo, Favicon; erster Reiter, `admin.settings.index`) und **Mailversand** (Stundenlimit, vor „Mailvorlagen", Route `admin.settings.mailversand`). Wiki-Hilfe dazu neu: `19-mailversand-stundenlimit.md`.

### Neu
- **Authenticator-App als Gedankenstütze:** Beim Einrichten der Authenticator-App ist anzugeben, in welcher App der Schlüssel liegt (Pflichtfeld mit Vorschlägen); die Code-Abfrage nennt sie dann („Code aus Vaultwarden"). Bestehende Einrichtungen tragen sie im Profil nach. Migration `users.totp_app`.
- **Einladungslinks 14 Tage gültig:** Einladungen („Willkommen – Passwort festlegen") nutzen den eigenen Passwort-Broker `einladungen` mit Tabelle `einladung_tokens` und gelten 14 Tage (`EINLADUNG_GUELTIG_MINUTEN` in der `.env`). Vorher galt die Stunde von „Passwort vergessen" – bei gedrosseltem Versand über den Ausgangskorb waren Links oft schon tot, bevor sie ankamen. „Passwort vergessen" bleibt bei 60 Minuten; die Seite „Passwort festlegen" nimmt beide, ein gesetztes Passwort entwertet beide Links. Migration `einladung_tokens`.
- **Einladungen nach Rolle verschicken:** Verwaltung → Einladungen hat eine Auswahl „Rolle" (mit Anzahl wartender); „Alle verschicken" trifft dann nur diese Rolle – z. B. erst Lehrer und Mitarbeiter, Eltern später.
- **Zustellung nach dem Versand im Maillog:** Meldet der Mailserver zurück, wie es nach dem Annehmen weiterging, steht das an der Mail: „zugestellt", „verzögert" (mit Grund) oder „abgewiesen". Kacheln, Reiter und Schild zählen den Stand beim Empfänger (`MailOutbox::stand()`, Scope `imStand`): verzögert = „wartet", abgewiesen = „fehlgeschlagen"; `status` bleibt der Stand der Übergabe („Alle erneut senden" nur für nicht Übergebene). Spalte „Zugestellt" (Zeitpunkt nur bei „zugestellt", sonst —). Grund in Kurzform (`App\Support\Zustellgrund::kurz()`: erweiterter Statuscode nach RFC 3463 + Stichwörter, z. B. „Adresse gibt es nicht", „Postfach voll", „Empfänger bremst"), volle Antwort des Servers als Tooltip. Module tragen Rückmeldungen über `App\Support\Zustellmeldungen::eintragen()` ein – zugeordnet über `message_id` (bei SMTP die Warteschlangen-Kennung des Servers), je Empfänger der jüngste Stand. Migration `mail_outbox.zustellung*` + Index auf `message_id`.
- **Profilbild:** Profil → Profilbild hochladen/entfernen (JPG, PNG, WebP, GIF bis 8 MB). Wird mit GD auf 256 × 256 px (Mitte, EXIF-Drehung beachtet) als JPEG zugeschnitten, liegt privat unter `storage/app/private/profilbilder` und kommt nur angemeldet über `/profilbild/{user}`. Anzeige oben rechts in der Kopfzeile; für Module als `<x-profilbild :user="…" groesse="h-10 w-10 text-base" />` (ohne Bild der Anfangsbuchstabe). Migration `users.profilbild`.
- **Bereiche von Modulen im eigenen Profil:** `App\Support\Profilbereiche::registrieren()` hängt eine eigene Karte an die Profilseite (Anker = Schlüssel, z. B. `#mail-passwort`). Gegenstück zu `Benutzerbereiche`; ein Fehler blendet nur den Bereich aus.
- **Dunkles Design je Benutzer:** Profil → Darstellung mit „Hell" (Standard), „Dunkel" und „Wie System". Umgesetzt über die Farbvariablen von Tailwind 4 (`resources/css/dunkel.css`, erzeugt von `tools/dunkel-css.mjs`): Unter `<html class="dark">` werden Grauskala und Farbtöne umgelegt, kräftige Hintergründe (Knöpfe, Banner, Codeblöcke) bleiben und behalten innen die Originalpalette. Core und Module brauchen dafür keine `dark:`-Klassen; die `dark:`-Variante ist abgeschaltet. Eigene Modul-Styles folgen, wenn sie `var(--color-…, #hex)` statt fester Hexwerte nutzen. Migration `users.farbschema`.
- **Hauptpunkte in der Seitenleiste:** Ein Modul kann sich mit `ModuleManifest::hauptpunkt()` direkt unter „Startseite" eintragen (oberhalb von „Module"). In einem Hauptpunkt bleibt die Startseiten-Leiste stehen, der Punkt ist hervorgehoben. Gedacht für einseitige Module wie Webmail; Rollen und Sichtbarkeit wie bei jedem Modul.
- **Symbole von Modulen in der Kopfzeile:** `App\Support\Kopfleiste::registrieren()` hängt ein Symbol links neben die Glocke (z. B. Webmail mit ungelesenen Mails). Gleiches Muster wie `Benutzerbereiche`; ein Fehler blendet nur das Symbol aus.
- **Schmale Seitenleiste je Seite:** `<x-app-layout :leiste-schmal="true">` zeigt die linke Navigation ab Desktop-Breite nur als Symbolstreifen, der beim Darüberfahren überlappend aufklappt – für Seiten, die die volle Breite brauchen (Webmail). Mobil unverändert.
- **Externer Wächter:** `GET /webhooks/ekkon/{schluessel}/lebenszeichen` (Schlüssel einer Webhook-Quelle) meldet live, ob Datenbank und Scheduler leben. Das Windows-Skript `tools/waechter` fragt es alle 5 Minuten ab und schickt bei Störung direkt per SMTP eine Mail. Gegenrichtung: Task `Waechter/Lebenszeichen` meldet über `waechter-still`, wenn der Wächter schweigt. Migration `ekkon_webhook_quellen.lebenszeichen_am/waechter_alarm_am`.
- **Ekkon-Tasks: Vorbedingungen + Nachholen.** `$brauchtWawi` (Verbindung vor dem Start prüfen) und `$folgtAuf` (logische Kette: Vorgänger müssen seit dem eigenen letzten Erfolg durch sein). Fehlt etwas, wird der Lauf verschoben und von `ekkon:nachholen` (jede Minute) alle 10 Minuten erneut versucht, bis zum nächsten regulären Lauf; Meldungsart `task-verschoben` für Verschieben/Nachholen. Migration `ekkon_task_states.nachholen_*`.

### Geändert
- **Tailwind 4 statt 3.** Gebaut wird über `@tailwindcss/vite`; `tailwind.config.js`, `postcss.config.js` und `autoprefixer` entfallen, die Konfiguration steht in `resources/css/app.css` (`@source` für die Modul-Views unter `vendor/do1emu`). Eine Kompatibilitätsschicht hält das Aussehen von Tailwind 3, damit Module unverändert bleiben: alte Werte für `shadow-sm`/`rounded-sm`, `ring` = 3 px blau, graue Standard-Rahmen und -Platzhalter, Handzeiger auf Knöpfen, `space-x/y-*` wieder als Abstand oben/links. Boxicons liegen im Layer `components`, damit `hidden` & Co. am Icon greifen. Die Farbpalette ist die neue von Tailwind 4 (etwas kräftiger). Nach dem Pull einmal `npm install`.
- **MSSQL über ODBC: Verbindungstests.** `ekkon:timeout-test --login` misst den Verbindungsaufbau gegen eine tote Adresse (`--zusatz=` hängt Schlüsselwörter an den DSN), `--tcp` prüft den neuen TCP-Vorabtest `Ekkon::mssqlErreichbar()`. Gemessen: `PDO::ATTR_TIMEOUT` wirkt bei pdo_odbc gar nicht, auch nicht beim Login (Treiber-Standard 15 s, über Laravel 30 s).
- **Ekkon → Benachrichtigungen, Reiter Routen:** die Routen sind je Modul in eigene Reiter aufgeteilt (System zuerst, Verwaist zuletzt); der gewählte Reiter bleibt im Browser gemerkt.

### Behoben
- **Modalfenster (`<dialog>`) wieder mittig:** Tailwind 4 setzt `margin: 0` an jedem Element, dadurch klebten alle `showModal()`-Fenster oben links. Die Kompatibilitätsschicht in `resources/css/app.css` gibt `dialog` wieder `margin: auto`.
- **npm audit:** `source-map-js` aktualisiert, `shell-quote` per `overrides` auf ≥ 1.11 (kommt über `concurrently`). Betraf nur Build-Werkzeuge.
- **Webhook-Eingang: Uhrzeit in UTC.** `created_at` kam aus dem Spalten-Default der Datenbank (MySQL läuft in UTC), gelesen wird in der App-Zeitzone – Eingänge standen zwei Stunden zu früh. Das Model setzt die Zeit jetzt selbst; bereits gespeicherte Eingänge bleiben verschoben, bis sie aufgeräumt sind.
- **Ekkon: „löschen" ohne Wirkung hinter dem Proxy** (Benachrichtigungen, Teams, Webhook-Eingang): die per `fetch()` aufgerufenen URLs werden jetzt relativ erzeugt. Absolut kamen sie hinter dem Proxy als `http://` auf der https-Seite heraus, der Browser blockte sie ohne HTTP-Status („Löschen fehlgeschlagen.").

### Sicherheit
- `laravel/framework` 13.18 → 13.34 (XSS auf der Debug-Seite) und `league/flysystem` 3.35.1 → 3.36.0 (Pfadprüfung umgehbar mit kaputtem UTF-8), beide „low", gemeldet von `composer audit` beim Deploy. Bewusst ohne `-W`: das hätte Guzzle 7 → 8 mitgezogen.
- `npm audit` meldete 5 Schwachstellen (hoch) in der Build-Kette von Tailwind 3 (`braces` über `micromatch`/`chokidar`/`fast-glob`); mit Tailwind 4 sind es 0. Betraf nur das Bauen, nicht das ausgelieferte Intranet.
- Abhängigkeiten angehoben: `league/commonmark` 2.8.2 → 2.10.3 (DoS/XSS in Attributes-/SmartPunct-Extension) und `guzzlehttp/guzzle` (Host-/Cookie-Domain-Prüfung), gemeldet von `composer audit` beim Deploy.

### Neu
- **Anmeldung mit Passkey** (Face ID, Touch ID, Windows Hello, Sicherheitsschlüssel). Knopf
  „Mit Passkey anmelden" auf der Anmeldeseite, zusätzlich im Vorschlagsmenü des E-Mail-Felds.
  Ein Passkey ersetzt Passwort und 2FA-Code. Anlegen/Entfernen im Profil (Anlegen verlangt das
  aktuelle Passwort), beides im Audit-Log. Gesperrte und reine Microsoft-Konten kommen damit
  nicht herein. Prüfung ohne Fremdpaket per OpenSSL (ES256/RS256, attestation „none");
  Relying Party = Host aus `APP_URL`, braucht https. Neue Tabelle `passkeys`.
- **Passkey-Knopf nur bei passender Adresse:** Er erscheint unter dem E-Mail-Feld erst, wenn
  zur eingegebenen Adresse ein Passkey hinterlegt ist (`auth/passkey/pruefen`, gedrosselt);
  das Gerät bietet dann nur die Passkeys dieses Kontos an.
- **Bekanntes Gerät:** Nach einer Passkey-Anmeldung (oder dem Anlegen) merkt sich das Gerät
  das Konto im Cookie `passkey_konto`; die Anmeldeseite bietet dann direkt „Mit Passkey
  anmelden als …" an, E-Mail und Passwort auf Klick.
- **Unpassender Passkey** (gelöscht oder anderes Konto): Hinweis auf der Anmeldeseite, nach der
  Passwort-Anmeldung Angebot „Hinzufügen" oder „Ersetzen" (entfernt die alten Passkeys) – auch
  nach „Nicht mehr fragen".
- **Passkey-Angebot nach der Passwort-Anmeldung:** Gefragt wird, wer auf diesem Gerät noch
  keinen Passkey hat (Cookie) – auch mit Passkey auf einem anderen Gerät. „Später" = eine Woche
  Ruhe (`users.passkey_angebot_pause_bis`) („Jetzt einrichten" / „Später" / „Nicht mehr fragen"). In den ersten
  15 Minuten nach der Anmeldung ist dafür kein erneutes Passwort nötig. „Nicht mehr fragen"
  merkt sich `users.passkey_angebot_aus_am`; im Profil bleibt das Anlegen möglich.
- **Maillog, Spalte „An":** Tooltip je Empfängeradresse mit dem Benutzer dahinter und all
  seinen Rollen; bekannte Adressen verlinken auf die Benutzerbearbeitung.
- **Maillog, Spalte „Absender":** From-Adresse der Mail und der SMTP-Absender (bzw.
  Standard-Mailer), über den sie rausgeht.
- **Maillog: Suche und Filter.** Freitextsuche über Betreff und Empfänger, Mehrfachauswahl der
  Module und Auslöser (nur solche mit Mails im Log) und Auswahl nach Absender (SMTP-Konto bzw. Standard-Mailer); der Status-Filter bleibt dabei erhalten.
- **Maillog: Sortierung** – noch nicht versendete Mails oben, danach nach Versandzeit absteigend
  (vorher nach Eingang).
- **Maillog: Status „verworfen".** Knopf „Verwerfen" für gescheiterte Mails; `mail:aufraeumen`
  (täglich 03:40) verwirft Mails nach 10 Tagen auf „fehlgeschlagen" und löscht verworfene
  30 Tage nach Eingang. „Erneut" holt auch verworfene zurück. Verworfene stehen nur unter
  ihrem eigenen Reiter, nicht unter „Alle". Neue Spalte
  `mail_outbox.verworfen_am`.

### Behoben
- **Mail-Ausgangskorb: „421 too many connections" beim Newsletter.** Jede Mail über ein
  SMTP-Konto baute einen neuen Mailer und damit eine neue Verbindung; jetzt wird jedes Konto
  einmal je Lauf eingehängt. Weist der Server mit 421 ab, bleiben die übrigen Mails dieses
  Mailers für den nächsten Lauf liegen, statt ebenfalls Versuche zu verbrauchen. Gescheiterte
  Mails warten 5 / 15 / 60 Minuten bis zum nächsten Versuch (neue Spalte
  `mail_outbox.naechster_versuch_am`, Anzeige im Maillog) statt im Minutentakt aufzugeben.
- **Ekkon-Task pausieren brauchte zwei Klicks**, wenn der Task noch keine Zustandszeile hatte
  (`firstOrCreate` ohne `enabled` → erster Klick setzte enabled=true). Der Schalter bestimmt den
  Ist-Zustand jetzt ausdrücklich (keine Zeile = aktiv).

### Geändert
- **Menüpunkte ohne `.index` decken ihre Unterseiten ab** (`EnsureModuleAccess`): `…auftragsimport`
  gilt jetzt auch für `…auftragsimport.upload`, bei mehreren Treffern der spezifischste. Vorher
  fielen solche Routen auf die höchste Stufe im ganzen Modul zurück (betraf u. a. Netzwerk
  Typen/Standorte, Aftersales, Aftersales-Portal, JTL-Auftragsimport, OTTO, Kantinen-Terminal).

### Neu
- **`ModuleManifest::gehoertZu(menüpunkt, bereich …)`** ordnet Routenbereiche einem Menüpunkt zu,
  deren Name nicht darunter liegt (z. B. Kantine `menu-templates.*` → Saisons). Sonst bekämen sie
  die höchste Stufe, die der Benutzer irgendwo im Modul hat. Unbekannter Menüpunkt = kein Zugang.
- **`@darfRoute('module.…')`** blendet Knöpfe aus, deren Zielroute der Benutzer nicht aufrufen
  dürfte (Anfrageart, Manifest-Vorgabe und zuständiger Menüpunkt wie in der Middleware). Die
  Regeln liegen dafür jetzt in `App\Modules\Support\Modulzugriff`; `EnsureModuleAccess` nutzt sie.
- **Sichtbarkeit einer Rolle im Modal** (Auge in der Rollenliste): Formular wird nachgeladen und
  ohne Seitenwechsel gespeichert; „Vorige"/„Nächste" blättert durch die Rollen in Listenreihenfolge
  (bei Änderungen „Speichern & weiter"), Schließen fragt bei ungespeicherten Änderungen nach.
- **Zugriffsstufen lesen / bearbeiten / verwalten** je Menüpunkt und Rolle (Spalte
  `module_menu_item_role.stufe`, Migration; bestehende Zuordnungen werden `verwalten`, live ändert
  sich nichts). `EnsureModuleAccess` prüft die Stufe für jede Modulroute nach Anfrageart und
  Routenname (GET lesen, `*.edit`/PUT/PATCH/übrige POST bearbeiten, `*.create`/`*.store`/DELETE
  verwalten); Abweichungen meldet das Manifest per `->lesend(...)` bzw. `->stufe(...)`. Views
  blenden Knöpfe mit `@darf('bearbeiten')` aus. Auswahl mit vier Zuständen unter „Module" und auf
  der Sichtbarkeitsseite der Rolle. Details: MODULES.md „Zugriffsstufen".
- **Rollen von Hand einem Modul zuordnen.** Rolle anlegen/bearbeiten hat ein Feld „Modul"; die
  Rolle ruht dann mit dem Modul und steht dort zur Auswahl. Neue Spalte `roles.modul_von_hand`
  (Migration): `modules:sync` lässt solche Zuordnungen stehen, meldet das Modul die Rolle selbst
  an, übernimmt es sie. Handzugeordnete Rollen bleiben im Panel bearbeit- und löschbar,
  `modules:uninstall --mit-daten` löscht sie nicht.
- **Sichtbarkeit von der Rolle aus** (`admin/roles/{role}/sichtbarkeit`, Knopf in der Rollenliste):
  je Modul die Unterseiten zum Anhaken, dieselbe Zuordnung wie unter „Module". Module, denen die
  Rolle fremd ist, zeigen nur bestehende Zuordnungen zum Entfernen.
- **Rollenliste zum Aufklappen:** System-Rollen immer sichtbar, darunter die von Hand angelegten
  (offen), dann je Modul und die abgeglichenen Gruppen (zugeklappt). Ausgegraute Schlösser zeigen
  beim Überfahren/Antippen, warum (Komponente `x-schloss-tipp`).
- **Anleitungen für Ekkon** (`resources/hilfe/30–35`, nur `admin`): Aufgaben, Aufgabe im Detail,
  Benachrichtigungen, Teams-Channels, Webhook-Eingang, Teams-Chat.
- **Benachrichtigungen können eine Datei mitführen.** `benachrichtige(…, anhang: ['name', 'inhalt'])`
  legt sie einmal unter `storage/app/ekkon/anhaenge/` ab (Spalten `anhang_pfad`/`anhang_name`, neue
  Migration). Mail bekommt sie als Anhang (`VorlagenMailer::senden(…, anhaenge:)`), Teams Base64 im
  Feld `datei` des Webhook-Umschlags – der Workflow legt sie per „Datei erstellen" im Kanal ab
  (Anleitung in `app/Ekkon/CLAUDE.md`). Prune räumt die Datei mit weg. Erster Nutzer: Sally-Zusammen-
  fassung als Word-Dokument (`module-ekkon-jtl`).
- **Webhook-Eingang: ein Reiter je Quelle** mit jeweils den letzten 100 Eingängen (bisher eine
  gemeinsame Liste, in der ein Push-Dienst mit Wellen alles andere verdrängte). Gewählter Reiter
  bleibt im Browser gemerkt. Quellen lassen sich jetzt bearbeiten (Name, Notiz); die URL bleibt.
- **Benachrichtigungen: „nochmal senden"** auch für bereits zugestellte Meldungen (z. B. nach Umbau
  des Teams-Workflows); der Anhang steht mit Namen in der Liste.
- **Teams direkt über Microsoft Graph.** Ein Teams-Channel kann statt einer Webhook-URL eine
  **Chat-/Kanal-ID** und einen SharePoint-Ordner tragen; dann postet das Intranet im Namen eines
  verbundenen Microsoft-Kontos (Benachrichtigungen → Teams-Channels → „Microsoft-Konto verbinden",
  gleiche Entra-App wie die Anmeldung, Refresh-Token verschlüsselt in `ekkon_graph_konten`). Anhänge
  werden hochgeladen und als echte Dateikarte angehängt – auch in Besprechungschats, die Power
  Automate nicht erreicht. Migration macht `webhook_url` optional. Anleitung in `app/Ekkon/CLAUDE.md`.
  Als Ziel geht auch eine **Person** (E-Mail-Adresse): 1:1-Chat mit dem verbundenen Konto, die Datei
  wird ihr freigegeben. Die Maske bietet den Weg zur Auswahl (Workflow / Graph → Chat/Kanal / Graph → Person).
  Neben dem Feld Chat-ID öffnet „auswählen" einen Dialog mit den Chats und Teams/Kanälen des Kontos; die
  Wahl landet direkt im Feld. Anhänge landen immer im OneDrive des Kontos (Ordner `Intranet-Anhaenge`) mit
  Organisationslink – wie beim Teilen in Teams; ein SharePoint-Ordner ist nicht mehr nötig (neuer Scope
  `Files.ReadWrite` → einmal neu verbinden).
- **Teams-Chat-Eingang.** Der Dauerdienst `php artisan teams:lauschen` (systemd, alle 5 s) holt
  Nachrichten ab, die andere dem verbundenen Konto in Teams schreiben (`ekkon_teams_nachrichten`),
  und feuert je Nachricht `App\Ekkon\Events\TeamsNachrichtEmpfangen` für die Verarbeitung dahinter.
  Neue Admin-Seite Ekkon → „Teams-Chat" mit Antwort von Hand. Zwei neue Tabellen (Migration),
  Menüpunkt kommt mit `modules:sync`. Unit-Datei in `app/Ekkon/CLAUDE.md`. `deploy.sh` startet die in
  `deploy.env` unter `DIENSTE` genannten systemd-Dienste nach dem Deploy neu (sudoers-Regel nötig).
- **KI antwortet im Teams-Chat.** Eingehende Nachrichten an das Bot-Konto beantwortet eine
  OpenAI-kompatible Chat-API (vorbelegt: DeutschlandGPT) mit dem Gesprächsverlauf des Chats.
  Einstellungen unter Ekkon → Teams-Chat: API-Adresse, Schlüssel (verschlüsselt in `settings`),
  Modell (Liste vom Anbieter), Systemprompt, Ein/Aus, „in Gruppen nur bei @-Erwähnung"
  (neue Spalte `bot_erwaehnt`, Migration). Probefrage direkt in der Maske. Während die KI arbeitet,
  reagiert der Bot mit 👀 auf die Frage und postet „…", das anschließend durch die Antwort ersetzt wird.
  Gelesene Chats markiert der Lauscher für das Bot-Konto als gelesen (`markChatReadForUser`).
  Je Antwort ein Modal „Wissen (n)": erkannter Absender mit Rollen, Wissenstreffer, Fehler der Quellen
  (Spalte `diagnose`, Migration); die Probefrage läuft mit dem eigenen Konto. Das Gedächtnis (frühere
  Nachrichten je Chat, Standard 12) ist in der Maske einstellbar.
  **Spezialanwendung und Dokumentenordner:** In der KI-Maske lässt sich eine DeutschlandGPT-Spezialanwendung
  wählen (Anweisungen + Modell werden übernommen; die Chat-API kann sie nicht direkt befragen) und ein
  Dokumentenordner, der vor jeder Antwort semantisch durchsucht wird (Treffer gehen als Wissen mit).
  Beides muss im DeutschlandGPT-Dashboard für den API-Schlüssel freigegeben sein.
  **Intranet-Wissen:** Module melden über `AppkkonSupportWissensquellen::anmelden()` Quellen an
  (das Wiki tut es ab v1.3.0); Schalter „Intranet-Wissen mitgeben" in der KI-Maske. Die fragende Person
  wird über ihre Microsoft-ID dem Intranet-Konto zugeordnet, die Quelle filtert nach deren Rollen –
  ohne Konto nur, was für alle gedacht ist.
- **Ekkon ist fester Bestandteil des Cores.** Task-System, Benachrichtigungen und Webhook-Eingang
  liegen jetzt unter `app/Ekkon/` statt im Paket `do1emu/module-ekkon` (Anleitung: `EKKON.md`).
  Für den Betrieb ändert sich nichts: Tabellen `ekkon_*`, Task-Keys, Menüpunkte, Rechte, die
  Routen `module.ekkon.*` und die Webhook-Adresse `/webhooks/ekkon/{schluessel}` bleiben gleich,
  die Migrationen tragen dieselben Dateinamen und gelten als gelaufen. Fachmodule mit den alten
  Klassennamen (`Intranet\Modules\Ekkon\…`) laufen unverändert weiter. Das Paket wird ab v1.24
  zum leeren Übergangspaket; solange noch eine ältere Version mit Code installiert ist, hält
  sich der Core zurück. Ekkon lässt sich deaktivieren, aber nicht mehr deinstallieren.
- **Aufgaben gehören zu ihrem Modul.** `TaskRegistry::addSource()` nimmt als viertes Argument den
  Modul-Key (ältere Module: aus dem Paketnamen erraten). Ein unter Verwaltung → Module
  deaktiviertes Modul hält **alle seine Aufgaben an** – bisher liefen sie unbemerkt weiter.
  Übersicht, `ekkon:task` und die Meldungsart-Auswahl sind durchgehend nach Modul gruppiert
  (System zuerst, deaktivierte Module eingeklappt am Ende).
- **Module entfernen und zusammenlegen.** `modules:uninstall` kennt jetzt auch die Rollen und die
  Ekkon-Spuren (Pausen, Einstellungen, Historie, Routen) eines Moduls: ohne `--mit-daten`
  werden Rollen freigegeben und alles andere bleibt, mit `--mit-daten` wird es gelöscht
  (plattformweite Rollen bleiben immer). Geht ein Modul in einem anderen auf, wandern
  Migrationen (gleicher Dateiname) und Rollen beim `modules:sync` von allein zum neuen Besitzer;
  das Entfernen des alten Moduls fasst sie nicht mehr an. Siehe `MODULES.md` §8a/§8b.
- **Module liefern ihre Rollen.** Das Manifest kennt `->rolle('schluessel', 'Name')`;
  `modules:sync` legt die Rolle an und trägt in der neuen Spalte `roles.modul` den Besitzer
  ein (`plattformweit: true` für Rollen, die überall gebraucht werden). Vorhandene Rollen
  gleichen Schlüssels werden samt Mitgliedern übernommen.
- **Modulrollen gelten nur bei aktivem Modul.** Ist das Modul deaktiviert oder deinstalliert,
  öffnet seine Rolle keinen Menüpunkt mehr (Zuweisungen bleiben erhalten). Für Module:
  `$user->hatRolle(...)`, `Role::aktiv()`, `$rolle->istAktiv()`. Plattformweite und von Hand
  angelegte Rollen sind nicht betroffen.
- **Benutzer anlegen/bearbeiten: Rollen nach Herkunft gruppiert** (System, je Modul, von Hand
  angelegt – dieselbe Ordnung wie im Rollen-Panel). Gruppen, deren Mitglieder ein Abgleich pflegt
  (z. B. „Eltern Klasse 4A" aus Linear), sind dort nicht mehr wählbar: Die eigenen Gruppen des
  Benutzers stehen eingeklappt zur Ansicht und bleiben beim Speichern erhalten.
- **Rollen-Panel: abgeglichene Rollen nur zur Ansicht.** Rollen, die ein Abgleich pflegt
  (Klassen aus Linear, LCN-Gruppen …), lassen sich nicht mehr umbenennen; statt „Bearbeiten"
  steht ein Schloss. Löschen geht nur, wenn die Rolle keine Mitglieder mehr hat (verwaiste
  Gruppen leert der Abgleich, löscht sie aber nicht). Modulrollen zeigen ebenfalls ein Schloss.
- **Verwaltung → Module aufgeräumt.** „Unterseiten sichtbar für" zeigt je Modul nur noch dessen
  eigene Rollen, die Core-Rollen und plattformweite Rollen; von Hand angelegte stehen unter
  „Weitere Rollen". Rollen anderer Module erscheinen nur noch dort, wo sie schon zugeordnet
  sind (gelb, zum Entfernen). Im Rollen-Panel sind Modulrollen gekennzeichnet und gegen
  Umbenennen/Löschen geschützt. Neue Migration – vor `modules:sync`
  ausführen (macht `deploy.sh` bereits so).

### Behoben
- **Scheduler wertete manchmal die falsche Minute aus.** Cron weckt `schedule:run` genau auf der
  Minutengrenze; las PHP die Uhr dabei noch als Sekunde 59 der Vorminute, liefen deren Aufgaben
  ein zweites Mal und die der neuen Minute fielen aus (Doppelläufe um `:59`, ganze Schlitze ohne
  Lauf). Startet `schedule:run` in den letzten fünf Sekunden einer Minute, wartet der Core jetzt
  kurz, bis die neue begonnen hat – die Crontab bleibt unverändert.
- **Ekkon: Laufzeit-Farben fehlten im CSS.** Seit Ekkon im Core liegt, suchte Tailwind die
  Klassennamen aus `EkkonTask::durationClasses()` am falschen Ort; langsame Läufe erschienen
  weiß statt orange. Suchpfad `app/Ekkon` ergänzt (wirkt nach dem nächsten Asset-Build).
- **Uploads auf dem Server scheiterten still** (Kantine: Gerichtfoto). Die Disk `public` legt
  Verzeichnisse jetzt mit `0775` statt `0755` an. Mit `0755` wurde die ACL-Maske auf `r-x`
  gesetzt und deckelte das per Default-ACL vererbte Schreibrecht von `www-data`.

### Geändert
- **E-Mail im Admin änderbar.** Verwaltung → Benutzer → Bearbeiten: die Anmelde-Adresse lässt
  sich jetzt ändern (eindeutig, gilt danach als bestätigt, Vorher/Nachher im Audit-Log). Bislang
  konnte das nur der Benutzer selbst im Profil.
- **`deploy.sh`** übernimmt die Anleitungen der Module ins Wiki (`wiki:hilfe-sync` nach
  `modules:sync`), sofern das Wiki-Modul installiert ist.

### Hinzugefügt
- **Zusatzbereiche auf „Benutzer bearbeiten".** Module hängen sich per
  `App\Support\Benutzerbereiche::registrieren()` unter das Formular (z. B. verknüpftes
  Nextcloud-Konto mit Sperren/Entsperren); Fehler eines Bereichs werden als Hinweis gezeigt
  statt die Seite zu brechen (MODULES.md 5e).
- **Rollen als Gruppen.** Verwaltung → Rollen → „Mitglieder": Mitglieder einer Rolle von der
  Rolle aus zusammenstellen (Suche über alle Benutzer, Mehrfachauswahl, einzeln entfernen) –
  für Arbeitskreise und andere frei gepflegte Gruppen. Neue Spalte `roles.quelle`: Rollen, die
  ein Abgleich pflegt (z. B. Klassen aus Linear), tragen dort seinen Schlüssel; solche Rollen
  sind im Panel schreibgeschützt (Badge in der Liste), damit der nächste Lauf nichts zurückdreht.
  Module legen sie mit `Role::firstOrCreate([...], ['quelle' => 'linear'])` an.
- **Audit-Log.** Neuer Tab Verwaltung → „Audit" (Tabelle `audit_log`): Anmeldungen mit Weg
  (Passwort, Microsoft, Dauer-Cookie, Registrierung), fehlgeschlagene Anmeldungen mit Grund
  (falsches Passwort, gesperrt, nur Microsoft), Aussperrungen, Abmeldungen, Passwort-Änderungen
  und -Resets, 2FA-Änderungen, Profiländerungen sowie alle Verwaltungsaktionen an Benutzern
  (anlegen, ändern mit Vorher/Nachher, löschen, sperren, Anmeldeweg, TOTP-Reset, Reset-Link),
  Rollen, Modulen (an/aus, Sichtbarkeit, entfernen), Einstellungen und SMTP-Absendern. Filter
  nach Benutzer (als Handelnder oder Betroffener), Aktion, Freitext und Zeitraum; Einträge
  überleben das Löschen des Kontos (Name bleibt als Kopie). Module schreiben über
  `Audit::schreiben()` und benennen ihre Schlüssel mit `Audit::benennen()` (MODULES.md 5d).
  Aufräumen nachts nach `AUDIT_AUFBEWAHRUNG_TAGE` (Standard 365, 0 = nie).
- **Benutzerliste: „Angelegt" und „Zuletzt angemeldet".** Neue Spalte `users.zuletzt_angemeldet_am`,
  gesetzt bei jeder Anmeldung (auch per Dauer-Cookie); Sortierung nach Name, zuletzt angelegt
  oder zuletzt angemeldet (nie angemeldete ganz unten); Knopf „Verlauf" je Benutzer springt ins
  gefilterte Audit-Log.

### Geändert
- **Anmeldung prüft erst, dann meldet sie an.** Gesperrte und Nur-Microsoft-Konten wurden bisher
  angemeldet und sofort wieder abgemeldet; jetzt werden sie vorher abgewiesen. Sichtbarer Effekt:
  kein falsches „zuletzt angemeldet" und kein Anmeldung/Abmeldung-Paar im Audit-Log.
- **SMTP-Absender.** Unter Maillog → „SMTP-Absender" lassen sich eigene Postfächer mit eigenem
  Server-Zugang anlegen (Absenderadresse, Anzeigename, Antwort-an, Host/Port/Verschlüsselung,
  Zugangsdaten verschlüsselt; Testmail an sich selbst). Ein Modul markiert eine Mail mit
  `MailKonto::anMail($nachricht, $name, $antwortAn)`; der Ausgangskorb schickt sie dann über
  genau dieses Konto (`mail_outbox.mailer = konto-<id>`, Mailer wird beim Versand aus der DB
  eingehängt). Fehlt das Konto später oder ist es abgeschaltet, bleibt die Mail als
  fehlgeschlagen liegen statt mit falscher Absenderadresse rauszugehen.
- **Eigener Dialog statt Browser-Popups.** `confirm()`/`alert()` sind ersetzt: `data-bestaetigen`
  an Formular oder Knopf, `window.bestaetige()` / `window.hinweis()` im JS, und Bestandsschutz –
  bestehende `onsubmit="return confirm(…)"` fängt der Core ab und zeigt denselben Dialog. Kein
  Modul muss dafür angefasst werden. MODULES.md 5c.
- **Die Glocke in der Kopfzeile.** Neu ist `App\Support\Hinweise` – wie die Kontexthilfe eine
  Vermittlungsstelle: Ein Modul meldet über `Hinweise::anbieten(fn (User $user) => [...])`
  offene Zustände (`App\Support\Hinweis`: Titel, Link, Quelle, Anzahl), der Core zählt sie in
  den roten Punkt an der Glocke und listet sie im Klappmenü mit Link zur Seite, auf der man sie
  behebt. Der Core merkt sich nichts – der Hinweis bleibt, bis das Modul ihn nicht mehr liefert.
  Anlass: eine Route auf einen gelöschten Teams-Workflow, die außer im Log nirgends auffiel.
  MODULES.md 5b. Erste Nutzung: `do1emu/module-ekkon`.

### Geändert
- **Verwaltung in voller Breite.** Alle Admin-Tabs nutzen die ganze Bildschirmbreite (keine
  `max-w`-Begrenzer mehr, Rollen-Kacheln in den Benutzer-Formularen responsiv). Die
  Benutzerliste ist seitenweise (50 je Seite, Filter bleiben in der URL); die Einladungen haben
  einen Suchfilter (Name/E-Mail) und beide Listen dort sind seitenweise. „Alle verschicken"
  meint weiterhin alle wartenden, unabhängig von Suche und Seite.
- **Session-Cookie im Produktivbetrieb immer mit Secure-Flag.** Bisher hing das an
  `SESSION_SECURE_COOKIE` in der `.env` und fehlte auf den Servern; jetzt ist `production` der
  Auslöser, die `.env`-Zeile bleibt nur zum Abschalten.
- **Die Microsoft-Anmeldung bleibt bestehen („Angemeldet bleiben").** Bisher wurde beim
  Microsoft-Knopf kein Dauer-Cookie gesetzt – die Checkbox gibt es ja nur im Passwort-Formular –,
  also war nach Ablauf der Sitzung (`SESSION_LIFETIME`, standardmäßig 120 Minuten) praktisch
  täglich eine neue Anmeldung fällig. `Auth::login(..., remember: true)` setzt das Cookie jetzt
  beim SSO-Login. Wer hereinkommt, hat sich gerade bei Microsoft ausgewiesen; ihn täglich erneut
  hinzuschicken schützt nichts. Damit die Rückkehr über das Cookie nicht an der Zwei-Faktor-Abfrage
  hängen bleibt (die Sitzung ist dann neu, der Merker aus dem SSO-Ablauf fehlt), lässt
  `EnsureTwoFactorChallenge` solche Rückkehrer durch – **aber nur, wenn das Konto ausschließlich
  über Microsoft hereinkommt** (`nurUeberMicrosoft()`). Bei Administratoren, die sich auch mit
  Passwort anmelden dürfen, könnte das Cookie von einer Passwort-Anmeldung stammen; dort bleibt
  die 2FA-Abfrage bestehen.

### Hinzugefügt
- **Menüpunkte können laufzeitabhängig ausgeblendet werden.** `ModuleManifest::item()` nimmt
  optional eine `visibleWhen`-Closure; liefert sie `false`, blendet die Navigation den Punkt aus
  (zusätzlich zur Rollen-Prüfung). Gedacht für Zustände, die sich nicht über Rollen abbilden
  lassen – etwa ein Saison-Schalter „Bewertungen erlauben". Die Closure wird je Anfrage
  ausgewertet (nicht beim Boot); Fehler in ihr blenden den Punkt nicht aus (im Zweifel sichtbar).

### Sicherheit
- **npm-Lock: postcss auf abgesicherte Version** (GHSA-r28c-9q8g-f849, Path-Traversal beim
  automatischen Source-Map-Laden; reine Build-Abhängigkeit, kein Laufzeit-Risiko). Behoben in
  der Repo-Lock — die Server ziehen es mit dem nächsten Deploy nach.

### Hinzugefügt
- **Anmeldung mit dem Microsoft-Konto (Entra ID / Microsoft 365).** Auf der Anmeldeseite gibt es
  den Knopf „Mit Microsoft anmelden" – aber nur, wenn in der `.env` Zugangsdaten stehen
  (`MS_TENANT_ID`, `MS_CLIENT_ID`, `MS_CLIENT_SECRET`); ohne sie ändert sich für eine Instanz gar
  nichts. Umgesetzt ohne Fremdpaket als üblicher OpenID-Connect-Ablauf (Authorization Code + PKCE,
  `state` und `nonce`) in `App\Support\Microsoft\MicrosoftSso`; die maßgebliche Identitätsquelle ist
  die Graph-Antwort auf `/me`, geprüft werden zusätzlich Empfänger und Tenant des ID-Tokens.
  **Wer hereinkommt:** Bestehende Konten werden beim ersten Mal über die E-Mail-Adresse zugeordnet
  (danach über die unveränderliche Objekt-ID in `users.microsoft_id`). **Neu angelegt** wird nur, wer
  Mitglied einer in `MS_GRUPPEN` freigegebenen Microsoft-365-Gruppe ist (Gruppen aus dem
  `groups`-Anspruch des Tokens, ersatzweise über Graph `checkMemberGroups`); ohne Eintrag wird
  niemand angelegt. Die in `MS_ROLLEN` eingestellten Rollen bekommt jeder, der sich über Microsoft
  anmeldet – auch bestehende Konten, und stets nur ergänzend. Gesperrte Konten bleiben gesperrt.
  **Das lokale Passwort entfällt:** Ist ein Konto einmal über Microsoft hereingekommen, wird die
  Anmeldung mit Passwort abgelehnt (ebenso „Passwort vergessen"), und im Profil steht der Hinweis
  dazu. **Administratoren sind ausgenommen** – ihr Passwort bleibt gültig, damit bei einer Störung
  bei Microsoft niemand vor der eigenen Tür steht; in der Benutzerliste ist das vermerkt. Wird die
  Microsoft-Anmeldung in der `.env` abgeschaltet, ist der Passwort-Weg für alle sofort wieder offen.
  In der Benutzerübersicht lässt sich der Anmeldeweg je Benutzer **von Hand umschalten** (Spalte
  `users.anmeldeweg`): auf „nur Microsoft" – auch für Konten, die sich noch nie so angemeldet haben –
  und wieder zurück auf „Passwort erlaubt", damit niemand versehentlich dauerhaft ausgesperrt bleibt.
  Wer über Microsoft kommt, wird nicht noch einmal nach dem
  zweiten Faktor gefragt. Jeder Versuch landet in `microsoft_anmeldungen` und ist unter
  **Verwaltung → Microsoft-SSO** samt Fehlergrund, geltenden Werten und Einrichtungsanleitung
  sichtbar.
- **Admin-Fehlerseite & Systemlog im Browser.** Eingeloggte Administratoren sehen bei einem
  Fehler die detaillierte Laravel-Fehlerseite direkt im Browser – die Middleware
  `AdminSiehtFehlerdetails` schaltet `app.debug` **nur für ihren eigenen Request** ein, `APP_DEBUG`
  bleibt für alle anderen aus (kein Datenleck). Dazu ein neuer Reiter **Verwaltung → Logs**
  (`admin.logs.index`, `Admin\LogController`): zeigt die letzten Einträge der Laravel-Logdateien
  (neueste zuerst, je Datei die letzten 300 KB, mit aufklappbaren Details), damit man für die
  Fehlersuche nicht mehr per SSH ins Logfile schauen muss.
- **Maillog: neue Spalte „Modul" und eigener Absender je Modul+Auslöser.** Das Log trennt jetzt
  zwei Achsen: `modul` (Core oder Modulname) und `quelle` (der Auslöser, z. B. „Zahlungserinnerung").
  Ein ausdrücklich gesetzter Auslöser-Header **gewinnt über den Klassennamen** – dadurch steht dort
  ein sprechender Name statt der Mailable-Klasse (z. B. nicht mehr „KundenNachricht"). Die Eiligkeit
  (2FA/Passwort) wird weiterhin am Klassennamen erkannt und bleibt davon unberührt. Neuer Header
  `X-Intranet-Modul` (`VorlagenMailer::MODUL_HEADER`); `senden()`/`quelleMarkieren()` nehmen einen
  `$modul`-Parameter. Unter Verwaltung → Maillog → „Absender je Auslöser" lässt sich je Kombination
  ein eigener Absender und eine Antwort-Adresse festlegen (Tabelle `mail_absender`); ist eine Zeile
  hinterlegt, **gewinnt sie** über den Absender, den das Modul selbst setzt – sonst bleibt alles wie
  bisher. Neu ist `App\Support\Mailausloeser`, eine Vermittlungsstelle, über die Module ihre Auslöser
  anmelden, damit man den Absender einstellen kann, bevor die erste solche Mail rausging.
- **Kontexthilfe: der Fragezeichen-Knopf in der Kopfzeile.** Neu ist `App\Support\Hilfe` – eine
  Vermittlungsstelle, mehr nicht: Ein Modul meldet über `Hilfe::anbieten(fn ($route, $user) => …)`
  einen Auflöser an, der Core fragt beim Rendern der Kopfzeile, ob es zur aktuellen Route eine
  Anleitung gibt. Ist kein Anbieter da (kein Wiki installiert), rendert `<x-hilfe-knopf />` nichts –
  eine Instanz ohne Wiki bekommt also keinen toten Knopf. Der Core weiß dabei nichts über das Wiki
  und speichert selbst keine Hilfetexte. Erste Nutzung: `do1emu/module-wiki`.
- **Hilfetexte des Cores unter `resources/hilfe/*.md`.** Anleitungen zu Startseite, Profil und
  Zwei-Faktor, Benutzern, Rollen, Modulen, Mailvorlagen, Mailversand, Einladungen, sprechenden
  Adressen und Einstellungen. Sie liegen als Datei im Repo (nicht in der Datenbank), damit sie zur
  Programmversion gehören und mit ihr deployt werden; jedes Modul darf denselben Ordner mitbringen.
  Eingelesen werden sie vom Wiki-Modul (`php artisan wiki:hilfe-sync`) – ohne Wiki liegen sie
  einfach nur da.
- **Drei neue Modul-Icons:** `network` (bx-network-chart), `wifi` (bx-wifi) und `server`
  (bx-server). Erste Nutzung: das neue Netzwerk-Modul (`do1emu/module-netzwerk`) und seine
  künftigen Unterseiten (Karte, Switches, WLAN).
- **Drei weitere Modul-Icons:** `help` (bx-help-circle), `tag` (bx-purchase-tag) und `history`
  (bx-history) – für Kontexthilfe, Rollen-Tags und Änderungsverlauf im Wiki-Modul.
- **Der Ausgangskorb hat eine freie `referenz`-Spalte.** Ein Modul kann seine verschickten Mails
  darüber im Maillog gezielt wiederfinden – gesetzt über den internen Header `X-Intranet-Referenz`
  (`VorlagenMailer::senden(..., $quelle, $referenz)` bzw. `quelleMarkieren($nachricht, $quelle, $referenz)`),
  der beim Einliefern ausgelesen und wieder entfernt wird. Der Core wertet die Referenz nicht selbst
  aus. Erste Nutzung: das Newsletter-Modul zeigt damit auf der Ausgaben-Seite den echten
  Zustellstatus je Empfänger.
- **Eine über `Mail::html()` verschickte Mail kann ihren Auslöser fürs Maillog benennen.**
  `VorlagenMailer::senden()` nimmt dafür einen optionalen Namen; wer `Mail::html()` direkt
  aufruft, setzt ihn über `VorlagenMailer::quelleMarkieren($nachricht, 'Newsletter')`. Der Name
  reist als interner Header `X-Intranet-Quelle` zum Ausgangskorb, wird dort ausgelesen und wieder
  entfernt (er hat in der ausgehenden Mail nichts verloren). Bisher stand bei solchen Mails im
  Maillog nur „—", weil es keine Mailable-Klasse gibt, an der der Auslöser erkennbar wäre.
  Auslöser des Ganzen: das Newsletter-Modul.
- **Eine Vorlage kann sich ihren Rahmen aussuchen.** Bisher gab es genau einen (`_rahmen`), in den
  jede Mail gelegt wurde. `VorlagenDefinition` hat jetzt ein optionales Feld `rahmen`; `null`
  heißt „ich bin selbst einer". Damit dürfen Module eigene Rahmen anmelden – der Newsletter tut
  das, weil ein Rundbrief anders aussehen darf als eine Passwort-Mail. Bestehende Vorlagen merken
  nichts davon. Die Übersicht unter *Mailvorlagen* trennt jetzt **Rahmen** und **Mails**.
- **HTML- und Textfassung dürfen unterschiedliche Werte bekommen** (`VorlagenMailer::senden()`
  und `rendern()` nehmen ein zweites Werte-Array). Nötig, sobald ein Platzhalter HTML enthält:
  Im Klartext hätten Tags nichts verloren. Das Logo wurde seit jeher genauso behandelt – die
  Sonderbehandlung ist jetzt allgemein nutzbar.
- **Eine Vorlage kann eigene Vorschauwerte mitbringen** (`VorlagenDefinition::$beispiele`). Vorher
  zeigte der Editor für modul-eigene Platzhalter nur `[schluessel]`.
- Icon-Namen `envelope` und `send` für `<x-module-icon>`.

### Geändert
- **Der Mailvorlagen-Editor hat Reiter** statt zweier nebeneinanderliegender Spalten:
  *Formatierte Fassung* · *Reiner Text* · *Vorschau* (die Testmail sitzt jetzt in der Vorschau,
  wo sie hingehört). Betreff und Platzhalter-Knöpfe stehen darüber, weil sie in jedem Reiter
  gebraucht werden. Dadurch nimmt jedes Feld die volle Seitenbreite ein.
- **Der Rahmen (`_rahmen`) hat ein neues Standard-Layout**, nachgebaut nach dem Seitenlayout ohne
  Sidebar: weiße Kopfzeile mit grauer Unterkante statt des indigo Balkens, Haupttitel links,
  Logo rechts. Wer den Rahmen schon angepasst hat, behält seine Fassung – der neue Standard
  greift erst nach „Auf Standard zurücksetzen".
- **Der Rahmen wird nur noch als Quelltext bearbeitet.** Er ist ein vollständiges HTML-Dokument;
  ein Rich-Text-Feld verwirft `<!DOCTYPE>` und `<html>` schon beim Einlesen und schrieb den
  Rumpf beim Speichern zurück. Alle anderen Vorlagen sind HTML-Ausschnitte und behalten das
  Formatier-Feld.
- **Module ohne sichtbare Unterseite erscheinen nicht mehr in Sidebar und Dashboard.** Ein Modul,
  das (noch) keine Seiten mitbringt, hatte dort nur ein totes Ziel (`#`) – so ging es einem
  Modul, das nur Hintergrund-Aufgaben mitbringt. Dieselbe Regel greift benutzerbezogen: Wer keinen
  einzigen Unterpunkt sehen darf, dem wird das Modul auch nicht mehr angeboten. In der
  **Modulverwaltung bleibt es unverändert sichtbar**, sonst ließe es sich weder einordnen
  noch entfernen.
- **`deploy.sh` zieht die eigenen Module automatisch nach.** Statt `composer install` läuft nun
  `composer update "do1emu/*"` – jeder Deploy holt die neueste per Constraint erlaubte Version der
  `do1emu/*`-Module (Fremdpakete bleiben lockgenau). Dazu startet `deploy.sh` sich selbst mit der
  neuen Fassung neu, wenn ein `git pull` das Skript verändert hat – so genügt **ein** `./deploy.sh`,
  auch wenn sich das Deploy-Skript selbst ändert. Setzt voraus, dass nur getaggt wird, was live soll.

### Behoben
- **Breite Inhalte ragten aus dem Formatier-Feld heraus.** Eine Mail-Tabelle mit fester Breite
  stand sichtbar über den Rand des Eingabekastens hinaus (gemessen: 1412 px Inhalt in einem
  880 px breiten Feld). Bilder und Tabellen werden jetzt auf die Feldbreite begrenzt, der Rest
  scrollt im Feld.
- **Die Live-Vorschau der Mailvorlagen hat nie aktualisiert.** Alpines Magie (`$root`, `$refs`)
  ist nur im Auswertungs-Kontext von Alpine verfügbar; in einem `setTimeout`- oder
  `await`-Callback ist sie `undefined`. Der Zugriff warf eine TypeError, die das `try/catch` der
  Vorschau als „unkritisch" verschluckte – die Vorschau blieb still auf dem ersten Stand stehen
  und sah dabei normal aus. Jetzt ist der Betreff regulärer Alpine-Zustand statt DOM-Zugriff, die
  Elementbezüge werden einmal in `init()` gemerkt, und eine laufende Nummer je Anfrage verhindert,
  dass eine ältere Antwort eine neuere überschreibt.
- **Der Rahmen rahmte sich in seiner eigenen Vorschau selbst ein** (zwei `<body>`). Beim
  Bearbeiten des Rahmens wird er jetzt direkt gerendert; sein `{{ inhalt }}` kommt aus den
  Vorschau-Werten.

### Hinzugefügt
- **Vorschau-Werte je Vorlage.** Der Editor zeigt genau die Platzhalter *dieser* Vorlage als
  Eingabefelder (statt eines festen Benutzer-Dropdowns) – bei einer Ekkon-Meldung also
  `ueberschrift`/`text`/`quelle`, beim Passwort-Reset `name`/`link`. Kennt eine Vorlage `name`,
  gibt es zusätzlich eine Suche nach Name/E-Mail, die einen echten Benutzer übernimmt.
- **Spalte `users.import_email`** + **Mailvorlage „Anmelde-Adresse geändert" (`login_geaendert`).**
  Gegenstück zu `import_name` für die E-Mail; die neue Vorlage ist im Backend bearbeitbar wie die
  anderen und geht an die **alte** Adresse, wenn ein Import die Anmelde-E-Mail eines bereits
  registrierten Benutzers ändert. (Genutzt vom Linear-Benutzerabgleich.)
- **Spalte `users.import_name`.** Merkt sich den Namen, den ein Import zuletzt gesetzt hat.
  Damit können importierende Module (z. B. der Linear-Benutzerabgleich) unterscheiden, ob ein
  Benutzer seinen Namen selbst geändert hat: Stimmt `name` noch mit `import_name` überein, zieht
  eine Namensänderung aus der Quelle nach; weichen sie ab, bleibt die selbst gewählte Fassung.
- **Mailvorlagen bearbeiten (Verwaltung → Mailvorlagen).** Betreff, HTML und Textfassung jeder
  Mail lassen sich anpassen – mit formatierter Eingabe (WYSIWYG), Umschalter auf den
  HTML-Quelltext und Live-Vorschau im echten Rahmen. Ein gemeinsames Layout (`_rahmen`)
  umschließt jede Mail. Beide Fassungen (HTML + Text) werden verschickt. Platzhalter
  (`{{ name }}` usw.) werden per Textersetzung eingesetzt, **nicht** über Blade gerendert –
  wer eine Vorlage bearbeitet, kann damit keinen Code ausführen. Gespeichert wird nur, was vom
  Standard abweicht; „Auf Standard zurücksetzen" löscht die Anpassung, sodass eine spätere
  Core-Verbesserung wieder greift. Einladung und Passwort-Reset nutzen die Vorlagen bereits;
  Module können eigene anmelden. Dazu eine **Testmail** an eine frei eingegebene Adresse mit den
  aktuell im Editor stehenden Texten, wahlweise mit den Daten eines gewählten Benutzers – der
  `link`-Platzhalter bleibt dabei aus Sicherheitsgründen immer ein Beispiel.
- **Einladungs-Puffer (Verwaltung → Einladungen).** Importe merken Zugangslinks nur vor;
  verschickt wird erst nach Freigabe durch einen Menschen — einzeln oder alle auf einmal.
  Ein Import legt schnell hunderte Benutzer an, und verschickte Mails holt man nicht zurück.
  Der Reiter zeigt die Zahl der Wartenden, die Administratoren bekommen **eine** Sammelmeldung
  (nicht eine Mail je Benutzer). Benutzer mit künstlicher Adresse werden gar nicht erst
  vorgemerkt, und mehrfaches Vormerken erzeugt keine Dubletten — ein zweiter Importlauf ist
  damit ungefährlich.
- **Benutzer sperren statt löschen.** Neue Felder `gesperrt_am` / `gesperrt_grund`, Schalter in
  der Benutzer-Verwaltung. Wer die Schule verlässt, soll sich nicht mehr anmelden können –
  seine Bestellungen, Zeugnisse und Protokolleinträge müssen aber bleiben; Löschen wäre dafür
  das falsche Werkzeug. Die Sperre wirkt **sofort**, auch in einer laufenden Sitzung
  (Middleware `GesperrteAbmelden`) – beim nächtlichen Abgleich ist die offene Sitzung von
  gestern der Regelfall, nicht die Ausnahme. Das eigene Konto lässt sich nicht sperren.
- **Künstliche Mailadressen können den Server nicht verlassen.** Adressen mit Endungen aus
  `mail.unzustellbare_endungen` (Standard `.intern`) werden weder eingeliefert noch versendet.
  Nötig für importierte Schüler ohne eigene Mailadresse. Gemischte Empfänger werden bereinigt
  statt verworfen, damit eine Rundmail nicht an einem einzigen Schüler scheitert.
- **`php artisan modules:uninstall <key>` – das Gegenstück zu `modules:sync`.** Bisher gab es
  nur den Weg hinein: `composer remove` ließ Modul-Zeile, Menüpunkte samt Rollen, sprechende
  Adressen und die Tabellen des Moduls zurück. Der neue Befehl zeigt erst, was am Modul hängt
  (inklusive Tabellen und deren Zeilenzahlen), fragt nach und räumt dann auf.
  Standardmäßig **nur die Registrierung** – Tabellen fasst er erst mit `--mit-daten` an,
  `--dry-run` zeigt alles nur an.
  ⚠️ Reihenfolge: erst deinstallieren, **dann** `composer remove` – mit dem Paket verschwinden
  seine Migrationsdateien, danach ist kein Zurückrollen mehr möglich. Der Befehl erkennt diesen
  Fall und verweigert `--mit-daten`, statt stillschweigend nur die halbe Arbeit zu machen.
  Damit der Core weiß, welche Migration zu welchem Modul gehört, trägt das `ModuleManifest`
  jetzt sein Paketverzeichnis (`basePath`) – gesetzt vom `ModuleServiceProvider`, Module
  müssen nichts tun.
- **Deinstallieren räumt auch dann auf, wenn das Paket schon weg ist.** Neue Tabelle
  `module_migrations`: Bei jedem `modules:sync` merkt sich der Core, welche Migration zu
  welchem Modul gehört und welche Tabellen sie anlegt. Diese Aufzeichnung überlebt das Paket.
  Vorher galt: kein Paket → keine Migrationsdatei → kein `down()` → die Tabelle blieb für
  immer stehen, und der Haken *„Auch die Tabellen löschen"* wurde gar nicht erst angeboten.
  Jetzt wird sie in dem Fall direkt verworfen; der Dialog sagt auch dazu, dass es diesmal ohne
  `down()` geschieht. Bleibende Grenze: Migrationen, die nur bestehende Tabellen ändern, sind
  ohne ihr `down()` nicht rückgängig zu machen – und wer vor dieser Änderung verwaist ist, hat
  keine Aufzeichnung.
- **Entfernen-Knopf unter Verwaltung → Module.** Derselbe Vorgang ohne Konsole: eingeklappt
  hinter *„Modul entfernen"*, zeigt vorher, was daran hängt – inklusive der Tabellen des
  Moduls mit ihrer aktuellen Zeilenzahl. Das Häkchen *„Auch die Tabellen des Moduls löschen"*
  verlangt zusätzlich, den Modul-Schlüssel abzutippen. Die Erfolgsmeldung nennt den
  `composer remove`-Befehl, denn das Paket muss weiterhin von Hand aus der `composer.json` –
  sonst steht das Modul beim nächsten `modules:sync` wieder da.

### Geändert
- **SEO-Liste nach Bereichen gebündelt.** Die Übersicht führt den Bereich an, alles darunter
  hängt eingeklappt daran – aufzuklappen über *„X Unterlinks"*. In einem gewachsenen System
  standen sonst hunderte gleichrangiger Zeilen untereinander, und die eine, die man ändern
  will, ging darin unter. Bewusst nur **eine** Ebene: Auch `…ekkon.notifications.create` hängt
  direkt unter `…ekkon.index`, statt Klapp-Ebenen in Klapp-Ebenen zu schachteln.
- **Geerbter Pfad ist sichtbar.** Bei einer Unterseite steht der Pfad, der sich aus dem
  Stammpfad ergibt, als graue Vorgabe im Feld (`rollen/create`) – man sieht also, was
  passiert, wenn man nichts tut, statt es sich denken zu müssen.
- **Technische Namen ohne `.index`.** Aus `module.ekkon.index` wird `module.ekkon`. Nur die
  Anzeige; gespeichert wird weiterhin der vollständige Routen-Name.
- **SEO-Liste lesbar gemacht:** In der Spalte *Seite* stand fast überall „Index" – das ist nur
  die technische Bezeichnung für die Übersicht einer Gruppe und sagte niemandem, welche Seite
  gemeint ist. Jetzt steht dort die **Beschriftung aus der Seitenleiste** („Kategorien"), also
  das Wort, unter dem man die Seite kennt und das man im Admin selbst pflegt. Seiten ohne
  Menüpunkt bekommen einen Notbehelf aus dem Routen-Namen, ebenfalls ohne das angehängte `.index`.
- **Eine Adresse gilt für den ganzen Bereich.** Bisher wurde nur die eine Seite umbenannt, deren
  Zeile man bearbeitet hat – die Übersicht lag danach unter `/kategorien`, das Bearbeiten aber
  weiter unter `/modules/schulkantine/kategorien/1/bearbeiten`. Jetzt wirkt der Eintrag als
  **Stammpfad**: Alles, was darunter liegt, zieht mit. Ein eigener Eintrag für eine Unterseite
  schlägt den Stammpfad. Verglichen wird bewusst mit Schrägstrich, damit `kategorien-import`
  nicht mitwandert, nur weil es gleich anfängt.

### Hinzugefügt
- **Adressen von Unterseiten sind relativ zum Bereich.** Im Feld steht nur der eigene Teil
  (`benachrichtigungen`), der Bereich davor als fester Vorsatz (`ekkon/`). Zusammen ergibt
  das `/ekkon/benachrichtigungen`. Wird der Bereich später auf `ekkon3` geändert, wandert
  alles darunter **automatisch** mit – ohne dass man eine einzige Unterseite anfasst.
- **Häkchen „Absoluter Pfad"** je Unterseite: Der Eintrag gilt dann als vollständige Adresse
  statt relativ zum Bereich, die Seite steht also bewusst außerhalb. Neue Spalte
  `route_settings.absoluter_pfad`.
- Die Eindeutigkeit auf `route_settings.pfad` entfällt: Bei relativen Angaben dürfen zwei
  Bereiche beide ein `benachrichtigungen` haben – daraus werden ja zwei verschiedene
  Adressen. Kollisionen prüft der Controller jetzt an der **fertigen** Adresse.

### Behoben
- **Routen mit derselben Adresse wandern gemeinsam.** `GET /admin/roles` zeigt die Übersicht,
  `POST /admin/roles` legt an – nur die erste trägt einen Namen und damit den Eintrag. Die
  namenlose überschrieb die bereits umbenannte, je nach Reihenfolge des Routers: Es stand
  „Gespeichert", die Adresse blieb aber stehen. Nebenbei zeigt das Formular der Übersicht
  nach dem Umbenennen jetzt nicht mehr ins Leere.
- **Sprechende Adressen wirkten überhaupt nicht.** Menüpunkte zeigten weiter auf die
  technische Adresse, der direkte Aufruf der neuen endete im 404. Ursache: Die Umschreibung
  lief im `boot()` des `AppServiceProvider` – Laravel lädt die Routen aber erst in einem
  `booted`-Callback, also **nach** allen Providern, bei aktivem `route:cache` sogar in einem
  zweiten, noch später laufenden. Umgeschrieben wurde damit an einer Sammlung, die es zu dem
  Zeitpunkt noch gar nicht gab. Jetzt erledigt das eine globale Middleware, die im Kernel vor
  dem Routing läuft – dort sind die Routen garantiert da, mit und ohne Cache.
- **`generated::…`-Einträge in der SEO-Liste.** `route:cache` vergibt unbenannten Routen selbst
  einen Namen; die Liste hielt sie deshalb für Seiten. Trat nur auf Servern mit Routen-Cache auf,
  lokal nie.
- **Adresse ließ sich nicht zurücknehmen.** Beim Leeren von Adresse und Titel wurde der Eintrag
  über die Abfrage gelöscht – das löst keine Model-Ereignisse aus, der zwischengespeicherte
  Eintrag blieb also bestehen und die alte Wunschadresse galt weiter.

### Hinzugefügt
- **`deploy.sh`:** Ein Aufruf statt einer Handvoll getippter Befehle – Wartungsmodus,
  `git pull`, Composer, Assets, Migrationen, Caches, und am Ende kommt die Seite auch dann
  wieder hoch, wenn unterwegs etwas schiefgeht. Die Pfade zu PHP/Composer/npm unterscheiden
  sich je Server (Plesk 8.5 per vollem Pfad, VM anders), deshalb stehen sie in einer
  nicht versionierten `deploy.env` daneben; Vorlage: `deploy.env.example`.
- **SEO (Verwaltung → Reiter SEO):** Jede Seite kann eine **sprechende Adresse** und einen
  **festen Titel** bekommen. Die Adresse **ersetzt** die bisherige – auch Menüpunkte und
  interne Verweise zeigen danach dorthin, ohne dass ein Modul etwas ändern muss. Möglich wird
  das, indem die Route **selbst** umgeschrieben wird (`RoutenAliase`, im `boot()`) statt
  Laravels URL-Erzeugung zu unterwandern: Der Ersatz greift dadurch an beiden Enden zugleich,
  beim Auflösen einer Anfrage und bei jedem `route()`-Aufruf. Verträgt sich mit `route:cache`,
  weil die bereits geladene Sammlung im Speicher umgebaut wird.
  Die alte Adresse bleibt als **Weiterleitung** bestehen (302, nicht 301 – ein Alias lässt sich
  jederzeit zurücknehmen, eine dauerhafte Weiterleitung brennt sich in Browsern fest).
  Angeboten werden nur benannte GET-Seiten **ohne Platzhalter**; Kollisionen mit bestehenden
  Adressen werden abgefangen, sonst könnte man die Startseite verdecken. Die Liste ist nach
  Modul und Volltext filterbar (ohne Knopf). Neue Tabelle `route_settings`.
  Ohne vergebenen Alias entsteht **kein Aufwand**: Ist die Tabelle leer, passiert im `boot()`
  gar nichts.
- **Einstellungen (Verwaltung → erster Reiter):** Werte, die Administratoren im Betrieb ändern
  können sollen, ohne an die `.env` zu müssen – **Haupttitel**, **Logo** und **Favicon**
  (beide als Upload, Logo erscheint in Kopfzeile und auf der Anmeldeseite) sowie das
  **Mail-Stundenlimit**. Neue Tabelle `settings` als Schlüssel/Wert-Speicher (gecacht), damit
  nicht jede neue Kleinigkeit eine Migration erzwingt. Das in der Verwaltung gesetzte
  Stundenlimit wird **ausschließlich hier** gepflegt – es hängt am Vertrag des Mailproviders,
  nicht am Server, und steht darum bewusst nicht in der `.env`. Standard: kein Limit.
- **Browser-Titel nach Konvention `{Haupttitel} – {Modul} – {Seite}`.** Module müssen dafür
  **nichts tun**: Das Modul ergibt sich aus dem Routen-Namen, die Seite aus dem passenden
  Menüpunkt (längster Treffer gewinnt, damit Unterseiten den Oberpunkt erben). Wo das nicht
  reicht, setzt die View den Teil selbst: `<x-slot name="titel">Schüler bearbeiten</x-slot>`.
  Leere Teile und Wiederholungen fallen weg – das Dashboard heißt schlicht `{Haupttitel}`.
  Das Favicon wird wurzelrelativ eingebunden (nicht über `APP_URL`), weil dieses Intranet oft
  über mehrere Adressen erreichbar ist – intern per IP, extern per Domain.
- **Mail-Ausgangskorb (`mail_outbox`):** Alle ausgehenden E-Mails werden zwischengelagert
  und vom neuen Task `mail:ausliefern` im erlaubten Takt verschickt. Löst zwei Dinge auf
  einmal: die **Drosselung** (Stundenlimit aus der Verwaltung, gleitend über 60 Minuten – der
  Provider erlaubt oft nur wenige hundert Mails je Stunde) und ein **Versand-Protokoll**
  (Zeitpunkt, Empfänger, Betreff, Status, Fehlertext, Message-ID), das Laravel von sich aus
  nicht führt. Die Message-ID ist der Schlüssel, um später Zustellmeldungen des Providers
  (zugestellt/unzustellbar) daran zu hängen.
  Abgefangen wird über `MessageSending` – gibt der Listener `false` zurück, bricht Laravel
  den Sofortversand ab. **Module müssen dafür nichts tun und nichts wissen**; auch künftige
  laufen automatisch mit. Zeitkritische Mails (2FA-Code, Passwort-Link) haben Vorfahrt in
  der Warteschlange, konfigurierbar über `mail.outbox.eilig`.
  ⚠️ **Braucht einen Cron für `schedule:run`** – ohne den bleibt der Korb voll und es geht
  keine Mail mehr raus. Zum Abschalten: `MAIL_OUTBOX=false` (dann verhält sich alles wie
  vorher, ungedrosselt und ohne Protokoll).
- **Menü-Gruppen:** Module mit vielen Unterseiten können verwandte Punkte optisch unter
  einer aufklappbaren Überschrift bündeln – im Manifest über den neuen Parameter
  `group:` an `->item(...)`, z. B. `->item('schuljahre', 'Schuljahre', …, group: 'Verwaltung')`.
  Neue Spalte `group_label` an `module_menu_items` (nullable, ohne Gruppe wie bisher eine
  eigene Zeile). Die Gruppe erscheint an der Position ihres ersten Mitglieds und ist
  aufgeklappt, wenn der aktive Punkt darin liegt.
  Bewusst **rein optisch**: keine Eltern-Einträge, keine Verschachtelung in der Datenbank.
  Jeder Menüpunkt bleibt ein eigener Eintrag mit eigenen Rollen – an `EnsureModuleAccess`,
  `Module::homeUrl()` und der Modul-Verwaltung (Drag & Drop) ändert sich nichts. Eine Gruppe,
  von der ein Benutzer keinen einzigen Punkt sehen darf, erscheint gar nicht erst.
- **Cookie-Hinweis:** schlichtes Banner (unten), das darüber informiert, dass die Seite
  ausschließlich technisch notwendige Cookies verwendet – ohne Ablehnen-Option. Erscheint
  auf eingeloggten Seiten und der Login-Seite; die Bestätigung wird lokal im Browser
  gemerkt (`localStorage`, kein zusätzliches Cookie). Partial `layouts/cookie-notice`.
- **Zeitzone konfigurierbar:** `APP_TIMEZONE` in der `.env` (Default weiterhin `UTC`,
  Empfehlung `Europe/Berlin`). Wirkt auf Anzeige, `now()` und den Task-Scheduler.

### Behoben
- **„Dieses Gerät merken" (2FA) überlebt jetzt Deploys:** Der serverseitige Trust-Token
  lag im App-Cache und wurde damit von `cache:clear`/`optimize:clear` (Teil jedes Deploys)
  mitgelöscht — gemerkte Geräte wurden faktisch bei jedem Deploy vergessen. Der Token liegt
  jetzt in einer eigenen Tabelle `two_factor_trusted_devices` und übersteht Cache-Leerungen.
  Sicherheitsmodell (verschlüsseltes Cookie **+** serverseitiger Abgleich) unverändert.
- **Tailwind scannt Modul-PHP:** Klassen, die Module aus PHP-Code liefern (nicht nur
  aus Blade-Views), landen jetzt im CSS-Build (`vendor/do1emu/module-*/src/**/*.php`).

### Geändert (Sicherheit)
- **Modul-Sichtbarkeit = Zugriffsrecht (Default-Deny):** Die Rollen an den Menü-Unterpunkten
  (Verwaltung → Module) steuern jetzt Navigation UND Seitenzugriff (neue Middleware
  `EnsureModuleAccess` an der `web`-Gruppe, greift für alle `module.{key}.*`-Routen).
  Neue Regel: **keine Rolle am Punkt = nur Administratoren**; „für alle" wählt man explizit
  über die Basis-Rolle `user`. Technische Routen ohne eigenen Menüpunkt sind erreichbar,
  wenn der Benutzer mindestens einen Punkt des Moduls sehen darf. Ein Modul erscheint im
  Menü, sobald ein Unterpunkt sichtbar ist (Modul-Rollen entfallen; `admins_only` bleibt
  als harte Sperre). **Bestands-Migration:** vorhandene rollenlose Punkte erhalten einmalig
  die Rolle `user`, damit sich bestehende Installationen nicht ändern.
- **Selbst-Registrierung standardmäßig geschlossen:** `/register` leitet zum Login um,
  sobald mindestens ein Benutzer existiert. `REGISTRATION_ENABLED=true` in der `.env`
  öffnet sie wieder. Ausnahme: auf frischen Installationen (0 Benutzer) bleibt sie offen,
  damit der erste Admin angelegt werden kann.

### Hinzugefügt
- **Zwei-Faktor-Authentifizierung** — immer verfügbar, **Opt-in je Benutzer** im Profil:
  Standard-Faktor ist ein 6-stelliger Code per E-Mail (10 Min gültig, max. 5 Versuche,
  Neuversand-Drossel); optional **TOTP** per Authenticator-App (z. B. Vaultwarden;
  QR-Code + Secret, Bestätigung per erstem Code) statt Mail-Codes. TOTP nach RFC 6238
  ohne externe Abhängigkeit (`App\Support\Totp`). Die Sperre hängt global an der
  `web`-Gruppe und schützt automatisch auch alle Modul-Routen.
  `.env`: **`FORCE_2FA=true`** macht 2FA für alle Benutzer verpflichtend;
  **`TWO_FACTOR_REMEMBER_DAYS`** (Standard 30, 0 = aus) steuert „Dieses Gerät merken"
  bei der Code-Abfrage (verschlüsseltes Cookie + serverseitige Gegenprüfung).
- **Admin: „TOTP zurücksetzen"** in der Benutzer-Verwaltung (z. B. bei Handy-Verlust) —
  der Benutzer fällt auf Mail-Codes zurück und kann TOTP neu einrichten.
- Feature-Tests für die komplette 2FA-Strecke (`tests/Feature/TwoFactorTest.php`).
- Weitere Icons in der `module-icon`-Whitelist (`restaurant`, `edit`, `back`, `plus`,
  `trash`, `download`, `search`, `save`, `x`, `like`, `trophy`) – für die Oberflächen der Module.

### Geändert
- Tailwind-`content` scannt jetzt auch die Blade-Views installierter Module
  (`vendor/do1emu/module-*/resources/views`), damit deren CSS-Klassen im Build landen.

## [0.2.0] - 2026-07-02

### Hinzugefügt
- **Rollen-System:** Tabellen `roles` (mit sprechendem Schlüssel `role_id`) und
  `user_roles` (n:n), Beziehung `User::roles()`.
- **Rollen-Adminpanel** (*Verwaltung → Rollen*): Rollen anlegen, umbenennen und löschen.
- **System-Rollen `admin` und `user`** (`is_system`): fest und unlöschbar. Jeder
  Benutzer erhält automatisch die Rolle `user` (auch beim Import); Bestand per
  Migration nachgetragen.
- **Aktion „Alle Zuweisungen aufheben"** für Nicht-System-Rollen (mit Warn-Modal);
  Löschen nur noch bei Rollen ohne Zuweisungen möglich.
- **Benutzer-Verwaltung** (*Verwaltung → Benutzer*): CRUD, Rollen zuweisen/entziehen,
  E-Mail unveränderbar, Willkommens-Mail für neue Benutzer, Passwort-Reset-Link.
- **Filter in der Benutzerliste:** Suche über Name/E-Mail und Filter nach Rolle.
- **Rollenbasierte Navigation:** pro Modul und pro Unterpunkt festlegen, welche
  Rollen es in der Navigation sehen. Zusätzlicher Schalter „Nur für Admins";
  Admins sehen immer alles; keine Auswahl bedeutet „für alle sichtbar".
- **Boxicons-Icon-Bibliothek** (selbst gehostet über npm/Vite), durchgängig in
  Sidebar, Header, Dashboard, Admin-Panels und Formularen.

### Geändert
- `users`-Tabelle erweitert: `externe_id`, `source` und optionales `password`
  (für Import und Einladungs-Flow).
- Komponente `module-icon` auf Boxicons umgestellt; Größe/Farbe über Utility-Klassen.
- Import-Modul `do1emu/module-userimport` auf **v1.0.1** aktualisiert (über Packagist).

## [0.1.0] - 2026-07-01

### Hinzugefügt
- **Initiales Grundgerüst** der modularen Intranet-Plattform (Laravel + Breeze):
  Modul-Vertrag mit Auto-Discovery, linke Navigation, Admin-Panel für Modul-Reihenfolge
  und An-/Abschalten, Admin-Kennzeichnung (`is_admin`, erster Benutzer wird Admin).

### Geändert
- Core-Paketname auf `do1emu/intranet-core` umgestellt.
- News-Modul wird über **Packagist** bezogen (`do1emu/module-news` `^1.0`).
- Entwickler-/KI-Wissen nach `CLAUDE.md` ausgelagert, öffentliche `README.md` neutralisiert;
  Modul-Vorlage und Lock auf PHP `^8.3` angepasst.

[Unveröffentlicht]: https://github.com/kleinebekele/intranet-core/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/kleinebekele/intranet-core/compare/v0.2.0...v1.0.0
[0.2.0]: https://github.com/kleinebekele/intranet-core/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/kleinebekele/intranet-core/releases/tag/v0.1.0
