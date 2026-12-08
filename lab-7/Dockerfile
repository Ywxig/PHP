# syntax=docker/dockerfile:1

# --- зависимости Composer собираются отдельным слоем ---------------------
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
# classmap/autoload из composer.json ссылается на src/, поэтому каталог
# нужен уже на этапе генерации автозагрузчика.
COPY src ./src
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --optimize-autoloader \
        --ignore-platform-reqs

# рабочее приложение
FROM php:8.3-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev \
    && docker-php-ext-install pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .

RUN chown -R www-data:www-data /var/www/html/data \
    && chmod +x /var/www/html/docker/entrypoint.sh

USER www-data

EXPOSE 8000

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
