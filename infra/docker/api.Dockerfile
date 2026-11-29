FROM php:8.3-fpm-alpine

WORKDIR /var/www/html

# Install runtime system dependencies (Nginx for :8000 -> PHP-FPM, curl for healthcheck)
RUN apk add --no-cache \
    nginx \
    curl \
    git \
    unzip \
    zip

# Install PHP extensions via mlocati/php-extension-installer in separate cacheable layers
COPY --from=ghcr.io/mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN IPE_PROCESSOR_COUNT=1 install-php-extensions \
    bcmath \
    gd \
    pcntl \
    pdo_pgsql \
    pgsql \
    zip
RUN IPE_PROCESSOR_COUNT=1 install-php-extensions redis

# Configure PHP upload limits matching Nginx 20M limit
RUN printf "upload_max_filesize=20M\npost_max_size=22M\n" > /usr/local/etc/php/conf.d/uploads.ini

# Configure internal Nginx to serve Laravel via PHP-FPM on port 8000
COPY infra/docker/api-nginx.conf /etc/nginx/http.d/default.conf

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install PHP dependencies using composer.lock first for layer caching
COPY services/api/composer.json services/api/composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --optimize-autoloader

# Copy application files
COPY services/api /var/www/html

# Rebuild optimized autoloader & package discovery
RUN composer dump-autoload --optimize && \
    php artisan package:discover --ansi

# Ensure storage, cache, and nginx runtime directories exist with proper permissions
RUN mkdir -p /var/www/html/storage/framework/cache \
             /var/www/html/storage/framework/sessions \
             /var/www/html/storage/framework/views \
             /var/www/html/storage/logs \
             /var/www/html/bootstrap/cache \
             /run/nginx && \
    chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 8000

CMD ["sh", "-c", "php-fpm -D && exec nginx -g 'daemon off;'"]
