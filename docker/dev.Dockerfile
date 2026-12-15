FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libsqlite3-dev libzip-dev libicu-dev sqlite3 \
    && docker-php-ext-install pdo_sqlite zip intl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Reading PHP files from a Windows folder mount is slow; keep compiled code in the /data volume between runs.
RUN printf 'opcache.enable_cli=1\nopcache.file_cache=/data/opcache\nopcache.file_cache_only=0\nopcache.jit=off\n' > /usr/local/etc/php/conf.d/opcache-dev.ini
