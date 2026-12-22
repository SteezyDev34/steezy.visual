FROM wordpress:7.2-php8.3-apache
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=wordpress:cli-php8.3 /usr/local/bin/wp /usr/local/bin/wp
RUN apt-get update && apt-get install -y --no-install-recommends unzip less && rm -rf /var/lib/apt/lists/*
COPY vhost.conf /etc/apache2/sites-available/000-default.conf
RUN echo "Listen 80" > /etc/apache2/ports.conf
RUN a2enmod rewrite
WORKDIR /app
# Bedrock fournit WordPress via Composer : on n'utilise pas l'entrypoint de l'image WordPress
ENTRYPOINT ["docker-php-entrypoint"]
CMD ["apache2-foreground"]
