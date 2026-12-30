#!/bin/bash
set -e

crear_base() {
  psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d postgres <<EOSQL
CREATE USER ${1}_user WITH PASSWORD '${2}';
CREATE DATABASE ${1} OWNER ${1}_user;
REVOKE CONNECT ON DATABASE ${1} FROM PUBLIC;
EOSQL
}

crear_base usuarios "$USUARIOS_DB_PASSWORD"
crear_base contribuyentes "$CONTRIBUYENTES_DB_PASSWORD"
crear_base declaraciones "$DECLARACIONES_DB_PASSWORD"
crear_base tornaguias "$TORNAGUIAS_DB_PASSWORD"
crear_base notificaciones "$NOTIFICACIONES_DB_PASSWORD"