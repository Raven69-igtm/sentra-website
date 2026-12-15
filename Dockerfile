# ==============================================================================
# Stage 1: Build Frontend Assets (Vite + Tailwind)
# ==============================================================================
FROM node:20-alpine AS frontend-builder

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund --ignore-scripts

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# ==============================================================================
# Stage 2: Install PHP Dependencies (Composer berjalan di PHP 8.2)
# ==============================================================================
FROM php:8.2-cli-alpine AS vendor-builder

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --prefer-dist \
    --ignore-platform-req=ext-gd \
    --ignore-platform-req=ext-zip

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# ==============================================================================
# Stage 3: Production Runtime Ringan (PHP 8.2-FPM Alpine + Ekstensi Prebuilt)
# Memakai mlocati/php-extension-installer atau base serversideup/php agar
# TANPA kompilasi g++/gcc (hemat ~400 MB disk & build 10x lebih cepat).
# ==============================================================================
FROM serversideup/php:8.2-fpm-alpine

USER root

ENV TZ=Asia/Jakarta

WORKDIR /var/www/html

COPY docker/php.ini /usr/local/etc/php/conf.d/99-sentra.ini
COPY . .
COPY --from=vendor-builder /app/vendor ./vendor
COPY --from=frontend-builder /app/public/build ./public/build
COPY docker/entrypoint.sh /usr/local/bin/sentra-entrypoint

RUN sed -i 's/\r$//' /usr/local/bin/sentra-entrypoint \
    && chmod +x /usr/local/bin/sentra-entrypoint \
    && printf '[www]\nuser = www-data\ngroup = www-data\n' > /usr/local/etc/php-fpm.d/zz-sentra.conf \
    && rm -f bootstrap/cache/*.php \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public/uploads /opt/sentra-public \
    && cp -a public/. /opt/sentra-public/ \
    && rm -rf /opt/sentra-public/uploads \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/sentra-entrypoint"]
CMD ["php-fpm"]
