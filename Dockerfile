FROM php:8.5-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers rewrite \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

# Behind Render's TLS proxy: tell PHP the request was HTTPS so secure cookies work.
RUN printf '%s\n' \
    'SetEnvIf X-Forwarded-Proto "^https$" HTTPS=on' \
    'ServerName localhost' \
    > /etc/apache2/conf-available/proxy-https.conf \
    && a2enconf proxy-https

COPY index.php healthz.php payhere-notify.php .htaccess /var/www/html/
COPY assets/ /var/www/html/assets/
COPY includes/ /var/www/html/includes/
COPY scripts/ /var/www/html/scripts/
RUN mkdir -p /var/www/html/assets/uploads \
    && chown -R www-data:www-data /var/www/html/assets/uploads

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENV PORT=10000
EXPOSE 10000
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
