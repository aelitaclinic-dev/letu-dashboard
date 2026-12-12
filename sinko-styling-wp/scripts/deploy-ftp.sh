#!/usr/bin/env bash
# Deploy helpers for sinkostyling.ru on Beget.
# Required secret: BEGET_FTP_PASSWORD
# Optional overrides: BEGET_FTP_HOST BEGET_FTP_USER BEGET_FTP_PATH
set -euo pipefail

HOST="${BEGET_FTP_HOST:-natnizat.beget.tech}"
USER="${BEGET_FTP_USER:-natnizat_sinko}"
PASS="${BEGET_FTP_PASSWORD:?BEGET_FTP_PASSWORD required}"
# Dedicated Beget FTP user is often chrooted to public_html → start at /
REMOTE="${BEGET_FTP_PATH:-/}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
STAMP="$(date +%Y%m%d-%H%M%S)"
BACKUP_DIR="${ROOT}/backups/${STAMP}"

mkdir -p "$BACKUP_DIR"

echo "Listing remote ${HOST} as ${USER}…"
lftp -u "$USER","$PASS" "$HOST" <<EOF
set ssl:verify-certificate no
set ftp:passive-mode true
set ftp:ssl-allow yes
pwd
ls -la
bye
EOF

echo "Backing up remote ${REMOTE} to ${BACKUP_DIR}"
lftp -u "$USER","$PASS" "$HOST" <<EOF
set ssl:verify-certificate no
set ftp:passive-mode true
set ftp:ssl-allow yes
mirror --verbose ${REMOTE} ${BACKUP_DIR}/public_html
bye
EOF

echo "Backup saved at ${BACKUP_DIR}/public_html"
echo "Next: install WordPress into the site folder, then upload theme from ${ROOT}/theme/sinko-styling"
