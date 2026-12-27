FROM php:8.4-alpine AS builder

RUN apk add --no-cache \
    git \
    unzip \
    $PHPIZE_DEPS

RUN git config --global --add safe.directory /app

WORKDIR /app

FROM builder AS composer

RUN curl -sS https://getcomposer.org/installer | php -- \
    --install-dir=/usr/local/bin \
    --filename=composer

# `composer check` measures coverage, and Rector's own copy of what stands in for intl cannot be loaded.
RUN apk add --no-cache icu-dev \
  && docker-php-ext-install intl \
  && pecl install pcov \
  && docker-php-ext-enable pcov

FROM builder AS debug

RUN apk add --no-cache --virtual .build-deps \
    $PHPIZE_DEPS \
    linux-headers \
  && pecl channel-update pecl.php.net \
  && pecl install xdebug \
  && docker-php-ext-enable xdebug \
  && apk del .build-deps \
  && rm -rf /tmp/* /var/cache/apk/*

FROM php:8.4-alpine AS base

WORKDIR /app

CMD ["bash"]