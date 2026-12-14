#!/usr/bin/env bash
#
# SPV-Track Safe Restore Script (PostgreSQL + storage-data)
# Gunakan untuk Disaster Recovery atau Restore Drill berkala (1x/kuartal).
#
# Penggunaan:
#   chmod +x restore.sh
#   ./restore.sh --db ./backups/daily/postgres-YYYYMMDD-HHMMSS.sql.gz \
#                --storage ./backups/daily/storage-YYYYMMDD-HHMMSS.tar.gz
#
# CATATAN:
# - Script ini meminta konfirmasi interaktif sebelum menimpa database/storage.
# - Gunakan env CONFIRM_RESTORE=YES untuk otomatisasi di server uji (non-produksi).

set -Eeuo pipefail
IFS=$'\n\t'

ENV_FILE="${ENV_FILE:-.env.production}"
COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.yml}"
DB_BACKUP=""
STORAGE_BACKUP=""
STORAGE_VOLUME_NAME="${STORAGE_VOLUME_NAME:-}"
CONFIRM_RESTORE="${CONFIRM_RESTORE:-}"

log() {
  printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"
}

die() {
  printf 'ERROR: %s\n' "$*" >&2
  exit 1
}

usage() {
  cat <<EOF
Penggunaan:
  $0 [--db <file.sql.gz>] [--storage <file.tar.gz>]

Opsi:
  --db <path>       Berkas backup PostgreSQL (.sql.gz) yang akan di-restore.
  --storage <path>  Berkas backup volume storage-data (.tar.gz) yang akan di-restore.
EOF
  exit 1
}

dc() {
  docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" "$@"
}

# =========================================================================
# FUNGSI : verify_checksum
# TUJUAN : Memastikan file backup tidak rusak/corrupt sebelum restore dijalankan.
# ALUR   : Jika file <backup>.sha256 tersedia, verifikasi dengan sha256sum -c.
# =========================================================================
verify_checksum() {
  local file="$1"
  if [[ -f "${file}.sha256" ]]; then
    log "Memverifikasi checksum SHA-256: ${file}"
    sha256sum -c "${file}.sha256" || die "Checksum tidak cocok! Restore dibatalkan demi keamanan."
  else
    log "PERINGATAN: File checksum ${file}.sha256 tidak ditemukan; melanjutkan tanpa verifikasi hash."
  fi
}

while [[ $# -gt 0 ]]; do
  case "$1" in
    --db)
      DB_BACKUP="${2:-}"
      shift 2
      ;;
    --storage)
      STORAGE_BACKUP="${2:-}"
      shift 2
      ;;
    -h|--help)
      usage
      ;;
    *)
      die "Opsi tidak dikenal: $1"
      ;;
  esac
done

[[ -n "$DB_BACKUP" || -n "$STORAGE_BACKUP" ]] || usage
command -v docker >/dev/null 2>&1 || die "Docker tidak ditemukan."
docker compose version >/dev/null 2>&1 || die "Docker Compose v2 diperlukan."
[[ -f "$ENV_FILE" ]] || die "File environment tidak ditemukan: $ENV_FILE"
[[ -f "$COMPOSE_FILE" ]] || die "File Compose tidak ditemukan: $COMPOSE_FILE"

[[ -n "$DB_BACKUP" && ! -f "$DB_BACKUP" ]] && die "File backup DB tidak ditemukan: $DB_BACKUP"
[[ -n "$STORAGE_BACKUP" && ! -f "$STORAGE_BACKUP" ]] && die "File backup storage tidak ditemukan: $STORAGE_BACKUP"

if [[ "$CONFIRM_RESTORE" != "YES" ]]; then
  printf '\nPERINGATAN: Operasi ini akan MENIMPA data pada target Docker Compose (%s).\n' "$COMPOSE_FILE"
  printf 'Ketik "RESTORE" untuk melanjutkan: '
  read -r answer
  [[ "$answer" == "RESTORE" ]] || die "Restore dibatalkan oleh pengguna."
fi

# 1. Restore PostgreSQL
if [[ -n "$DB_BACKUP" ]]; then
  verify_checksum "$DB_BACKUP"
  log "Memastikan service PostgreSQL berjalan..."
  dc up -d postgres
  log "Memulihkan database PostgreSQL dari ${DB_BACKUP}..."
  gunzip -c "$DB_BACKUP" | dc exec -T postgres sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"'
  log "Restore PostgreSQL selesai."
fi

# 2. Restore Volume storage-data
if [[ -n "$STORAGE_BACKUP" ]]; then
  verify_checksum "$STORAGE_BACKUP"
  if [[ -z "$STORAGE_VOLUME_NAME" ]]; then
    app_id="$(dc ps -q app || true)"
    if [[ -n "$app_id" ]]; then
      STORAGE_VOLUME_NAME="$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/var/www/html/storage"}}{{.Name}}{{end}}{{end}}' "$app_id")"
    fi
  fi
  [[ -n "$STORAGE_VOLUME_NAME" ]] || die "Nama volume storage-data tidak terdeteksi. Set STORAGE_VOLUME_NAME secara manual."

  log "Memulihkan volume storage (${STORAGE_VOLUME_NAME}) dari ${STORAGE_BACKUP}..."
  docker run --rm \
    -v "${STORAGE_VOLUME_NAME}:/target" \
    -v "$(cd "$(dirname "$STORAGE_BACKUP")" && pwd):/backup:ro" \
    alpine:3.20 \
    sh -c "tar -xzf /backup/$(basename "$STORAGE_BACKUP") -C /target"
  log "Restore volume storage selesai."
fi

log "Menjalankan optimize ulang Laravel..."
dc exec -T app php artisan optimize || log "PERINGATAN: Gagal menjalankan optimize (pastikan container app aktif)."

log "Restore selesai. Lakukan smoke test aplikasi, cek jumlah data, dan verifikasi unduh PDF/ZIP."
