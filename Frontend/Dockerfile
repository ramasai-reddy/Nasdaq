FROM php:8.3-apache

# Enable apache rewrite (optional but common)
RUN a2enmod rewrite

# Serve from /var/www/html (apache default)
WORKDIR /var/www/html

# Copy your PHP app
COPY public/ /var/www/html/

# Copy CSV data where PHP code expects it (../data from public)
COPY data/ /var/www/data/

# (Optional) If you reference "../data/..." in PHP, this matches that structure:
# /var/www/html (public files)
# /var/www/data (csv files)