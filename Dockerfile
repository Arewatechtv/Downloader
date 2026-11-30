FROM php:8.3-apache

# ffmpeg + yt-dlp
RUN apt-get update \
 && apt-get install -y --no-install-recommends ffmpeg python3 python3-pip ca-certificates \
 && pip3 install --no-cache-dir -U yt-dlp --break-system-packages \
 && rm -rf /var/lib/apt/lists/*

# Allow .htaccess + bigger limits for long downloads
RUN sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
 && printf "max_execution_time=900\nmemory_limit=256M\noutput_buffering=Off\n" > /usr/local/etc/php/conf.d/app.ini

COPY . /var/www/html/
RUN mkdir -p /var/www/html/tmp && chown -R www-data:www-data /var/www/html/tmp

# Render (and similar hosts) give the port in $PORT
ENV PORT=10000
EXPOSE 10000
CMD sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf \
 && sed -i "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf \
 && apache2-foreground
