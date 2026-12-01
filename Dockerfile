FROM php:8.3-apache
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    STUDYHUB_DATA=/var/www/data
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && a2enmod rewrite headers expires \
 && printf '<Directory /var/www/html/public>\n  AllowOverride All\n  Require all granted\n</Directory>\n' > /etc/apache2/conf-available/studyhub.conf \
 && a2enconf studyhub \
 && mkdir -p /var/www/data && chown www-data:www-data /var/www/data
COPY app /var/www/html/app
COPY public /var/www/html/public
COPY content /var/www/html/content
VOLUME ["/var/www/data"]
EXPOSE 80
