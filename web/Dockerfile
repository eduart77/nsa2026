FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev unzip iputils-ping \
    && docker-php-ext-install pdo_mysql zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite headers remoteip

# Trust the X-Forwarded-For from the nginx reverse proxy so logs / $_SERVER['REMOTE_ADDR']
# show the real client IP instead of the proxy.
RUN printf 'RemoteIPHeader X-Forwarded-For\nRemoteIPInternalProxy 172.16.0.0/12\n' \
    > /etc/apache2/conf-available/remoteip.conf \
 && a2enconf remoteip

WORKDIR /var/www/html
EXPOSE 80
