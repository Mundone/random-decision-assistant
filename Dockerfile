# syntax=docker/dockerfile:1

FROM composer:2.7 AS vendor
WORKDIR /app

COPY composer.json composer.lock ./
COPY . /app

RUN rm -f bootstrap/cache/*.php \
    && composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader --no-scripts \
    && php artisan package:discover --ansi \
    && composer dump-autoload --no-dev --optimize

FROM php:8.3-fpm-alpine

RUN apk add --no-cache nginx supervisor bash curl \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
        oniguruma-dev sqlite-dev mariadb-dev curl-dev \
    && docker-php-ext-install pdo_sqlite pdo_mysql mbstring opcache curl \
    && apk del .build-deps

WORKDIR /var/www/html

COPY --from=vendor /app /var/www/html

RUN mkdir -p storage/logs bootstrap/cache database \
    && chown -R www-data:www-data storage bootstrap/cache database

COPY nginx.conf /etc/nginx/nginx.conf
COPY supervisord.conf /etc/supervisord.conf
COPY entrypoint.sh /usr/local/bin/entrypoint.sh

RUN set -e; \
    strip_bom () { \
      f="$1"; \
      if [ -f "$f" ] && [ "$(head -c 3 "$f" | od -An -tx1 | tr -d ' \n')" = "efbbbf" ]; then \
        tail -c +4 "$f" > /tmp/_nobom && mv /tmp/_nobom "$f"; \
      fi; \
      sed -i 's/\r$//' "$f" || true; \
    }; \
    strip_bom /usr/local/bin/entrypoint.sh; \
    strip_bom /etc/supervisord.conf; \
    strip_bom /etc/nginx/nginx.conf; \
    chmod +x /usr/local/bin/entrypoint.sh



RUN { \
        echo "opcache.enable=1"; \
        echo "opcache.enable_cli=0"; \
        echo "opcache.memory_consumption=64"; \
        echo "opcache.interned_strings_buffer=8"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=1"; \
        echo "opcache.revalidate_freq=2"; \
    } > /usr/local/etc/php/conf.d/opcache.ini

ENV APP_ENV=production \
    APP_DEBUG=false

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
