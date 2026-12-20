FROM php:8.4-fpm-alpine
RUN apk add --no-cache libpq libzip unzip git \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS libpq-dev linux-headers \
 && docker-php-ext-install -j2 pdo_pgsql pcntl opcache \
 && pecl install redis-6.2.0 && docker-php-ext-enable redis \
 && apk del .build
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
