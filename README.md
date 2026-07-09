# Stack de Desarrollo Local con Docker

> Entorno de desarrollo portable basado en Docker Compose para levantar múltiples proyectos Laravel/PHP en cualquier PC. Incluye **Nginx + PHP 8.4 + PHP 5.6 (legacy) + MySQL 5.7 + phpMyAdmin** con dominios `.test` locales.

![Docker](https://img.shields.io/badge/Docker-Compose-blue?logo=docker)
![PHP](https://img.shields.io/badge/PHP-8.4_%2F_5.6-777bb4?logo=php)
![MySQL](https://img.shields.io/badge/MySQL-5.7-orange?logo=mysql)
![Nginx](https://img.shields.io/badge/Nginx-alpine-009639?logo=nginx)
![SoftSisPro](https://img.shields.io/badge/by-SoftSisPro-purple)
![Internal](https://img.shields.io/badge/uso-interno-gray)

---

## 📋 Tabla de Contenidos

- [¿Qué es?](#-qué-es)
- [Requisitos](#-requisitos)
- [Servicios del stack](#-servicios-del-stack)
- [Montar en una PC nueva](#-montar-en-una-pc-nueva)
- [Uso: agregar un proyecto](#-uso-agregar-un-proyecto)
- [Bases de datos](#-bases-de-datos)
- [Puertos y accesos](#-puertos-y-accesos)
- [Configuración](#-configuración)
- [Comandos útiles](#-comandos-útiles)
- [Estructura del repositorio](#-estructura-del-repositorio)
- [Licencia](#licencia)
- [Contacto](#-contacto)

---

## 🧩 ¿Qué es?

`docker-env` es el **entorno de desarrollo local estándar de SoftSisPro By JGBS**. Con un solo `docker compose up` levanta toda la infraestructura necesaria para trabajar en varios proyectos Laravel/PHP a la vez, cada uno accesible por su propio dominio `.test`.

Resuelve el problema de reproducir el mismo entorno en cualquier máquina: el repositorio versiona **solo la configuración del entorno** (compose, Dockerfiles, Nginx, php.ini), no el código de los proyectos ni la data de las bases de datos. Así puedes clonarlo en cualquier PC, levantarlo y tener en minutos el mismo stack de desarrollo.

Incluye dos versiones de PHP en paralelo: **PHP 8.4** para proyectos modernos (Laravel 11 + Filament 3) y **PHP 5.6** para sistemas legacy, compartiendo la misma base de datos MySQL y el mismo Nginx.

---

## ✅ Requisitos

- **Docker** >= 20.x y **Docker Compose** v2 (`docker compose`)
- Puertos libres en la máquina: **80** (web), **3306** (MySQL), **8080** (phpMyAdmin)
- Permisos para editar `/etc/hosts` (para registrar los dominios `.test`)

---

## 🐳 Servicios del stack

| Servicio | Imagen / Build | Contenedor | Puerto | Descripción |
|----------|----------------|------------|--------|-------------|
| **nginx** | `nginx:alpine` | `nginx_dev` | `80` | Servidor web, enruta cada `.test` a su proyecto vía vhosts en `nginx/conf.d/` |
| **php** | build `./php` → `php:8.4-fpm` | `php_dev` | `9000` (interno) | PHP-FPM 8.4 con Composer. Extensiones: `pdo_mysql, mysqli, mbstring, exif, pcntl, bcmath, gd (jpeg/webp), zip, intl, calendar, opcache` |
| **php56** | build `./php56` → `php:5.6-fpm` | `php56_dev` | `9000` (interno) | PHP-FPM 5.6 para proyectos legacy. Extensiones: `mysql, mysqli, pdo_mysql, mbstring` |
| **mysql** | `mysql:5.7` | `mysql_dev` | `3306` | Base de datos. `lower_case_table_names=1`. La data vive en `./mysql` (ignorada por git) |
| **phpmyadmin** | `phpmyadmin/phpmyadmin` | `phpmyadmin_dev` | `8080` | Administrador web de MySQL |

Todos los servicios comparten la red `dev_network` (bridge), con *aliases* `.test` definidos en `docker-compose.yml`.

---

## 🚀 Montar en una PC nueva

```bash
# 1. Clonar el stack
git clone <URL-DEL-REPO> docker-env
cd docker-env

# 2. Levantar todo el entorno (construye las imágenes PHP la primera vez)
docker compose up -d --build

# 3. Verificar que los contenedores están arriba
docker compose ps
```

Con esto tienes Nginx, PHP 8.4, PHP 5.6, MySQL y phpMyAdmin corriendo. La carpeta `mysql/` se crea automáticamente (data vacía). Luego solo falta **colocar tus proyectos** en `php/src/` y **restaurar las bases de datos** que necesites (ver secciones siguientes).

> ⚠️ El código de los proyectos (`php/src/*`) y la data de MySQL (`mysql/`) **no están en este repositorio** por diseño. Cada proyecto tiene su propio repo y las BDs se restauran desde sus respaldos `.sql`.

---

## 🖥 Uso: agregar un proyecto

### 1️⃣ Colocar el proyecto en `src`
```bash
# Ubícalo en:
php/src/nombre-proyecto/
```

### 2️⃣ Crear el vhost de Nginx
```bash
cat > nginx/conf.d/nombre-proyecto.conf << 'EOF'
server {
    listen 80;
    server_name nombre-proyecto.test;
    root /var/www/html/nombre-proyecto/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass php:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

docker restart nginx_dev
```
> Para proyectos **legacy PHP 5.6**, cambia `fastcgi_pass php:9000;` por `fastcgi_pass php56:9000;`.

### 3️⃣ Registrar el dominio en `/etc/hosts`
```bash
echo "127.0.0.1 nombre-proyecto.test" | sudo tee -a /etc/hosts
```

### 4️⃣ Configurar el `.env` del proyecto
```env
APP_URL=http://nombre-proyecto.test

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=nombre_base_datos
DB_USERNAME=devuser
DB_PASSWORD=secret
```

### 5️⃣ Crear la base de datos e instalar dependencias
```bash
docker exec -it mysql_dev mysql -uroot -proot -e "CREATE DATABASE nombre_base_datos;"

docker exec -it php_dev bash -c "cd /var/www/html/nombre-proyecto && \
  composer install && \
  php artisan key:generate && \
  php artisan migrate --seed && \
  chmod -R 775 storage bootstrap/cache"
```

### 6️⃣ Abrir el proyecto
```
http://nombre-proyecto.test
```

---

## 🗄 Bases de datos

La data de MySQL (`./mysql`) **no se versiona** — es binaria, pesada y contiene certificados. Para llevar tus BDs a otra PC usa respaldos `.sql`:

```bash
# Respaldar una base de datos
docker exec mysql_dev mysqldump -uroot -proot nombre_bd > nombre_bd.sql

# Restaurar en otra PC
docker exec -i mysql_dev mysql -uroot -proot nombre_bd < nombre_bd.sql
```

**Credenciales por defecto (desarrollo):**

| Rol | Usuario | Contraseña |
|-----|---------|------------|
| root | `root` | `root` |
| app  | `devuser` | `secret` |

---

## 🔌 Puertos y accesos

| Acceso | URL / Puerto |
|--------|--------------|
| Proyectos web | `http://<proyecto>.test` (puerto 80) |
| phpMyAdmin | `http://localhost:8080` |
| MySQL (cliente externo) | `127.0.0.1:3306` |

---

## ⚙️ Configuración

- **`php/php.ini`** — límites y rendimiento de PHP 8.4: `memory_limit=512M`, `upload_max_filesize=64M`, `post_max_size=128M`, `max_execution_time=300`, `timezone=America/Bogota`, OPcache afinado.
- **`nginx/nginx.conf`** — `client_max_body_size=128M`, gzip activado, incluye todos los `conf.d/*.conf`.
- **`nginx/conf.d/`** — un `.conf` por proyecto (vhost). `default.conf` sirve como plantilla base.
- **`php/Dockerfile`** — incluye el helper `phpreset` (dentro de `php_dev`) que limpia y optimiza cachés de Laravel:
  ```bash
  docker exec -it php_dev phpreset
  ```

---

## 🛠 Comandos útiles

```bash
# Levantar / detener el stack
docker compose up -d
docker compose down

# Reconstruir imágenes PHP tras cambiar un Dockerfile
docker compose up -d --build

# Ver logs
docker compose logs -f nginx
docker compose logs -f php

# Entrar a un contenedor
docker exec -it php_dev bash        # PHP 8.4
docker exec -it php56_dev bash      # PHP 5.6
docker exec -it mysql_dev mysql -uroot -proot

# Reiniciar Nginx tras agregar un vhost
docker restart nginx_dev
```

---

## 📁 Estructura del repositorio

```
docker-env/
├── docker-compose.yml      # Definición de los 5 servicios
├── php/
│   ├── Dockerfile          # Imagen PHP 8.4-fpm + extensiones + Composer
│   ├── php.ini             # Configuración PHP personalizada
│   └── src/                # ← Proyectos (NO versionados; .gitkeep conserva la carpeta)
├── php56/
│   └── Dockerfile          # Imagen PHP 5.6-fpm (legacy)
├── nginx/
│   ├── nginx.conf          # Configuración global de Nginx
│   └── conf.d/             # Un vhost .conf por proyecto
├── mysql/                  # ← Data de MySQL (NO versionada; la crea Docker)
├── .gitignore
└── README.md
```

---

## Licencia

Este recurso es de **uso interno de SoftSisPro By JGBS**.

> **Recurso Interno — SoftSisPro By JGBS**
>
> Este entorno de desarrollo ha sido creado por **SoftSisPro By JGBS** para uso interno del equipo.
> No está disponible para distribución pública sin autorización expresa.

---

## 📬 Contacto

**SoftSisPro By JGBS** — Desarrollo de Software a la Medida

- 🌐 [softsispro.com](https://softsispro.com)
- 📧 softsispro@gmail.com
- 🇨🇴 Colombia

---

*Desarrollado por SoftSisPro By JGBS*
