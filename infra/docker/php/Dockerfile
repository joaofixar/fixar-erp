FROM php:8.3-fpm

# O nginx entrega o estático e passa o .php ao PHP-FPM, no mesmo contêiner (docs/adr/0035).
# O ./subir reconstrói a imagem quando o rótulo muda.
LABEL fixar.web="nginx-1"

# O zip é o da produção (Dockerfile.prod): as exportações de XML montam o pacote com ZipArchive.
# O framework chama apc_*. O APCu é quem guarda de fato; a ponte fica em compatibilidade.php.
RUN apt-get update \
    && apt-get install -y --no-install-recommends $PHPIZE_DEPS libzip-dev nginx \
    && pecl install apcu \
    && docker-php-ext-enable apcu \
    && docker-php-ext-install mysqli zip \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled /etc/nginx/conf.d

# Certificado A1 antigo (RC2/3DES) no OpenSSL 3: cadastro de Empresas e assinatura da NF-e.
COPY openssl-legado.sh /tmp/openssl-legado.sh
RUN sh /tmp/openssl-legado.sh && rm /tmp/openssl-legado.sh

COPY nginx.conf /etc/nginx/nginx.conf
COPY fixar-php.conf /etc/nginx/fixar-php.conf
COPY seguranca.conf /etc/nginx/seguranca.conf
COPY php-fpm.conf /usr/local/etc/php-fpm.d/zz-fixar.conf
COPY web.sh /usr/local/bin/web
COPY compatibilidade.php /usr/local/etc/php/compatibilidade.php
COPY php.ini /usr/local/etc/php/conf.d/fixar.ini

EXPOSE 80
STOPSIGNAL SIGTERM
CMD ["/usr/local/bin/web"]
