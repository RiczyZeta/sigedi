LÉEME
SIGEDI – Sistema web con asistente virtual de IA en WhatsApp
para la gestión de dispositivos e incidencias · I.E. INA 54 – Tambogrande
Dato	Detalle
Autor	Zeta Ojeda Riczy Joel
Carrera / universidad	Ingeniería de Sistemas · Universidad César Vallejo, sede Piura
Institución	I.E. INA 54 – Tambogrande, Piura (área de Cómputo/TI)
Tecnología	Laravel 12 (PHP 8.2+), MySQL, Bootstrap, Vite
Versión entregada	Sprints 1 al 6 · Noviembre de 2026
1. Contenido de la entrega
Elemento	Descripción
Base de datos	Archivo sigedi.sql: estructura y datos de la base de datos «sigedi» (MySQL).
Código fuente	Carpeta o archivo comprimido del proyecto Laravel. No incluye vendor, node_modules ni el archivo .env: se generan en los pasos de instalación.
Léeme	Este documento: credenciales e indicaciones para abrir el sistema.
2. Requisitos
•	Windows con Laragon Full instalado (incluye PHP 8.2 o superior, MySQL, Composer y Node.js).
•	Conexión a internet para descargar las dependencias (composer install y npm install).
•	Navegador web actualizado (Chrome, Edge o Firefox).
3. Pasos para abrir el sistema
1.	Abre Laragon y presiona Iniciar todo (deben quedar activos Apache y MySQL).
2.	Copia el código fuente a C:\laragon\www\sigedi (si está comprimido, descomprímelo ahí).
3.	Crea la base de datos: en Laragon abre Base de datos (HeidiSQL) o phpMyAdmin y crea una base llamada sigedi con cotejamiento utf8mb4_unicode_ci. También puedes hacerlo por terminal:
mysql -u root -e "CREATE DATABASE sigedi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
4.	Importa el archivo sigedi.sql dentro de la base «sigedi» (HeidiSQL: Archivo → Cargar archivo SQL → Ejecutar; phpMyAdmin: pestaña Importar). Por terminal:
mysql -u root sigedi < sigedi.sql
5.	Abre la terminal de Laragon, entra a la carpeta del proyecto y crea el archivo de configuración:
cd C:\laragon\www\sigedi
copy .env.example .env
6.	Edita el archivo .env y deja estos valores:
APP_NAME=SIGEDI
APP_LOCALE=es
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sigedi
DB_USERNAME=root
DB_PASSWORD=
7.	Instala las dependencias y genera la clave de la aplicación:
composer install
php artisan key:generate
npm install
npm run build
8.	Inicia el sistema:
php artisan serve
9.	Abre el navegador en http://127.0.0.1:8000 (o en http://sigedi.test si Laragon creó el dominio automáticamente) e ingresa con las credenciales de la sección 4.
Importante: si importaste sigedi.sql, NO ejecutes php artisan migrate:fresh, porque borraría los datos. Si prefieres no importar el archivo, puedes crear las tablas con los datos iniciales (usuarios y ambientes) ejecutando:
php artisan migrate:fresh --seed

4. Credenciales de acceso
************************************************
************************************************

Base de datos MySQL (Laragon, configuración por defecto):
************************************************
////////////////////////////////////////////////

Permisos por rol: el administrador accede a todos los módulos (usuarios, importación, asignación de técnicos y panel del asistente); el técnico gestiona dispositivos, incidencias y bitácora; el docente solo registra y consulta sus propias incidencias.
5. Asistente de WhatsApp (opcional)
El sistema web funciona completo sin conexión a WhatsApp. El asistente real requiere credenciales propias de WhatsApp Business Cloud API (Meta) y de Google Gemini, que por seguridad no se incluyen en esta entrega. Se colocan en el archivo .env:
WHATSAPP_TOKEN= · WHATSAPP_PHONE_NUMBER_ID= · WHATSAPP_VERIFY_TOKEN= · WHATSAPP_APP_SECRET= · GEMINI_API_KEY=
Para revisar el funcionamiento del asistente sin esas credenciales, se puede simular un mensaje de un usuario con número registrado:
php artisan whatsapp:simular 51987654321 "estado de PC-001"
La configuración paso a paso se explica en la carpeta docs del proyecto (CONFIGURAR_META_WHATSAPP.md y ASISTENTE_WHATSAPP.md).
6. Pruebas automáticas
El proyecto incluye pruebas automáticas de cada módulo. Para ejecutarlas:
php artisan test
7. Solución de problemas
Problema	Solución
Error «No application encryption key»	Ejecutar php artisan key:generate y luego php artisan config:clear.
Error de conexión a la base de datos	Verificar que MySQL esté iniciado en Laragon y que los datos DB_* del .env coincidan con la sección 4.
La página se ve sin estilos	Ejecutar npm install y npm run build.
Cambié el .env y no toma los cambios	Ejecutar php artisan config:clear y reiniciar php artisan serve.
El puerto 8000 está ocupado	Ejecutar php artisan serve --port=8080 y abrir http://127.0.0.1:8080.

