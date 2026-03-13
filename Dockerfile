FROM php:8.0-apache

# Actualizacion de repositorios e instalacion de dependencias del sistema
# libpng-dev, libjpeg-dev y libfreetype6-dev son necesarias para la extension GD (PDFs e imagenes)
# libzip-dev y unzip son necesarias para la extension ZIP (Excel y Composer)
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    unzip \
    git \
    && rm -rf /var/lib/apt/lists/*

# Configuracion e instalacion de extensiones PHP
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd zip pdo pdo_mysql mysqli

# Habilitar el modulo rewrite de Apache para tu .htaccess
RUN a2enmod rewrite

# Instalacion de Composer copiando el binario desde la imagen oficial
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configurar el directorio de trabajo
WORKDIR /var/www/html