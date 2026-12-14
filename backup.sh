#!/usr/bin/env bash
#
# SPV-Track Automated Backup Script (PostgreSQL + storage-data + Retention)
# Mengimplementasikan strategi Backup 3-2-1 sesuai SRS-Website-SPV-Track.md Bab 6.7.
#
# Penggunaan manual:
#   chmod +x backup.sh
#   ./backup.sh
#
# Contoh jadwal Cron harian (02:00 WIB):
#   0 2 * * * cd /path/to/spv-track/web && ./backup.sh >> ./backups/backup.log 2>&1
#
# Variabel opsional (bisa dioverride via env):
#   ENV_FILE=.env.production
#   COMPOSE_FILE=docker-compose.yml
#   BACKUP_DIR=./backups
#   RETENTION_DAILY_DAYS=14
#   RETENTION_WEEKLY_DAYS=28
#   RETENTION_MONTHLY_DAYS=365
#   OFFSITE_DIR=""           # Opsional: path mount NAS / server lain (rsync)
#   STORAGE_VOLUME_NAME=""   # Opsional: override nama Docker volume storage-data

set -Eeuo pipefail
IFS=$'\n\t'

ENV_FILE="${ENV_FILE:-.env.production}"
COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.yml}"
BACKUP_DIR="${BACKUP_DIR:-./backups}"
RETENTION_DAILY_DAYS="${RETENTION_DAILY_DAYS:-14}"
RETENTION_WEEKLY_DAYS="${RETENTION_WEEKLY_DAYS:-28}"
RETENTION_MONTHLY_DAYS="${RETENTION_MONTHLY_DAYS:-365}"
OFFSITE_DIR="${OFFSITE_DIR:-}"
STORAGE_VOLUME_NAME="${STORAGE_VOLUME_NAME:-}"

TIMESTAMP="$(date '+%Y%m%d-%H%M%S')"
DAY_OF_WEEK="$(date '+%u')"   # 7 = Minggu (backup mingguan)
DAY_OF_MONTH="$(date '+%d')"  # 01 = Tanggal 1 (backup bulanan)

log() {
  printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"
}

die() {
  printf 'ERROR: %s\n' "$*" >&2
  exit 1
}

dc() {
  docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" "$@"
}

# =========================================================================
# FUNGSI : detect_storage_volume
# TUJUAN : Menemukan nama Docker volume aktual untuk service app (storage-data).
# ALUR   : Memakai STORAGE_VOLUME_NAME bila diset, atau membaca mount dari
#          container app via docker inspect.
# =========================================================================
detect_storage_volume() {
  if [[ -n "$STORAGE_VOLUME_NAME" ]]; then
    echo "$STORAGE_VOLUME_NAME"
    return 0
  fi

  local app_id vol
  app_id="$(dc ps -q app || true)"
  if [[ -n "$app_id" ]]; then
    vol="$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/var/www/html/storage"}}{{.Name}}{{end}}{{end}}' "$app_id")"
    if [[ -n "$vol" ]]; then
      echo "$vol"
      return 0
    fi
  fi

  return 1
}

# =========================================================================
# FUNGSI : copy_tier_if_due
# TUJUAN : Menyalin arsip harian ke folder mingguan (Minggu) atau bulanan
#          (tgl 1) guna memenuhi retensi bertingkat (14h / 4m / 12b).
# ALUR   : Mengecek tanggal hari ini lalu menyalin file .gz + checksum .sha256.
# =========================================================================
copy_tier_if_due() {
  local src_file="$1"
  local tier_dir="$2"

  mkdir -p "$tier_dir"
  cp "$src_file" "$tier_dir/"
  if [[ -f "${src_file}.sha256" ]]; then
    cp "${src_file}.sha256" "$tier_dir/"
  fi
}

# =========================================================================
# FUNGSI : prune_old_backups
# TUJUAN : Menghapus arsip lama di luar masa retensi agar disk tidak penuh.
# ALUR   : Menjalankan find -mtime +N pada file *.gz dan *.sha256.
# =========================================================================
prune_old_backups() {
  local target_dir="$1"
  local max_days="$2"

  if [[ -d "$target_dir" ]]; then
    find "$target_dir" -type f \( -name '*.gz' -o -name '*.sha256' \) -mtime +"$max_days" -delete
  fi
}

command -v docker >/dev/null 2>&1 || die "Docker tidak ditemukan."
docker compose version >/dev/null 2>&1 || die "Docker Compose v2 diperlukan."
[[ -f "$ENV_FILE" ]] || die "File environment tidak ditemukan: $ENV_FILE"
[[ -f "$COMPOSE_FILE" ]] || die "File Compose tidak ditemukan: $COMPOSE_FILE"

umask 077
DAILY_DIR="${BACKUP_DIR%/}/daily"
WEEKLY_DIR="${BACKUP_DIR%/}/weekly"
MONTHLY_DIR="${BACKUP_DIR%/}/monthly"
mkdir -p "$DAILY_DIR" "$WEEKLY_DIR" "$MONTHLY_DIR"
chmod 700 "$BACKUP_DIR" "$DAILY_DIR" "$WEEKLY_DIR" "$MONTHLY_DIR" 2>/dev/null || true

# 1. Backup Database PostgreSQL (terkompresi gzip + checksum SHA-256)
DB_FILE="${DAILY_DIR}/postgres-${TIMESTAMP}.sql.gz"
log "Membuat backup PostgreSQL: ${DB_FILE}"
dc exec -T postgres sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' | gzip -9 > "$DB_FILE"
[[ -s "$DB_FILE" ]] || die "Backup PostgreSQL kosong: ${DB_FILE}"
sha256sum "$DB_FILE" > "${DB_FILE}.sha256"
chmod 600 "$DB_FILE" "${DB_FILE}.sha256" 2>/dev/null || true
log "Backup PostgreSQL selesai ($(du -h "$DB_FILE" | cut -f1))."

# 2. Backup Volume Media & Dokumen (storage-data: foto SOP, TTD, PDF, scan manual)
STORAGE_VOL="$(detect_storage_volume || true)"
if [[ -n "$STORAGE_VOL" ]]; then
  STORAGE_FILE="${DAILY_DIR}/storage-${TIMESTAMP}.tar.gz"
  log "Membuat backup volume storage (${STORAGE_VOL}): ${STORAGE_FILE}"
  docker run --rm \
    -v "${STORAGE_VOL}:/source:ro" \
    -v "$(cd "$DAILY_DIR" && pwd):/backup" \
    alpine:3.20 \
    tar -czf "/backup/$(basename "$STORAGE_FILE")" -C /source .
  [[ -s "$STORAGE_FILE" ]] || die "Backup storage kosong: ${STORAGE_FILE}"
  sha256sum "$STORAGE_FILE" > "${STORAGE_FILE}.sha256"
  chmod 600 "$STORAGE_FILE" "${STORAGE_FILE}.sha256" 2>/dev/null || true
  log "Backup storage selesai ($(du -h "$STORAGE_FILE" | cut -f1))."
else
  log "PERINGATAN: Volume storage-data tidak terdeteksi (pastikan container app berjalan atau set STORAGE_VOLUME_NAME)."
  STORAGE_FILE=""
fi

# 3. Salin ke tier mingguan (Minggu) & bulanan (tanggal 1)
if [[ "$DAY_OF_WEEK" == "7" ]]; then
  log "Menyalin ke arsip mingguan (retensi ${RETENTION_WEEKLY_DAYS} hari)..."
  copy_tier_if_due "$DB_FILE" "$WEEKLY_DIR"
  [[ -n "$STORAGE_FILE" ]] && copy_tier_if_due "$STORAGE_FILE" "$WEEKLY_DIR"
fi

if [[ "$DAY_OF_MONTH" == "01" ]]; then
  log "Menyalin ke arsip bulanan (retensi ${RETENTION_MONTHLY_DAYS} hari)..."
  copy_tier_if_due "$DB_FILE" "$MONTHLY_DIR"
  [[ -n "$STORAGE_FILE" ]] && copy_tier_if_due "$STORAGE_FILE" "$MONTHLY_DIR"
fi

# 4. Bersihkan arsip kedaluwarsa sesuai retensi
log "Membersihkan arsip di luar masa retensi..."
prune_old_backups "$DAILY_DIR" "$RETENTION_DAILY_DAYS"
prune_old_backups "$WEEKLY_DIR" "$RETENTION_WEEKLY_DAYS"
prune_old_backups "$MONTHLY_DIR" "$RETENTION_MONTHLY_DAYS"

# 5. Sinkronisasi opsional ke lokasi off-site / NAS (Prinsip 3-2-1)
if [[ -n "$OFFSITE_DIR" ]]; then
  if command -v rsync >/dev/null 2>&1; then
    log "Menyinkronkan backup ke off-site: ${OFFSITE_DIR}"
    mkdir -p "$OFFSITE_DIR"
    rsync -a --delete "${BACKUP_DIR%/}/" "${OFFSITE_DIR%/}/"
    log "Sinkronisasi off-site selesai."
  else
    log "PERINGATAN: rsync tidak terpasang; sinkronisasi off-site dilewati."
  fi
fi

log "Seluruh proses backup SPV-Track selesai."
