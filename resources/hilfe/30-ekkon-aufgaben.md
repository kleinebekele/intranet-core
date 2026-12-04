---
titel: Ekkon – Aufgaben im Überblick
route: module.ekkon.index
kategorie: Automatisierung
position: 30
rollen: admin
---

Ekkon ist der Teil des Intranets, der wiederkehrende Arbeit im Hintergrund erledigt: Daten
abgleichen, Meldungen verschicken, Eingänge verarbeiten. Jede dieser Arbeiten ist eine
**Aufgabe** (im Programm auch „Task" genannt). Diese Seite zeigt alle Aufgaben mit ihrem
Zustand. Sie ist nur für Administratoren erreichbar – unabhängig davon, was in der
Modulverwaltung eingestellt ist.

## Woher die Aufgaben kommen

Aufgaben werden nicht hier angelegt, sondern von den Modulen mitgebracht. Ein Modul, das etwas
regelmäßig tun muss, liefert seine Aufgaben gleich mit – samt Zeitplan und Beschreibung. Die
Gruppe **System** gehört dem Intranet selbst; darin stehen unter anderem der Versand der
Benachrichtigungen und das Lebenszeichen des Wächters.

Jede Aufgabe hat einen Namen der Form **Gruppe/Name**. Unter diesem Namen stehen ihre
Lauf-Historie, ihre Einstellungen und ihr Pause-Schalter.

## Aufbau der Seite

Ganz oben steht eine Leiste mit Zählern: **Alle**, **Fehler** (letzter Lauf gescheitert),
**Warnungen** (mindestens ein Fehler in den letzten 10 Läufen), **Pausiert**, **OK** und **Nie
gelaufen**. Ein Klick auf einen Zähler zeigt nur diese Aufgaben (noch ein Klick hebt den Filter
auf); die Wahl bleibt beim nächsten Besuch erhalten. Daneben schaltet **gruppiert** zwischen den Karten je Modul und einer
einzigen Liste aller Aufgaben (mit Modul-Spalte) um. In der Liste erscheint das Feld *Task suchen*:
ab drei Buchstaben blendet es alles aus, was nicht passt – ohne Enter. Rechts zeigt ein grüner Punkt mit **Cron 60/60**, dass der Scheduler in der letzten Stunde
jede Minute gestartet wurde; ein Klick darauf zeigt die Startzeiten. Hakt der Cron-Takt, steht
stattdessen ein gelber oder roter Kasten über der Leiste.

Darunter je Modul eine Karte (auf breiten Bildschirmen zwei Spalten), darin jede Aufgabe als
**eine Zeile**, nach Kategorie gegliedert. Ein Klick auf den Modulkopf klappt die Karte auf und
zu; auch das merkt sich die Seite. Im Kopf stehen die Anzahl der Aufgaben und – falls vorhanden –
wie viele gerade Fehler haben oder pausiert sind. Reihenfolge: zuerst **System**, dann die
eingeschalteten Module, danach ausgeschaltete Module (eingeklappt, mit dem Hinweis *Modul
deaktiviert – Tasks laufen nicht*), ganz am Ende **Ohne Modul** (Abzeichen *kein Modul
angegeben*) für Aufgaben, die sich keinem Modul zuordnen lassen – sie laufen immer.

Jede Zeile zeigt:

- **Punkt** vorn – grün: letzter Lauf in Ordnung, rot: Fehler, bernstein: pausiert, grau: noch nie
  gelaufen.
- **letzter / nächster** – heute nur die Uhrzeit, sonst „gestern", „morgen" oder das Datum. Mit der
  Maus über „letzter" steht die genaue Zeit. Bei pausierten Aufgaben steht bei „nächster" ein „–".
- **Läufe** – wie viele Läufe in der Historie stehen, dahinter der Speicherplatz, den diese
  Einträge belegen. So fällt auf, welche Aufgabe die Historie vollschreibt.
- **⌀-Dauer** – mittlere Laufzeit in Sekunden (mit der Maus: kürzeste und längste). Die Farbe
  reicht von Türkis (sehr schnell) über Grün, Gelb und Orange bis Rot und Schwarz (sehr langsam).

Rechts folgen Symbole: **Warndreieck** mit Zahl (so viele der letzten 10 Läufe sind gescheitert),
**Zahnrad** (Einstellungen) und **Liste** (Logs) – beide öffnen ein Fenster über der Übersicht,
siehe Anleitung „Einstellungen und Logs einer Aufgabe". Ein Klick auf den Namen öffnet die Logs.

Innerhalb jeder Karte sind die Aufgaben nach dem **nächsten Lauf** sortiert: was als Nächstes
dran ist, steht oben, pausierte stehen am Ende. Ändert sich die Reihenfolge, gleiten die Zeilen
sichtbar an ihren neuen Platz.

## Farben

- **Rote Zeile** – der letzte Lauf ist gescheitert. Die Fehlermeldung steht in den Logs.
- **Blasse Zeile mit bernsteinfarbenem Punkt** – die Aufgabe läuft nicht nach Zeitplan.
  Pausierte Aufgaben stehen am Ende ihrer Kategorie, damit auf einen Blick klar ist, was
  arbeitet und was ruht. Pausiert schlägt Fehler: Eine ruhende Aufgabe wird nicht rot gezeigt,
  hinter dem Namen steht dann aber klein „Fehler".

## Jetzt ausführen

Das Läufer-Symbol rechts in der Zeile (**jetzt ausführen**) startet die Aufgabe sofort von Hand.
Ein Fenster zeigt, wie lange der Lauf schon arbeitet, und danach sein **Ergebnis** (Meldungen,
Ergebnis als JSON, Debug); „Logs" führt zur ganzen Historie. Das Fenster darf jederzeit
geschlossen werden – der Lauf geht im Hintergrund weiter. Ein zweiter Start während eines
laufenden wird übersprungen.

## Live-Ansicht

Die Seite aktualisiert sich von selbst: Alle paar Sekunden fragt sie nach, ob ein Lauf begonnen
oder geendet hat, und lädt dann Zähler und Tabelle neu – Filter, Suche und auf- oder zugeklappte
Module bleiben dabei erhalten. Eine Aufgabe, die gerade läuft, ist grün hinterlegt, ihr
Läufer-Symbol rennt, und statt der letzten Laufzeit steht dort „läuft 12 s". Im Hintergrund-Tab
ruht die Abfrage.

„Jetzt ausführen" funktioniert auch bei pausierten Aufgaben. Es ist also der richtige Weg, eine
Aufgabe nach einer Änderung einmal gezielt zu prüfen, ohne den Zeitplan wieder einzuschalten.

## Pausieren und fortsetzen

Das Symbol daneben schaltet die **geplanten Läufe** aus (⏸) und wieder ein (▶). Pausiert ist nur der Zeitplan: Von Hand lässt sich die Aufgabe weiterhin starten.
Einstellungen und Historie bleiben beim Pausieren erhalten.

Aufgaben können auch **von selbst** pausiert werden: Läuft eine Aufgabe ungewöhnlich lange,
hält das System sie an und schickt eine Benachrichtigung. Mehr dazu in der Anleitung
„Einstellungen und Logs einer Aufgabe". Wieder einschalten sollten Sie sie erst, wenn die Ursache klar ist.

## Aufgaben eines ausgeschalteten Moduls

Ist ein Modul unter **Verwaltung → Module** ausgeschaltet, läuft keine seiner Aufgaben – weder
nach Zeitplan noch über „jetzt ausführen". Ein Versuch von Hand wird in der Historie als
übersprungen vermerkt, mit Begründung. Pausen, Einstellungen und Historie bleiben erhalten und
gelten wieder, sobald das Modul eingeschaltet wird.

## Gelber Hinweis: Tasks sind deaktiviert

Steht oben *Ekkon-Tasks sind auf dieser Umgebung deaktiviert*, fehlt auf dem Server die
Freigabe `EKKON_TASKS_ENABLED=true` in der `.env`. Dann läuft **gar nichts** – kein Zeitplan,
kein „jetzt ausführen". Das ist Absicht für Test- und Entwicklungsumgebungen, damit dort nie
versehentlich ein echtes Fremdsystem angefasst wird. Auf dem echten Server muss die Freigabe
gesetzt sein.

Zweite Voraussetzung auf dem Server ist der regelmäßige Hintergrundlauf, der jede Minute
nachsieht, welche Aufgabe dran ist. Fehlt er, stehen die Zeiten unter „letzter:" still, obwohl
nichts pausiert ist.

## Roter Hinweis: doppelt vergebene Namen

Zwei Aufgaben aus verschiedenen Modulen dürfen nicht denselben Namen tragen, sonst würden sie
sich Historie und Pause-Schalter teilen. Passiert es doch, gilt die zuerst gefundene; die
andere läuft **nicht** und wird oben rot aufgeführt. Das lässt sich nur im Modul selbst beheben
– geben Sie den Hinweis an den Entwickler des Moduls weiter.
