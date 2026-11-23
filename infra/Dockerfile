FROM php:8.2-apache

# Cài extensions
RUN docker-php-ext-install pdo pdo_mysql

# Bật mod_rewrite
RUN a2enmod rewrite

# Cấu hình DocumentRoot trỏ về services/api-gateway/public
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/services/api-gateway/public|g' /etc/apache2/sites-available/000-default.conf

# Cho phép .htaccess override và FollowSymLinks (cần cho symlink uploads)
RUN sed -i 's|<Directory /var/www/>|<Directory /var/www/html/services/api-gateway/public/>|g' /etc/apache2/apache2.conf; \
    sed -i 's|AllowOverride None|AllowOverride All|g' /etc/apache2/apache2.conf; \
    sed -i 's|Options Indexes FollowSymLinks|Options Indexes FollowSymLinks|g' /etc/apache2/apache2.conf

# Thêm cấu hình alias và directory riêng
RUN echo "\n\
<VirtualHost *:80>\n\
    DocumentRoot /var/www/html/services/api-gateway/public\n\
    ServerName localhost\n\
\n\
    # Alias cho uploads (storage/uploads)\n\
    Alias /uploads /var/www/html/storage/uploads\n\
    <Directory /var/www/html/storage/uploads>\n\
        Options Indexes FollowSymLinks\n\
        AllowOverride None\n\
        Require all granted\n\
    </Directory>\n\
\n\
    # Alias cho assets tĩnh\n\
    Alias /home_style.css /var/www/html/frontend/assets/home_style.css\n\
    Alias /home_script.js /var/www/html/frontend/assets/home_script.js\n\
    Alias /logo.png /var/www/html/frontend/assets/logo.png\n\
\n\
    <Directory /var/www/html/services/api-gateway/public>\n\
        Options Indexes FollowSymLinks\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
\n\
    <Directory /var/www/html>\n\
        Options Indexes FollowSymLinks\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
</VirtualHost>" > /etc/apache2/sites-available/000-default.conf

# Quyền ghi cho storage/uploads và libs
RUN mkdir -p /var/www/html/storage/uploads /var/www/html/libs/common-lib \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/libs \
    || true
