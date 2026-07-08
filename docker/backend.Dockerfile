# Symfony backend — multi-stage.
#   dev  : Apache + code mounted from host, composer install at startup
#   test : copies the code, installs ALL deps, runs PHPUnit
#   prod : depends on "test" (tests fail => image is never built), no dev deps

FROM php:8.4-apache AS base
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libicu-dev libzip-dev \
    && docker-php-ext-install pdo_mysql intl opcache zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# Symfony serves from /public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/000-default.conf /etc/apache2/apache2.conf
# Route every request (any HTTP method, incl. the CORS preflight OPTIONS) to
# Symfony's front controller, and forward the Authorization header to PHP.
# Without the FallbackResource, Apache answers OPTIONS itself and the CorsListener
# never runs; without the SetEnvIf, Apache drops the bearer token and the JWT
# firewall sees no credentials.
RUN printf '<Directory %s>\n    AllowOverride None\n    Require all granted\n    FallbackResource /index.php\n    SetEnvIf Authorization "(.+)" HTTP_AUTHORIZATION=$1\n</Directory>\n' "$APACHE_DOCUMENT_ROOT" \
        > /etc/apache2/conf-available/symfony.conf \
    && a2enconf symfony
WORKDIR /var/www/html

# ---------- DEV: code comes from a bind mount ----------
FROM base AS dev
ENV APP_ENV=dev
CMD ["sh", "-c", "composer install --no-interaction && apache2-foreground"]

# ---------- TEST: full install + PHPUnit ----------
FROM base AS test
ENV APP_ENV=test
COPY backend/ ./
RUN composer install --no-interaction --no-progress
RUN if [ -f bin/phpunit ]; then php bin/phpunit; else vendor/bin/phpunit; fi

# ---------- PROD: only built if TEST succeeded ----------
FROM base AS prod
ENV APP_ENV=prod APP_DEBUG=0
# copying from "test" is what forces tests to pass before prod can build
COPY --from=test /var/www/html /var/www/html
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    && composer dump-env prod \
    && mkdir -p var && chown -R www-data:www-data var