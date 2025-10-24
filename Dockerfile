FROM php:8.2-fpm

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    libzip-dev \
    zip \
    unzip \
    # supervisor \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs

# Clear cache
RUN apt-get clean && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_pgsql mbstring exif pcntl bcmath gd zip

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Install pnpm globally
RUN npm install -g pnpm

# Set working directory
WORKDIR /var/www/html

# Copy composer files first for better caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --optimize-autoloader

# Copy package files for better caching
COPY package.json pnpm-lock.yaml ./
RUN pnpm install --frozen-lockfile

# Copy application files
COPY . .

# Complete composer installation
RUN composer dump-autoload --optimize

# Build assets
RUN pnpm run build

# Set permissions
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Create supervisor configuration for development
/*
RUN echo '[supervisord]\n\
nodaemon=true\n\
user=root\n\
logfile=/var/log/supervisor/supervisord.log\n\
pidfile=/var/run/supervisord.pid\n\
\n\
[program:laravel-server]\n\
process_name=%(program_name)s_%(process_num)02d\n\
command=php artisan serve --host=0.0.0.0 --port=8000\n\
directory=/var/www/html\n\
autostart=true\n\
autorestart=true\n\
user=www-data\n\
numprocs=1\n\
redirect_stderr=true\n\
stdout_logfile=/var/log/supervisor/laravel-server.log\n\
\n\
[program:laravel-queue]\n\
process_name=%(program_name)s_%(process_num)02d\n\
command=php artisan queue:work --sleep=3 --tries=3 --max-time=3600\n\
directory=/var/www/html\n\
autostart=true\n\
autorestart=true\n\
user=www-data\n\
numprocs=1\n\
redirect_stderr=true\n\
stdout_logfile=/var/log/supervisor/laravel-queue.log' > /etc/supervisor/conf.d/laravel.conf
*/

EXPOSE 9000 # Expose PHP-FPM port

CMD ["php-fpm"]