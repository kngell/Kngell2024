#!/bin/bash
#
# log-rotate.sh — Rotate Apache dev logs with logrotate (user-level, no root)
# app.log is rotated by the framework itself (CustomLogger, 10MB / 5 backups).
# ------------------------------------------------------------

PROJECT_DIR="/home/kngell/projects/kngell-ecom"
LOG_DIR="$PROJECT_DIR/storage/logs"

LOGROTATE_CONF="$PROJECT_DIR/scripts/logrotate/kngell-ecom-apache.conf"
LOGROTATE_STATE="$LOG_DIR/.logrotate-state"
LOGROTATE_LOG="$PROJECT_DIR/var/log/log-rotate.log"

mkdir -p "$(dirname "$LOGROTATE_LOG")"

/usr/sbin/logrotate \
    --state "$LOGROTATE_STATE" \
    "$LOGROTATE_CONF" \
    >> "$LOGROTATE_LOG" 2>&1