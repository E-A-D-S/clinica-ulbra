FROM php:8.3-apache

# Sistema + extensoes PHP: Postgres (Neon), imagens e PDF (gd, mbstring), intl, zip, opcache.
# Sem Node: o visual e CSS/JS simples servido de public/ (nao ha etapa de build de assets).
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev libicu-dev \
        unzip git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_pgsql pgsql mbstring zip gd exif bcmath intl opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# PHP seguro e rapido: sem "X-Powered-By", opcache ligado (arquivos nao mudam em producao)
RUN { \
      echo "expose_php=Off"; \
      echo "display_errors=Off"; \
      echo "log_errors=On"; \
      echo "memory_limit=128M"; \
      echo "session.cookie_httponly=1"; \
      echo "opcache.enable=1"; \
      echo "opcache.memory_consumption=128"; \
      echo "opcache.interned_strings_buffer=16"; \
      echo "opcache.max_accelerated_files=10000"; \
      echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/clinica.ini

# Apache: nao diz a versao e serve a pasta public/
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf 'ServerTokens Prod\nServerSignature Off\nTraceEnable Off\n' > /etc/apache2/conf-available/seguranca.conf \
    && a2enconf seguranca

# KeepAlive desligado: com 6 processos, cada conexao ociosa segurava um deles por 5 s, e 5 visitas
# juntas esperavam de 7 a 40 s pelo inicio (medido); sem ele, menos de 2 s.
# Poucos processos: cada login usa ~19 MB so para o hash e o plano do Render tem ~512 MB.
# 6 processos x (~35 MB do PHP + 19 MB do hash) cabem com folga; mais que isso estoura a memoria.
RUN printf 'KeepAlive Off\n<IfModule mpm_prefork_module>\n    StartServers 2\n    MinSpareServers 1\n    MaxSpareServers 3\n    MaxRequestWorkers 6\n    MaxConnectionsPerChild 500\n</IfModule>\n' > /etc/apache2/conf-available/processos.conf \
    && a2enconf processos

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# 1) dependencias primeiro (camada em cache enquanto composer.lock nao mudar)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist

# 2) o codigo, e so entao o autoload otimizado
COPY . .
RUN mkdir -p storage/framework/views storage/framework/cache/data storage/framework/sessions storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative --no-interaction \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache \
    && rm -f .env

RUN chmod +x docker-entrypoint.sh
CMD ["./docker-entrypoint.sh"]
