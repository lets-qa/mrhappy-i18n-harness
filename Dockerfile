# syntax=docker/dockerfile:1
FROM php:8.2-apache

# Enable Apache modules
RUN a2enmod rewrite headers

# Copy app
WORKDIR /var/www/html
COPY . /var/www/html

# Tighten file perms a bit
RUN chown -R www-data:www-data /var/www/html && \
    find /var/www/html -type d -exec chmod 755 {} \; && \
    find /var/www/html -type f -exec chmod 644 {} \;

EXPOSE 80
# No special entrypoint; rely on Apache default
