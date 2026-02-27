FROM php:8.3-cli

WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libzip-dev \
        libpq-dev \
        libxml2-dev \
        libsqlite3-dev \
        sqlite3 \
    && docker-php-ext-install dom xml zip pdo pdo_mysql pdo_pgsql pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY . /var/www/html

EXPOSE 8080

CMD ["bash", "-lc", "if [ ! -f .env ]; then cp .env.example .env; fi && composer install --no-interaction && php artisan key:generate --force && (test -f database/database.sqlite || (mkdir -p database && touch database/database.sqlite)) && php artisan migrate --force || true && php artisan serve --host=0.0.0.0 --port=8080"]

