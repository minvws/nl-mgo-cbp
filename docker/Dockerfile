# PHP dependencies
FROM composer:2 AS vendor
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-scripts --prefer-dist --ignore-platform-reqs --optimize-autoloader

# frontend assets (Vite)
FROM node:22 AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# Het uiteindelijke image (PHP-FPM + Nginx in één container, luistert op poort 8080)
FROM serversideup/php:8.3-fpm-nginx

# Het cluster heeft geen IPv6 in de pods; nginx crasht anders op "listen [::]:8080"
USER root
RUN grep -rl 'listen \[::\]' /etc/nginx | xargs -r sed -i '/listen \[::\]/d'
USER www-data

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build
RUN rm -f bootstrap/cache/*.php