# Gunakan image PHP dengan Apache
FROM php:8.2-apache

# Copy semua file project ke dalam container
COPY . /var/www/html/

# Pastikan permission-nya benar
RUN chown -R www-data:www-data /var/www/html

# Expose port 80
EXPOSE 80
