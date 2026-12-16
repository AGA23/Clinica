FROM alpine:3.23
RUN --mount=type=secret,id=ca,target=/etc/ssl/certs/ca-certificates.crt apk add --no-cache apache2 php84-apache2 php84-pdo_mysql php84-mysqli php84-iconv \
        php84-zip php84-openssl php84-mbstring php84-fileinfo php84-ctype php84-dom \
        php84-simplexml php84-xml php84-xmlwriter php84-xmlreader php84-gd php84-session \
        php84-phar php84-tokenizer php84-curl php84 php84-opcache unzip tzdata \
    && ln -sf /usr/bin/php84 /usr/local/bin/php \
    && sed -i 's/^#LoadModule rewrite_module/LoadModule rewrite_module/;s/^ErrorLog .*/ErrorLog \/proc\/self\/fd\/2/;s/^    CustomLog .*/    CustomLog \/proc\/self\/fd\/1 "%h %t %m %>s"/' /etc/apache2/httpd.conf \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n<Directory "/var/www/localhost/htdocs/clinica">\nAllowOverride All\n</Directory>\n' > /etc/apache2/conf.d/clinica.conf \
    && printf 'expose_php=Off\ndisplay_errors=Off\nlog_errors=On\ndate.timezone=America/Argentina/Buenos_Aires\n' > /etc/php84/conf.d/99-clinica.ini \
    && mkdir -p /run/apache2
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/localhost/htdocs/clinica
COPY composer.json composer.lock ./
RUN --mount=type=secret,id=ca,target=/etc/ssl/certs/ca-certificates.crt composer install --no-dev --no-scripts --prefer-dist --no-interaction
COPY . .
RUN chmod -R a+rX . && mkdir -p Vistas/img && chown apache:apache Vistas/img && httpd -t
EXPOSE 80
CMD ["httpd","-D","FOREGROUND"]
