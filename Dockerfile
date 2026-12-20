FROM php:8.3-apache

# Install required PHP extensions (pdo_mysql for MySQL/MariaDB; curl & openssl are built in)
RUN docker-php-ext-install -j"$(nproc)" pdo_mysql \
    && a2enmod rewrite headers

# Production PHP configuration
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-production.ini

# Apache virtual host & security configuration
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Copy application source
WORKDIR /var/www/html
COPY . /var/www/html

# Startup script (binds Apache to Render's dynamic $PORT and optionally runs DB init)
COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh \
    && mkdir -p /tmp/php_sessions \
    && chown -R www-data:www-data /var/www/html /tmp/php_sessions \
    && chmod 700 /tmp/php_sessions \
    && rm -rf /var/www/html/docker

# Render sets PORT dynamically (default 10000)
ENV PORT=10000
EXPOSE 10000

CMD ["/usr/local/bin/start.sh"]
