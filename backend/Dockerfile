FROM php:8.5-apache-bookworm
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends curl ca-certificates gnupg unixodbc-dev libzip-dev unzip git libonig-dev $PHPIZE_DEPS && curl -fsSL https://packages.microsoft.com/config/debian/12/packages-microsoft-prod.deb -o /tmp/ms.deb && dpkg -i /tmp/ms.deb && apt-get update && ACCEPT_EULA=Y apt-get install -y msodbcsql18 && docker-php-ext-install mbstring zip bcmath pcntl && pecl install sqlsrv pdo_sqlsrv && docker-php-ext-enable sqlsrv pdo_sqlsrv && a2enmod rewrite && rm -rf /var/lib/apt/lists/* /tmp/ms.deb
WORKDIR /var/www/html
COPY . .
RUN composer install --no-interaction --prefer-dist --optimize-autoloader && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache && chown -R www-data:www-data storage bootstrap/cache
COPY apache-c360.conf /etc/apache2/sites-available/000-default.conf
RUN touch /var/www/html/.env