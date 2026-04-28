#!/usr/bin/env bash
# Generate a self-signed cert for nsa.local valid for 365 days.
# Run once before the first `docker compose up`.
set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CN="${1:-nsa.local}"

if [[ -f "${DIR}/server.crt" && -f "${DIR}/server.key" ]]; then
    echo "[gen-cert] cert already exists at ${DIR}/server.crt â€” skipping. Delete it to regenerate."
    exit 0
fi

openssl req -x509 -newkey rsa:2048 -nodes -days 365 \
    -subj "/C=RO/O=NSA2026/CN=${CN}" \
    -addext "subjectAltName = DNS:${CN},DNS:localhost,IP:127.0.0.1" \
    -keyout "${DIR}/server.key" \
    -out    "${DIR}/server.crt"

echo "[gen-cert] wrote ${DIR}/server.crt and ${DIR}/server.key (CN=${CN})"
