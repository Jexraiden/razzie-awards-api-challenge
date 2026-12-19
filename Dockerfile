FROM composer:2.9 AS composer_binary

FROM dunglas/frankenphp:php8.4

RUN install-php-extensions pcntl zip
COPY --from=composer_binary /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY --chown=www-data:www-data app/composer.json app/composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --no-scripts
COPY --chown=www-data:www-data app/ ./
RUN cp .env.example .env && composer dump-autoload --optimize && chown -R www-data:www-data storage bootstrap/cache
USER www-data
HEALTHCHECK --interval=30s --timeout=3s --start-period=30s --retries=3 CMD curl -fsS http://127.0.0.1:8080/ready || exit 1
CMD ["php", "artisan", "octane:start", "--server=frankenphp", "--host=0.0.0.0", "--port=8080", "--workers=1"]
