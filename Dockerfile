FROM php:8.3-apache

# PDO MySQL (compatible TiDB) et OPcache (vitesse) ; modules Apache utilisés par public/.htaccess
RUN docker-php-ext-install pdo_mysql opcache \
 && a2enmod rewrite deflate expires headers

# Réglages PHP : vocaux de 2 Mo max, OPcache actif, aucune erreur affichée aux visiteurs
RUN { \
  echo 'upload_max_filesize=3M'; echo 'post_max_size=4M'; \
  echo 'opcache.enable=1'; echo 'opcache.validate_timestamps=0'; \
  echo 'expose_php=Off'; echo 'display_errors=Off'; echo 'log_errors=On'; \
 } > /usr/local/etc/php/conf.d/ogrin.ini

# Apache : le site est servi depuis le dossier public/
RUN echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf && a2enconf servername
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

COPY . /var/www/html
RUN mkdir -p /var/www/html/storage/voices && chown -R www-data:www-data /var/www/html/storage

ENV PORT=10000
EXPOSE 10000
CMD ["entrypoint.sh"]
