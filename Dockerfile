FROM php:8.2-apache

# Install ekstensi MySQL (PDO & mysqli)
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Aktifkan mod_rewrite agar .htaccess berjalan
RUN a2enmod rewrite

# Izinkan override konfigurasi .htaccess di folder web
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Salin semua file project ke root Apache
COPY . /var/www/html/

# Pastikan folder uploads punya izin tulis
RUN mkdir -p /var/www/html/uploads && chown -R www-data:www-data /var/www/html/uploads && chmod -R 775 /var/www/html/uploads

# Railway menggunakan port 8080/PORT secara dinamis
EXPOSE 80
