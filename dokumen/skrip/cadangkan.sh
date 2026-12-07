#!/usr/bin/env bash
# NFR-15: Skrip pencadangan otomatis harian LELANGIKAN.ID
# Pemakaian: bash dokumen/skrip/cadangkan.sh [direktori_tujuan]
# Menghasilkan arsip .tar.gz berisi:
#   - basisdata.sql (mysqldump konsisten --single-transaction atau salinan SQLite)
#   - unggahan/     (foto lot pada storage/app/public/foto-lot bila ada)
#   - MANIFEST.txt  (daftar SHA-256 berkas dan jumlah baris per tabel)
# Menyimpan cadangan 14 hari terakhir dan memangkas arsip yang lebih tua.

set -euo pipefail

AKAR_REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
BACKEND_DIR="${AKAR_REPO}/sipeli-backend"
ENV_BERKAS="${BACKEND_DIR}/.env"
TUJUAN="${1:-${BACKEND_DIR}/storage/cadangan}"
RETENSI_HARI="${SIPELI_RETENSI_HARI:-14}"

mkdir -p "${TUJUAN}"

baca_env() {
    local kunci="$1"
    local bawaan="${2:-}"
    if [[ -f "${ENV_BERKAS}" ]]; then
        local nilai
        nilai="$(grep -E "^${kunci}=" "${ENV_BERKAS}" | tail -n 1 | cut -d'=' -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//" || true)"
        if [[ -n "${nilai}" ]]; then
            printf '%s' "${nilai}"
            return
        fi
    fi
    printf '%s' "${bawaan}"
}

DB_CONN="${DB_CONNECTION:-$(baca_env DB_CONNECTION mysql)}"
DB_HOST="${DB_HOST:-$(baca_env DB_HOST 127.0.0.1)}"
DB_PORT="${DB_PORT:-$(baca_env DB_PORT 3306)}"
DB_NAME="${DB_DATABASE:-$(baca_env DB_DATABASE sipeli)}"
DB_USER="${DB_USERNAME:-$(baca_env DB_USERNAME root)}"
DB_PASS="${DB_PASSWORD:-$(baca_env DB_PASSWORD '')}"

STEMPEL="$(date '+%Y%m%d-%H%M%S')"
KERJA="$(mktemp -d)"
trap 'rm -rf "${KERJA}"' EXIT

mkdir -p "${KERJA}/unggahan"

{
    echo "LELANGIKAN.ID MANIFEST CADANGAN"
    echo "waktu=${STEMPEL}"
    echo "koneksi=${DB_CONN}"
} > "${KERJA}/MANIFEST.txt"

if [[ "${DB_CONN}" == "sqlite" ]]; then
    JALUR_SQLITE="${DB_NAME}"
    [[ "${JALUR_SQLITE}" != /* ]] && JALUR_SQLITE="${BACKEND_DIR}/${JALUR_SQLITE}"
    if [[ -f "${JALUR_SQLITE}" ]]; then
        sqlite3 "${JALUR_SQLITE}" ".backup '${KERJA}/basisdata.sqlite'"
        sqlite3 "${KERJA}/basisdata.sqlite" ".dump" > "${KERJA}/basisdata.sql"
        while IFS= read -r tbl; do
            [[ -z "${tbl}" ]] && continue
            jml="$(sqlite3 "${KERJA}/basisdata.sqlite" "SELECT COUNT(*) FROM \"${tbl}\";")"
            echo "tabel:${tbl}=${jml}" >> "${KERJA}/MANIFEST.txt"
        done < <(sqlite3 "${KERJA}/basisdata.sqlite" "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name;")
    else
        echo "-- Berkas SQLite tidak ditemukan: ${JALUR_SQLITE}" > "${KERJA}/basisdata.sql"
    fi
else
    MYSQL_PWD_OPT=()
    if [[ -n "${DB_PASS}" ]]; then
        export MYSQL_PWD="${DB_PASS}"
    fi
    mysqldump --single-transaction --routines --triggers --quick \
        -h "${DB_HOST}" -P "${DB_PORT}" -u "${DB_USER}" "${DB_NAME}" > "${KERJA}/basisdata.sql"

    while IFS= read -r tbl; do
        [[ -z "${tbl}" ]] && continue
        jml="$(mysql -N -B -h "${DB_HOST}" -P "${DB_PORT}" -u "${DB_USER}" "${DB_NAME}" \
            -e "SELECT COUNT(*) FROM \`${tbl}\`;")"
        echo "tabel:${tbl}=${jml}" >> "${KERJA}/MANIFEST.txt"
    done < <(mysql -N -B -h "${DB_HOST}" -P "${DB_PORT}" -u "${DB_USER}" "${DB_NAME}" -e "SHOW TABLES;")
fi

if [[ -d "${BACKEND_DIR}/storage/app/public/foto-lot" ]]; then
    cp -a "${BACKEND_DIR}/storage/app/public/foto-lot" "${KERJA}/unggahan/"
fi

(
    cd "${KERJA}"
    sha256sum basisdata.sql >> MANIFEST.txt
)

ARSIP="${TUJUAN}/sipeli-cadangan-${STEMPEL}.tar.gz"
tar -czf "${ARSIP}" -C "${KERJA}" .

# Pangkas arsip lebih tua dari RETENSI_HARI (14 hari)
find "${TUJUAN}" -maxdepth 1 -type f -name 'sipeli-cadangan-*.tar.gz' -mtime +"${RETENSI_HARI}" -delete

echo "Cadangan selesai: ${ARSIP}"
