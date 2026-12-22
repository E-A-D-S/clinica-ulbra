#!/usr/bin/env bash
set -euo pipefail

# Render injeta a porta em $PORT (local usa 80)
: "${PORT:=80}"
# idempotente: pode rodar de novo no mesmo container (reinicio) e com porta que comeca com 80
# (a troca antiga "Listen 80" -> "Listen $PORT" transformava 8080 em lixo na segunda vez)
sed -ri "0,/^Listen [0-9]+\$/s//Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# sem chave nao ha cookie criptografado, 2FA nem sessao: melhor nao subir do que subir quebrado
if [ -z "${APP_KEY:-}" ]; then
  echo "ERRO: defina APP_KEY nas variaveis de ambiente (php artisan key:generate --show)." >&2
  exit 1
fi

# banco: migra e popula com dados ficticios (o seeder e idempotente e tambem retira acessos
# que nao tem autorizacao real). Se algo falhar, o container para e o deploy anterior continua no ar.
php artisan migrate --force
php artisan db:seed --force

# caches de producao
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# o Apache (www-data) precisa escrever em storage/ e bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
