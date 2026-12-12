# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Stage 1: PHP dependencies, installed from the lock file.
# ---------------------------------------------------------------------------
FROM composer:2 AS dependencies

WORKDIR /app

# Only the two files the dependency graph is built from, so editing the
# application does not throw this layer away.
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --no-scripts \
        --no-autoloader

COPY . .

# The optimised autoloader is built here; the scripts that boot Laravel run in
# the runtime stage, where the application's own extensions are present.
RUN composer dump-autoload --no-dev --optimize --no-scripts

# ---------------------------------------------------------------------------
# Stage 2: the application on Apache with mod_php.
# ---------------------------------------------------------------------------
FROM php:8.2-apache

# Extensions the locked dependencies and the application itself need:
#   pdo_mysql  the database it talks to
#   mbstring   the Arabic interface strings and the validation messages
#   gd         trainer photo re-encoding, and the image tests
# Everything else the lock file asks for (ctype, curl, dom, fileinfo, filter,
# iconv, json, libxml, openssl, phar, tokenizer, xml, xmlwriter) is already
# part of this image.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        gosu \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd mbstring pdo_mysql \
    && a2enmod rewrite \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# The site is served from public/, and .htaccess is what sends everything else
# to index.php, so AllowOverride has to be on for that directory.
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY --from=dependencies --chown=www-data:www-data /app /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/cache storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && cp .env.example .env \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads \
    && chmod -R ug+rwX storage bootstrap/cache

# Configuration is read from the environment when the container starts, so it
# is deliberately not cached at build time: a cached config would ignore the
# values the compose file passes in.
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
