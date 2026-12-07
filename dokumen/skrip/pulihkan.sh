#!/usr/bin/env bash
# NFR-15: Skrip pemulihan cadangan LELANGIKAN.ID + verifikasi COUNT(*) per tabel terhadap MANIFEST.txt
# Pemakaian: bash dokumen/skrip/pulihkan.sh <jalur_arsip.tar.gz>

set -euo pipefail

if [[ $# -lt 1 || ! -f "$1" ]]; then
    echo "Pemakaian: bash dokumen/skrip/pulihkan.sh <jalur_arsip.tar.gz>" >&2
    exit 1
fi

ARSIP="$1"
AKAR_REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
BACKEND_DIR="${AKAR_REPO}/sipeli-backend"
ENV_BERKAS="${BACKEND_DIR}/.env"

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

KERJA="$(mktemp -d)"
trap 'rm -rf "${KERJA}"' EXIT

tar -xzf "${ARSIP}" -C "${KERJA}"

(
    cd "${KERJA}"
    grep 'basisdata.sql$' MANIFEST.txt | sha256sum -c -
)

if [[ "${DB_CONN}" == "sqlite" ]]; then
    JALUR_SQLITE="${DB_NAME}"
    [[ "${JALUR_SQLITE}" != /* ]] && JALUR_SQLITE="${BACKEND_DIR}/${JALUR_SQLITE}"
    mkdir -p "$(dirname "${JALUR_SQLITE}")"
    if [[ -f "${KERJA}/basisdata.sqlite" ]]; then
        cp -f "${KERJA}/basisdata.sqlite" "${JALUR_SQLITE}"
    else
        rm -f "${JALUR_SQLITE}"
        sqlite3 "${JALUR_SQLITE}" < "${KERJA}/basisdata.sql"
    fi
else
    if [[ -n "${DB_PASS}" ]]; then
        export MYSQL_PWD="${DB_PASS}"
    fi
    mysql -h "${DB_HOST}" -P "${DB_PORT}" -u "${DB_USER}" "${DB_NAME}" < "${KERJA}/basisdata.sql"
fi

if [[ -d "${KERJA}/unggahan/foto-lot" ]]; then
    mkdir -p "${BACKEND_DIR}/storage/app/public"
    rm -rf "${BACKEND_DIR}/storage/app/public/foto-lot"
    cp -a "${KERJA}/unggahan/foto-lot" "${BACKEND_DIR}/storage/app/public/foto-lot"
fi

# Verifikasi jumlah baris setiap tabel terhadap MANIFEST.txt
COCOK=0
TOTAL=0
while IFS='=' read -r kunci diharapkan; do
    tbl="${kunci#tabel:}"
    TOTAL=$((TOTAL + 1))
    if [[ "${DB_CONN}" == "sqlite" ]]; then
        aktual="$(sqlite3 "${JALUR_SQLITE}" "SELECT COUNT(*) FROM \"${tbl}\";")"
    else
        aktual="$(mysql -N -B -h "${DB_HOST}" -P "${DB_PORT}" -u "${DB_USER}" "${DB_NAME}" \
            -e "SELECT COUNT(*) FROM \`${tbl}\`;")"
    fi
    if [[ "${aktual}" == "${diharapkan}" ]]; then
        COCOK=$((COCOK + 1))
    else
        echo "KETIDAKSESUAIAN ${tbl}: diharapkan=${diharapkan}, aktual=${aktual}" >&2
        exit 2
    fi
done < <(grep '^tabel:' "${KERJA}/MANIFEST.txt")

echo "Pemulihan berhasil dan terverifikasi (${COCOK}/${TOTAL} tabel cocok)."
