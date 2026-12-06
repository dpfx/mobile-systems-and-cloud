#!/bin/sh
# Starts the app in the container (CMD in the Dockerfile).
set -e

# Cache the configuration, events, routes and views. This has to happen here,
# not when the image is built: Cloud Run sets the environment variables only
# when the container starts, and a cached configuration no longer reads them
# (docs/research.md, topic 12: LV4).
php artisan optimize

# optimize runs as root; Apache's workers (www-data) must still be able to
# write to these folders, e.g. compiled views.
chown -R www-data:www-data storage bootstrap/cache

# Apache in the foreground, the image's own command. exec replaces this shell,
# so Apache itself receives Cloud Run's stop signal.
exec apache2-foreground
