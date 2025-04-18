# Use the official PHP image with Apache
FROM php:8.3-apache

# Set the ServerName to localhost
RUN echo "ServerName localhost" | tee -a /etc/apache2/apache2.conf

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Install necessary PHP extensions and utilities
RUN apt-get update && \
    apt-get install -y \
        libpq-dev \
        libsqlite3-dev \
        libaio1 \
        unzip \
        nano \
        curl \
        wget \
        gnupg \
        lsb-release \
        apt-transport-https && \
    docker-php-ext-install pdo pdo_mysql

# Install Node.js and npm
#RUN curl -sL https://deb.nodesource.com/setup_16.x | bash - && \

#    apt-get install -y nodejs


# Install Composer
RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" && \
    php -r "if (hash_file('sha384', 'composer-setup.php') === 'dac665fdc30fdd8ec78b38b9800061b4150413ff2e3b6f88543c636f7cd84f6db9189d43a81e5503cda447da73c7e5b6') { echo 'Installer verified'; } else { echo 'Installer corrupt'; unlink('composer-setup.php'); } echo PHP_EOL;" && \
    php composer-setup.php --install-dir=/usr/local/bin --filename=composer && \
    php -r "unlink('composer-setup.php');"

# Install Tailwind CSS
#RUN npm install -D tailwindcss

# Install PHPUnit
RUN wget -O phpunit https://phar.phpunit.de/phpunit-9.phar && \
    chmod +x phpunit && \
    mv phpunit /usr/local/bin/phpunit



# Install Xdebug for PHP debugging
RUN pecl install xdebug && \
    docker-php-ext-enable xdebug

# PHP Ini development configuration
RUN cp $PHP_INI_DIR/php.ini-development $PHP_INI_DIR/conf.d/php.ini

# Set up the working directory
WORKDIR /var/www/html

# Expose port 80 for Apache
EXPOSE 80

# Start Apache server
CMD ["apache2-foreground"]