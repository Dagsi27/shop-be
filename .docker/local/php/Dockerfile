FROM php:8.2.7-fpm

# Install bash and necessary system dependencies
RUN apt-get update \
    && apt-get upgrade -y \
    && apt-get install -y \
        bash \
        nano \
        libpng-dev \
        libonig-dev \
        libxml2-dev \
        curl \
        zlib1g-dev \
        libzip-dev

# Install PHP extensions
RUN docker-php-ext-install bcmath exif gd mbstring pcntl pdo_mysql sockets opcache zip mysqli

# Install Composer
RUN curl -sSk https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Install Symfony
RUN curl -sS https://get.symfony.com/cli/installer | bash
RUN mv /root/.symfony5/bin/symfony /usr/local/bin/symfony

# Install PHP extensions installer
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

#COPY entrypoint.sh /usr/local/bin/entrypoint.sh
#RUN chmod +x /usr/local/bin/entrypoint.sh

# Copy project files and set the working directory
COPY . /var/www
WORKDIR /var/www

#ENTRYPOINT ["entrypoint.sh"]

CMD ["php-fpm"]
