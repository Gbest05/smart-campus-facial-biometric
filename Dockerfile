# Dockerfile for PHP MVC Web Application
FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    unzip \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo pdo_sqlite

RUN a2enmod rewrite

WORKDIR /var/www/html

COPY . .

# Create writable directories
RUN mkdir -p \
    database \
    logs \
    public/uploads \
    public/face_images

# Set permissions
RUN chown -R www-data:www-data database logs public/uploads public/face_images

EXPOSE 80

CMD ["apache2-foreground"]
