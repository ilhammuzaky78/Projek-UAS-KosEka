FROM php:8.3-apache

# Install ekstensi PHP yang dibutuhkan KosEka (PDO MySQL & cURL sudah bawaan)
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite

WORKDIR /var/www/html
COPY . /var/www/html

# Pastikan folder uploads dapat ditulis oleh Apache
RUN mkdir -p /var/www/html/uploads/banner /var/www/html/uploads/kos /var/www/html/uploads/payment /var/www/html/uploads/profile \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

# Railway mengirim port dinamis lewat env PORT
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -i \"s/:80/:${PORT}/g\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
