# AI-Powered Journal Article Generator - Dockerfile
# Multi-stage build for production-ready container

# Stage 1: Build stage
FROM php:8.2-apache AS builder

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        zip \
        curl \
        json \
        mbstring \
        openssl \
        pdo_mysql \
        mysqli

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy composer files
COPY composer.json composer.lock ./

# Install PHP dependencies
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Stage 2: Production stage
FROM php:8.2-apache AS production

# Install production dependencies
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        zip \
        curl \
        json \
        mbstring \
        openssl \
        pdo_mysql \
        mysqli

# Enable Apache modules
RUN a2enmod rewrite headers

# Set Apache configuration
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Create application user
RUN useradd -m -u 1000 appuser && \
    usermod -a -G www-data appuser

# Set working directory
WORKDIR /var/www/html

# Copy application files from builder
COPY --from=builder /var/www/html/vendor ./vendor

# Copy application source code
COPY . .

# Create necessary directories
RUN mkdir -p logs downloads cache uploads && \
    chown -R appuser:www-data logs downloads cache uploads && \
    chmod -R 755 logs downloads cache uploads

# Set proper permissions
RUN chown -R appuser:www-data /var/www/html && \
    chmod -R 755 /var/www/html

# Create Apache virtual host configuration
RUN echo '<VirtualHost *:80>\n\
    DocumentRoot /var/www/html\n\
    ServerName localhost\n\
    <Directory /var/www/html>\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
    ErrorLog ${APACHE_LOG_DIR}/error.log\n\
    CustomLog ${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>' > /etc/apache2/sites-available/000-default.conf

# Copy custom PHP configuration
RUN echo "memory_limit = 512M\n\
max_execution_time = 300\n\
upload_max_filesize = 10M\n\
post_max_size = 12M\n\
max_input_vars = 3000\n\
date.timezone = Asia/Jakarta" > /usr/local/etc/php/conf.d/custom.ini

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=40s --retries=3 \
    CMD curl -f http://localhost/ || exit 1

# Switch to application user
USER appuser

# Expose port
EXPOSE 80

# Start Apache
CMD ["apache2-foreground"]

# Stage 3: Development stage (optional)
FROM production AS development

# Switch back to root for development tools
USER root

# Install development dependencies
RUN apt-get update && apt-get install -y \
    vim \
    nano \
    htop \
    && rm -rf /var/lib/apt/lists/*

# Install Xdebug for debugging
RUN pecl install xdebug && \
    docker-php-ext-enable xdebug

# Configure Xdebug
RUN echo "xdebug.mode=debug\n\
xdebug.client_host=host.docker.internal\n\
xdebug.start_with_request=yes\n\
xdebug.log=/var/log/xdebug.log" > /usr/local/etc/php/conf.d/xdebug.ini

# Switch back to application user
USER appuser

# Labels
LABEL maintainer="AI Journal Generator Team" \
      version="1.0.0" \
      description="AI-Powered Journal Article Generator with Gemini AI integration" \
      org.opencontainers.image.title="AI Journal Generator" \
      org.opencontainers.image.description="Generate high-quality academic articles using AI" \
      org.opencontainers.image.version="1.0.0" \
      org.opencontainers.image.authors="AI Journal Generator Team" \
      org.opencontainers.image.url="https://github.com/yourusername/ai-journal-generator" \
      org.opencontainers.image.source="https://github.com/yourusername/ai-journal-generator" \
      org.opencontainers.image.licenses="MIT"