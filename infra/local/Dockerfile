# infra/local/Dockerfile - PHP image for local development (ADR-001, ADR-003)
FROM php:8.5.13-cli

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev libzip-dev unzip git \
 && docker-php-ext-install pdo_pgsql pcntl bcmath zip \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.11.2 /usr/bin/composer /usr/bin/composer

# Non-root user; UID/GID match the host user so bind-mounted files stay writable
ARG UID=1000
ARG GID=1000
RUN groupadd -g ${GID} app && useradd -u ${UID} -g app -m app
WORKDIR /var/www/html
# vendor is a named volume; create it owned by app so the volume is writable
RUN mkdir -p /var/www/html/vendor && chown -R app:app /var/www/html
USER app
