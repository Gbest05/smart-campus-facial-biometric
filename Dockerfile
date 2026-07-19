# Dockerfile for PHP MVC Web Application
FROM php:8.2-apache

# Install SQLite dependencies and build libraries
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_sqlite

# Enable Apache Mod Rewrite for clean routes (.htaccess)
RUN a2enmod rewrite

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . .

# Adjust folder ownership for writing sqlite databases and uploads
RUN chown -R www-data:www-data /var/www/html/database \
    && chown -R www-data:www-data /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html/public/uploads \
    && chown -R www-data:www-data /var/www/html/public/face_images

# Expose port
EXPOSE 80

# Run Apache
CMD ["apache2-foreground"]
