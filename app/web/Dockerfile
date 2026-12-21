# SPRS website: Laravel, with the demo data built on first start.
FROM php:8.3-cli
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip libzip-dev \
    && docker-php-ext-install zip && rm -rf /var/lib/apt/lists/*
WORKDIR /app/web
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . ./
RUN composer dump-autoload --optimize --no-dev && chmod +x docker-start.sh
ENV DB_CONNECTION=sqlite DB_DATABASE=/data/database.sqlite
VOLUME /data
EXPOSE 8000
CMD ["./docker-start.sh"]
