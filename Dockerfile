# ==============================================================================
# Department of Provincial Treasury - North Western Province
# Production Dockerfile (PHP 8.2 + Apache)
# ==============================================================================

FROM php:8.2-apache

# Set maintainer and labels
LABEL maintainer="Department of Provincial Treasury NWP <webmaster@nw.gov.lk>"
LABEL description="Official Web Portal for Provincial Treasury - North Western Province"

# Install system dependencies & libraries required for PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libwebp-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Configure & Install PHP Extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mysqli \
        gd \
        intl \
        mbstring \
        zip \
        opcache

# Enable Apache Modules
RUN a2enmod rewrite headers expires deflate

# Copy PHP and Apache Production Configurations
COPY docker/php.ini $PHP_INI_DIR/conf.d/custom-php.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Set working directory
WORKDIR /var/www/html

# Copy application source code
COPY . /var/www/html/

# Ensure proper file permissions for www-data
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/assets/downloads \
    && rm -f /var/www/html/treasury.zip

# Healthcheck to verify the web server is answering HTTP requests
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -f http://localhost/ || exit 1

# Expose standard HTTP port
EXPOSE 80

# Default Apache foreground execution command
CMD ["apache2-foreground"]
