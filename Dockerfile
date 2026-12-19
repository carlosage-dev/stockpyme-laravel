# ==========================================================
#  Imagen de StockPyme: PHP 8.4 con Apache (imagen oficial)
# ==========================================================
FROM php:8.4-apache

# 1) Programas y librerías del sistema
#    - git y unzip: los usa Composer para descargar los paquetes
#    - libzip, libpng, libjpeg y libfreetype: hacen falta para las
#      extensiones zip y gd (Excel, PDF e imágenes)
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype-dev \
    && rm -rf /var/lib/apt/lists/*

# 2) Extensiones de PHP (SQLite y opcache ya vienen de serie)
#    - pdo_mysql: conectar con MySQL / MariaDB
#    - zip y gd: Excel, PDF e imágenes
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql zip gd

# 3) Composer (lo copiamos de su imagen oficial)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# 4) Configuración de Apache y de PHP
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/stockpyme.ini
RUN a2enmod rewrite \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

WORKDIR /var/www/html

# 5) Paquetes de PHP. Primero copiamos solo composer.json y composer.lock:
#    así Docker guarda este paso en caché y no los vuelve a descargar
#    cada vez que cambiamos una línea de código.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --no-scripts --no-autoloader

# 6) El código de la aplicación
COPY . .
RUN composer dump-autoload --optimize

# 7) Script de arranque (el sed quita los \r por si llega con saltos de Windows)
COPY docker/arrancar.sh /usr/local/bin/arrancar.sh
RUN sed -i 's/\r$//' /usr/local/bin/arrancar.sh \
    && chmod +x /usr/local/bin/arrancar.sh

EXPOSE 80
CMD ["arrancar.sh"]
