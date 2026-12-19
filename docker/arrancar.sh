#!/bin/sh
# ==========================================================
#  Se ejecuta cada vez que arranca el contenedor de la app
# ==========================================================
set -e
cd /var/www/html

# 1) Archivo .env: si no existe, se crea copiando el de ejemplo
if [ ! -f .env ]; then
    echo "Creando .env a partir de .env.example"
    cp .env.example .env
fi

# 2) Paquetes de PHP (si ya están instalados, tarda un segundo).
#    --optimize-autoloader hace una lista con dónde está cada clase, así PHP
#    no tiene que ir buscándolas por las carpetas en cada visita
composer install --no-interaction --no-progress --optimize-autoloader

# 3) Clave de la aplicación (cifra las sesiones). Solo la primera vez.
if ! grep -q "^APP_KEY=base64" .env; then
    php artisan key:generate --force
fi

# 4) Carpetas donde Laravel guarda sesiones, vistas compiladas y logs
mkdir -p storage/framework/sessions storage/framework/views \
         storage/framework/cache/data storage/logs bootstrap/cache

# 5) Base de datos
if [ "$DB_CONNECTION" = "sqlite" ]; then
    # Con SQLite la base de datos es un archivo dentro del contenedor
    export DB_DATABASE=/var/www/html/database/database.sqlite
    touch "$DB_DATABASE"
    chmod 777 database "$DB_DATABASE"
fi

if [ "$DEMO_REINICIAR" = "true" ]; then
    # Demo online (Render): se borra todo y se cargan los datos de prueba y los de ejemplo al arrancar
    php artisan migrate:fresh --seed --force
    # Los errores van a la salida del contenedor: así se ven en la pestaña Logs de Render
    export LOG_CHANNEL=stderr
    # Guarda la configuración, las rutas y las vistas ya preparadas: cada visita va más rápida
    # (el plan gratis de Render tiene muy poca CPU)
    php artisan optimize
else
    # Crea las tablas que falten y, si no hay usuarios, carga los datos de prueba
    php artisan app:preparar-bd
fi

# 6) Permisos para que Apache (usuario www-data) pueda escribir
chmod -R 777 storage bootstrap/cache || true

# 7) Arrancar Apache en primer plano (así el contenedor sigue vivo)
echo "StockPyme listo en http://localhost:8000"
exec apache2-foreground
