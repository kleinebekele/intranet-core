#!/usr/bin/env bash
#
# Sicherung einer Intranet-Instanz mit restic (verschluesselt + dedupliziert).
#
# Aufruf auf dem Server (im Projektverzeichnis):
#   ./backup.sh             Datenbank + Dateien sichern, alte Staende ausduennen
#   ./backup.sh --pruefen   danach zusaetzlich eine Stichprobe der Daten im Repository lesen
#   ./backup.sh --stand     vorhandene Sicherungen auflisten (aendert nichts)
#
# Gesichert wird:
#   - die Datenbank (mysqldump, Zugangsdaten aus der .env) und die aus
#     BACKUP_DATENBANKEN, je eine eigene Snapshot-Reihe   -> Tag "db", Pfad /<name>.sql
#   - .env, deploy.env, backup.env, composer.json/.lock, storage/app  -> Tag "dateien"
#
# Ziel, restic-Pfad und Passwortdatei stehen in der NICHT versionierten backup.env
# (Vorlage: backup.env.example). Ausgaben landen in storage/logs/backup.log; auf
# stderr erscheint nur etwas im Fehlerfall, dazu Exit != 0 -> Cron meldet sich.
#
set -euo pipefail
cd "$(dirname "$0")"

MODUS="${1:-}"
LOG="storage/logs/backup.log"

if [ ! -f backup.env ]; then
    echo "backup.env fehlt (Vorlage: backup.env.example)" >&2
    exit 2
fi
# shellcheck disable=SC1091
. ./backup.env

: "${RESTIC:?RESTIC fehlt in backup.env}"
: "${RESTIC_REPOSITORY:?RESTIC_REPOSITORY fehlt in backup.env}"
: "${RESTIC_PASSWORD_FILE:?RESTIC_PASSWORD_FILE fehlt in backup.env}"
export RESTIC_REPOSITORY RESTIC_PASSWORD_FILE

MYSQLDUMP="${MYSQLDUMP:-mysqldump}"
BACKUP_HOST="${BACKUP_HOST:-$(hostname | cut -d. -f1)}"
BACKUP_BEHALTEN="${BACKUP_BEHALTEN:---keep-daily 14 --keep-weekly 8 --keep-monthly 24 --keep-yearly 10}"

restic_() { "$RESTIC" "$@"; }

if [ "$MODUS" = "--stand" ]; then
    restic_ snapshots --host "$BACKUP_HOST"
    exit 0
fi

# --- Nur ein Lauf gleichzeitig (Cron kann Minuten nachholen) ---------------
exec 9>"storage/logs/backup.lock"
if ! flock -n 9; then
    echo "$(date '+%F %T') anderer Lauf aktiv, breche ab" >> "$LOG"
    exit 0
fi

# --- Ausgabe ins Log, im Fehlerfall Hinweis auf stderr --------------------
exec 3>&2
exec >>"$LOG" 2>&1
MYCNF=""
ende() {
    local rc=$?
    [ -n "$MYCNF" ] && rm -f "$MYCNF"
    if [ "$rc" -ne 0 ]; then
        echo "$(date '+%F %T') FEHLER (Exit $rc)"
        {
            echo "Intranet-Sicherung auf $(hostname) FEHLGESCHLAGEN (Exit $rc). Letzte Zeilen aus $PWD/$LOG:"
            tail -n 25 "$LOG"
        } >&3
    fi
}
trap ende EXIT

schritt() { echo "$(date '+%F %T') $*"; }

# Wert aus der .env lesen (letzte Zuweisung gewinnt, umschliessende Anfuehrungszeichen weg)
env_wert() {
    sed -n "s/^$1=//p" .env | tail -n 1 | sed -e 's/[[:space:]]*$//' -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'$/\1/"
}

schritt "=== Sicherung startet (Host $BACKUP_HOST, Repository $RESTIC_REPOSITORY)"
restic_ unlock --quiet

# --- Datenbank ------------------------------------------------------------
DB_CONNECTION="$(env_wert DB_CONNECTION)"
case "$DB_CONNECTION" in
    mysql|mariadb)
        MYCNF="$(mktemp)"
        chmod 600 "$MYCNF"
        {
            echo "[client]"
            echo "host=$(env_wert DB_HOST)"
            echo "port=$(env_wert DB_PORT)"
            echo "user=$(env_wert DB_USERNAME)"
            echo "password=\"$(env_wert DB_PASSWORD)\""
        } > "$MYCNF"
        # Haupt-DB aus der .env, dazu weitere aus BACKUP_DATENBANKEN (gleicher DB-Benutzer).
        # Je Datenbank ein eigener Snapshot mit Pfad /<name>.sql.
        # shellcheck disable=SC2206
        DB_NAMEN=("$(env_wert DB_DATABASE)" ${BACKUP_DATENBANKEN:-})
        for DB_NAME in "${DB_NAMEN[@]}"; do
            schritt "Datenbank $DB_NAME"
            restic_ backup --quiet --host "$BACKUP_HOST" --tag db \
                --stdin-from-command --stdin-filename "$DB_NAME.sql" -- \
                "$MYSQLDUMP" --defaults-extra-file="$MYCNF" \
                    --single-transaction --quick --routines --triggers --hex-blob \
                    --no-tablespaces --default-character-set=utf8mb4 "$DB_NAME"
        done
        ;;
    sqlite)
        schritt "Datenbank SQLite (liegt unter database/, wird mit den Dateien gesichert)"
        ;;
    *)
        echo "DB_CONNECTION '$DB_CONNECTION' wird nicht unterstuetzt"
        exit 3
        ;;
esac

# --- Dateien --------------------------------------------------------------
PFADE=(.env storage/app)
for f in deploy.env backup.env composer.json composer.lock; do
    [ -f "$f" ] && PFADE+=("$f")
done
[ "$DB_CONNECTION" = "sqlite" ] && PFADE+=(database)

schritt "Dateien: ${PFADE[*]}"
restic_ backup --quiet --host "$BACKUP_HOST" --tag dateien "${PFADE[@]}"

# --- Alte Staende ausduennen ----------------------------------------------
schritt "Aufraeumen ($BACKUP_BEHALTEN)"
# shellcheck disable=SC2086
restic_ forget --quiet --host "$BACKUP_HOST" --group-by host,tags,paths $BACKUP_BEHALTEN --prune

if [ "$MODUS" = "--pruefen" ]; then
    schritt "Stichprobe: 10 % der Daten lesen"
    restic_ check --quiet --read-data-subset=10%
fi

schritt "=== fertig"
