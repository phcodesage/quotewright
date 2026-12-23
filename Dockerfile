# 1. The React app and the customer page's script
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# 2. PHP packages
FROM composer:2 AS packages
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# 3. What runs: PHP and the web server in one process
FROM dunglas/frankenphp:1-php8.4-alpine
# The image lets this program use ports below 1024. Hosts that don't allow that,
# like Render, then refuse to run it at all. We use port 10000, so take it off.
RUN setcap -r "$(command -v frankenphp)"
WORKDIR /app
COPY --from=packages /app ./
COPY --from=assets /app/public/build ./public/build
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
RUN chmod +x docker/start.sh && rm -f database/*.sqlite && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs

ENV APP_NAME=Quotewright APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr DB_CONNECTION=sqlite \
    SESSION_DRIVER=database CACHE_STORE=file QUEUE_CONNECTION=sync PORT=10000
EXPOSE 10000
CMD ["docker/start.sh"]
