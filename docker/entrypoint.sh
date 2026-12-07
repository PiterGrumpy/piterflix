#!/bin/sh
set -e

# Copiamos la base de datos de la demo a /tmp (escribible) al arrancar la
# instancia. Así los registros nuevos funcionan sin tocar la imagen.
if [ ! -f /tmp/demo.sqlite ]; then
    cp /app/database/demo.sqlite /tmp/demo.sqlite
    chmod 666 /tmp/demo.sqlite
fi

exec "$@"
