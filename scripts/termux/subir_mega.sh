#!/data/data/com.termux/files/usr/bin/bash
export HOME=/data/data/com.termux/files/home
export PATH=/data/data/com.termux/files/usr/bin:$PATH

MODO="${1:-completa}"
RCLONE_CONF="$HOME/.config/rclone/rclone.conf"
STATUS_FILE="$HOME/dizany/storage/app/backups/cloud_sync_status.json"

write_status() {
  local status="$1"
  local stage="$2"
  local progress="$3"
  stage="${stage//\\/\\\\}"
  stage="${stage//\"/\\\"}"
  printf '{"status":"%s","stage":"%s","progress":%s,"updated_at":"%s"}\n' \
    "$status" "$stage" "$progress" "$(date '+%Y-%m-%d %H:%M:%S')" > "$STATUS_FILE"
}

mkdir -p "$HOME/dizany/storage/app/backups"
write_status "running" "Subiendo copia rápida (.sql) a MEGA..." 35
if ! rclone --config "$RCLONE_CONF" copy "$HOME/dizany/storage/app/backups" "mega:RESPALDO DIZANY/panel_backups" \
  --exclude "cloud_sync_status.json" \
  --exclude "restore_status.json" \
  --exclude "restore_complete.log" \
  --exclude "uploads/**" \
  --exclude "tmp_restore_*/**"; then
  write_status "error" "Error al subir copia rápida a MEGA" 0
  exit 1
fi

if [ "$MODO" = "rapida" ]; then
  write_status "done" "Copia rápida (.sql) subida a MEGA" 100
  exit 0
fi

FECHA=$(date +%F_%H-%M)
TMP_DIR="$HOME/tmp_mega_backup"
ZIP_FILE="$HOME/dizany_completo_${FECHA}.zip"
mkdir -p "$TMP_DIR"

write_status "running" "Exportando base de datos..." 50
if ! mariadb-dump -u root --single-transaction --routines --triggers dizany > "$TMP_DIR/dizany.sql"; then
  write_status "error" "Error al exportar la base de datos" 0
  rm -rf "$TMP_DIR" "$ZIP_FILE"
  exit 1
fi

write_status "running" "Empaquetando imágenes, comprobantes y SUNAT..." 65
cd "$HOME/dizany" || exit 1
zip -0 -rq "$ZIP_FILE" public/uploads public/comprobantes storage/app/sunat -x "*.gitignore" 2>/dev/null || true
cd "$TMP_DIR" || exit 1
zip -1 -q "$ZIP_FILE" dizany.sql

write_status "running" "Iniciando subida de respaldo completo a MEGA..." 75

rclone --config "$RCLONE_CONF" copy "$ZIP_FILE" "mega:RESPALDO DIZANY/completos" \
  --stats 3s --stats-one-line --stats-log-level NOTICE \
  --timeout 2m --contimeout 30s --retries 3 2>&1 | while IFS= read -r line; do
  echo "$line"
  if [[ "$line" =~ ([0-9]+)% ]]; then
    pct="${BASH_REMATCH[1]}"
    if [ "$pct" -gt 100 ]; then pct=100; fi
    bar_pct=$(( 75 + (pct * 24 / 100) ))
    clean_info="$(printf '%s' "$line" | sed -E 's/^[0-9\/: ]+NOTICE:[[:space:]]*//')"
    write_status "running" "Subiendo a MEGA: $clean_info" "$bar_pct"
  fi
done

RCLONE_EXIT=${PIPESTATUS[0]}
if [ "$RCLONE_EXIT" -eq 0 ]; then
  write_status "done" "Respaldo completo subido a MEGA" 100
else
  write_status "error" "Error al subir respaldo completo a MEGA" 0
fi

rm -rf "$TMP_DIR" "$ZIP_FILE"
exit "$RCLONE_EXIT"
