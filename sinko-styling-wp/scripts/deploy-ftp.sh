#!/usr/bin/env bash
# Deploy helpers for sinkostyling.ru on Beget.
# Requires env: BEGET_FTP_USER BEGET_FTP_PASSWORD
# Optional: BEGET_FTP_HOST (default sinkostyling.ru), BEGET_FTP_PATH (default /sinkostyling.ru/public_html)
set -euo pipefail

HOST="${BEGET_FTP_HOST:-sinkostyling.ru}"
USER="${BEGET_FTP_USER:?BEGET_FTP_USER required}"
PASS="${BEGET_FTP_PASSWORD:?BEGET_FTP_PASSWORD required}"
REMOTE="${BEGET_FTP_PATH:-/sinkostyling.ru/public_html}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
STAMP="$(date +%Y%m%d-%H%M%S)"
BACKUP_DIR="${ROOT}/backups/${STAMP}"

mkdir -p "$BACKUP_DIR"

echo "Backing up remote ${REMOTE} to ${BACKUP_DIR}"
lftp -u "$USER","$PASS" "$HOST" <<EOF
set ssl:verify-certificate no
set ftp:passive-mode true
mirror --verbose ${REMOTE} ${BACKUP_DIR}/public_html
bye
EOF

echo "Backup saved at ${BACKUP_DIR}/public_html"
echo "Next: install WordPress into ${REMOTE} (wp core download / Beget one-click), then upload theme from ${ROOT}/theme/sinko-styling"
