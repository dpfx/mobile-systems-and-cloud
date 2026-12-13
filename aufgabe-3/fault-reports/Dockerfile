# The container image for Google Cloud Run (Part C step 6). Two stages: Node
# builds the CSS and JavaScript, then the PHP stage becomes the image that runs
# (Composer's image only supplies the composer program).
# The facts behind each step are in docs/research.md, topic 12 (IDs in brackets).
#
# Each base image is pinned to a digest, so every build uses the same image;
# the tag before it is for reading. Dependabot proposes new digests and tags
# (.github/dependabot.yml); it reads only FROM lines, so Composer is a stage
# too (Task 3, review R2).

# Stage 1: build the assets (Tailwind CSS and the sign-in script with Firebase).
FROM node:26-trixie-slim@sha256:d1bc497dd8ceb2b022365a924f667bca16d1cfe64079911ede70f426a8346818 AS assets
WORKDIR /app
# Exactly the versions in the lock file. .npmrc switches off the packages'
# install scripts, as it does locally.
COPY package.json package-lock.json .npmrc ./
RUN npm ci
# What the build reads: the Vite config and resources/ (CSS, JavaScript, and
# the Blade views, which Tailwind scans for class names).
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# Composer from its official image [DK4], copied into the image below.
FROM composer:2@sha256:7300b1d7254fa3d1db0d6b30f006f7898fc768f28db6720607cb66e59566032f AS composer

# Stage 2: the image that runs. PHP 8.5 with Apache on Debian trixie [DK1].
FROM php:8.5-apache-trixie@sha256:256c25149bca6639f538ece3c5dda90684409227dec546b87ca174950569b8f1

# The PostgreSQL driver for PDO, which needs the libpq headers [DK1, PH5].
# ca-certificates: the certificate authorities libpq checks Neon's certificate
# against (DB_URL has sslrootcert=system, which needs libpq 16 or later; trixie
# has 17). The base image has them, but libpq only recommends the package, so
# it is named here (review R4 of step 6c).
# unzip: Composer unpacks the downloaded packages with it, because the image
# has no PHP zip extension (composer diagnose: "zip: extension not loaded,
# unzip present").
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates libpq-dev unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_pgsql

# PHP's production settings [DK1], then ours on top: don't reveal the PHP
# version, which the production file still does (expose_php = On) [PH3, PH4].
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/production.ini "$PHP_INI_DIR/conf.d/production.ini"

# Apache:
# - serve only public/, the folder with index.php [LV7]; the two sed lines for
#   the document root are the snippet from the image's documentation [DK1]
# - mod_rewrite for public/.htaccess, which hands every path that isn't a file
#   or folder in public/ to index.php; files such as the built CSS are served
#   by Apache directly
# - listen on the port that Cloud Run passes in PORT (8080 by default); the
#   sed line is the one from Google's PHP quickstart [G5, G23]
# - no access log: Cloud Run already logs every request [G26]
# - ServerName https://…:443 in the site: HTTPS ends at Cloud Run's front end,
#   so Apache's own redirects (e.g. /reports/ to /reports) must point to https
#   without a port; Apache keeps the host name the browser sent (review R1)
#   [AH1]. The grep stops the build if the sed found nothing to replace (e.g.
#   in a newer base image). The global ServerName only stops Apache's
#   start-up warning that it can't tell its own name.
# - switch off modules the app doesn't use: alias (serves Apache's /icons/),
#   autoindex (folder listings) and status (/server-status) (review R2); -f
#   because Debian marks alias and autoindex as essential
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && a2enmod rewrite \
    && sed -i 's/80/${PORT}/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf \
    && sed -i '/CustomLog/d' /etc/apache2/sites-available/000-default.conf \
    && a2disconf other-vhosts-access-log \
    && sed -i 's!#ServerName www.example.com!ServerName https://localhost:443!' /etc/apache2/sites-available/000-default.conf \
    && grep -q 'ServerName https://localhost:443' /etc/apache2/sites-available/000-default.conf \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && a2dismod -f alias autoindex status

# For documentation only: Cloud Run sends requests to the port in PORT, 8080
# by default [G23]. The base image's 80 stays listed too; EXPOSE only adds.
EXPOSE 8080

# Composer from its official image [DK4]. Installed here, it checks the
# packages' requirements against this PHP and its extensions.
COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
# The app: only the paths that .dockerignore lets in (no .env files, tests,
# local packages, caches or logs).
COPY . .
# Only the packages the app needs to run, with an optimised class map. No
# download cache in the image (review R4).
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-cache
# composer.json pins the target PHP (config.platform), so Composer chose the
# packages for that version, not for the PHP it runs on. This checks the
# image's real PHP and extensions against the installed packages, as
# Composer recommends for a platform setting.
RUN composer check-platform-reqs --no-dev
# The built CSS and JavaScript from stage 1.
COPY --from=assets /app/public/build ./public/build
# Apache's workers run as www-data. They may write only where Laravel writes,
# storage/ and bootstrap/cache/ [LV7]; the app folder itself belongs to root
# and is read-only for them (the base image leaves it writable, review R5).
RUN chown root:root /var/www/html \
    && chmod 755 /var/www/html \
    && chown -R www-data:www-data storage bootstrap/cache

# At start: cache the configuration with the environment's variables, then run
# Apache (docker/start.sh).
CMD ["/var/www/html/docker/start.sh"]
