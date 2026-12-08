#!/bin/sh
set -e

# База SQLite создаётся и мигрирует автоматически при каждом запуске.
# Повторный запуск безопасен: bin/migrate.php идемпотентен.
php bin/migrate.php

exec php -S 0.0.0.0:8000 -t /var/www/html
