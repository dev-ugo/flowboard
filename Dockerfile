# syntax=docker/dockerfile:1.7

FROM dunglas/frankenphp:1-php8.3-alpine AS base

WORKDIR /app

# Apply Alpine OS security patches and install only the PHP extensions required by Flowboard
RUN apk upgrade --no-cache \
    && install-php-extensions \
    pdo_pgsql \
    intl \
    opcache

# Apply hardened production PHP defaults
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
        echo "expose_php = Off"; \
        echo "display_errors = Off"; \
        echo "display_startup_errors = Off"; \
        echo "log_errors = On"; \
        echo "error_log = /dev/stderr"; \
        echo "memory_limit = 256M"; \
        echo "max_execution_time = 30"; \
        echo "session.cookie_httponly = 1"; \
        echo "session.cookie_samesite = Lax"; \
        echo "session.use_strict_mode = 1"; \
        echo "realpath_cache_size = 4096K"; \
        echo "realpath_cache_ttl = 600"; \
        echo "opcache.enable = 1"; \
        echo "opcache.enable_cli = 1"; \
        echo "opcache.validate_timestamps = 0"; \
        echo "opcache.memory_consumption = 128"; \
        echo "opcache.max_accelerated_files = 20000"; \
    } > "$PHP_INI_DIR/conf.d/99-flowboard-prod.ini"


FROM base AS builder

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install production PHP dependencies first for Docker layer caching
COPY composer.json composer.lock symfony.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader

# Copy application source
COPY .env importmap.php ./
COPY assets/ assets/
COPY bin/ bin/
COPY config/ config/
COPY migrations/ migrations/
COPY public/ public/
COPY src/ src/
COPY templates/ templates/
COPY translations/ translations/

# Build optimized autoloader, compile frontend assets, and warm up prod cache
RUN composer dump-autoload --classmap-authoritative --no-dev \
    && php bin/console importmap:install --no-interaction \
    && php bin/console tailwind:build --minify --no-interaction \
    && php bin/console asset-map:compile --no-interaction \
    && rm -rf var/tailwind var/cache/* \
    && php bin/console cache:warmup --env=prod --no-interaction


FROM base AS runtime

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    SERVER_NAME=:8080 \
    CADDY_GLOBAL_OPTIONS="auto_https off" \
    XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data

# Create dedicated unprivileged user (UID/GID 10001)
RUN addgroup -g 10001 -S appuser \
    && adduser -u 10001 -S -G appuser -H -s /sbin/nologin appuser \
    && mkdir -p /app/var /data/caddy /config/caddy \
    && chown -R appuser:appuser /app/var /data /config

# Application code is owned by root (read-only for appuser); only var/ is writable
COPY --from=builder --chown=root:root /app/vendor /app/vendor
COPY --from=builder --chown=root:root /app/bin /app/bin
COPY --from=builder --chown=root:root /app/config /app/config
COPY --from=builder --chown=root:root /app/migrations /app/migrations
COPY --from=builder --chown=root:root /app/public /app/public
COPY --from=builder --chown=root:root /app/src /app/src
COPY --from=builder --chown=root:root /app/templates /app/templates
COPY --from=builder --chown=root:root /app/translations /app/translations
COPY --from=builder --chown=root:root /app/.env /app/.env
COPY --from=builder --chown=appuser:appuser /app/var /app/var

USER appuser

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:8080/login') === false ? 1 : 0);"

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
