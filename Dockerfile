FROM uspdev/uspdev-php-apache:8.4

# extensão ldap (leitura do samba no computadores:sync)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libldap2-dev \
    && docker-php-ext-install ldap \
    && rm -rf /var/lib/apt/lists/*

RUN sed -i 's|/var/www/html|/var/www/html/public|' \
    /etc/apache2/sites-available/000-default.conf

USER www-data

COPY --chown=www-data . .

RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction

CMD ["apache2-foreground"]
