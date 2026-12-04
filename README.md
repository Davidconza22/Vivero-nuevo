<div align="center">

# 🌺 Vivero Bugambilias

**Sistema web de gestión para viveros**: plantas, insumos, producción, clientes, proveedores y compras en un solo lugar.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MariaDB%20%2F%20MySQL-10.4+-4479A1?logo=mysql&logoColor=white)
![XAMPP](https://img.shields.io/badge/XAMPP-servidor%20local-FB7A24?logo=xampp&logoColor=white)
![PHPMailer](https://img.shields.io/badge/PHPMailer-correo%20SMTP-2E7D32)
![JavaScript](https://img.shields.io/badge/JavaScript-vanilla-F7DF1E?logo=javascript&logoColor=black)

</div>

---

## ✨ Funcionalidades

| Módulo | Qué hace |
|---|---|
| 📊 **Dashboard** | Resumen general del vivero al iniciar sesión. |
| 🌿 **Plantas** | Catálogo de plantas por categoría y subcategoría, con imagen y nombre científico. |
| 🧪 **Insumos** | Sustratos, tierras, fertilizantes, abonos y materiales, con su clasificación. |
| 🌱 **Producción** | Ciclos de cultivo, lotes, traslados, pérdidas y seguimiento por etapas. |
| 👥 **Clientes** | Registro y administración de clientes. |
| 🚚 **Proveedores** | Proveedores con ubicación (provincia, cantón y parroquia de Ecuador) y tipo de abastecimiento. |
| 🧾 **Compras** | Compras a proveedores por tamaño de planta (pequeña, mediana, grande) e insumos. |
| 🔐 **Usuarios** | Roles (Administrador / Empleado), aprobación de cuentas y permisos por módulo. |
| 👤 **Perfil** | Datos personales, foto de perfil y contacto. |

### 🔑 Acceso y seguridad

- Inicio de sesión con **cédula** y contraseña.
- **Recuperación de contraseña por correo**: se envía un código de 5 dígitos que vence en **5 minutos**, sirve **una sola vez** y admite **5 intentos** como máximo.
- Contraseñas y códigos guardados con `password_hash` (nunca en texto plano).
- Protección **CSRF** en todos los formularios.
- Las cuentas nuevas quedan **pendientes** hasta que un administrador las apruebe.

---

## 🛠️ Requisitos

- [XAMPP](https://www.apachefriends.org/) con **Apache** y **MySQL/MariaDB**.
- PHP con las extensiones `pdo_mysql`, `openssl` y `mbstring` (vienen activas en XAMPP).
- Git.

---

## 🚀 Instalación

### 1. Clonar el proyecto

```bash
cd C:\xampp\htdocs
git clone https://github.com/Davidconza22/Vivero-nuevo.git
```

> ¿Ya tienes el proyecto? Solo actualízalo con `git pull`.

### 2. Encender XAMPP

Abre el **XAMPP Control Panel** y pulsa **Start** en **Apache** y **MySQL**.

### 3. Crear la base de datos

En **phpMyAdmin** (`http://localhost/phpmyadmin`) importa los archivos en este orden:

| # | Archivo |
|---|---|
| 1 | `database_vivero.txt` *(esquema base, crea `vivero_bugambilias`)* |
| 2 | `migracion_usuarios_roles.sql` |
| 3 | `migracion_nombres_apellidos_clientes.sql` |
| 4 | `migracion_aprobacion_usuarios.sql` |
| 5 | `migracion_perfil_usuario.sql` |
| 6 | `migracion_usuario_modulos.sql` |
| 7 | `migracion_recuperacion_contrasena.sql` |
| 8 | `migracion_catalogo_plantas.sql` |
| 9 | `migracion_insumos.sql` |
| 10 | `migracion_produccion.sql` |
| 11 | `migracion_proveedores_compras.sql` |

> 💡 `migracion_usuarios_cedula.sql` solo hace falta en bases antiguas que no tengan la columna `cedula`.
> Si el login muestra *"Falta actualizar la base de datos"*, ejecuta la migración que indique el mensaje.

La conexión se configura en `config/conexion.php` (por defecto: `localhost`, usuario `root`, sin contraseña).

### 4. Abrir el sistema

👉 **http://localhost/Vivero-nuevo/**

### 5. Crear el primer administrador

Si todavía no hay ningún administrador, entra a:

👉 **http://localhost/Vivero-nuevo/crear_admin.php**

---

## 📧 Correo de recuperación de contraseña

Los datos SMTP están en `config/correo.local.php`. Para usar otra cuenta de Gmail:

1. Activa la **verificación en dos pasos** en la cuenta de Google.
2. Crea una **contraseña de aplicación** en [myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords).
3. Pon el correo y esa contraseña en `config/correo.local.php` (usa `config/correo.local.example.php` como guía).

> ⚠️ Usa siempre una **contraseña de aplicación**, nunca la contraseña normal del correo.

---

## 📁 Estructura del proyecto

```
Vivero-nuevo/
├── index.php                # Login, registro y recuperación de contraseña
├── dashboard.php            # Panel principal
├── plantas.php / insumos.php / produccion.php / clientes.php
├── proveedores.php / compras.php / usuarios.php / perfil.php
├── *_api.php                # Endpoints JSON de cada módulo
├── config/                  # Conexión a la base de datos y correo SMTP
├── includes/                # Arranque, sesión, CSRF, menú y barra superior
├── controllers/ models/ views/   # Módulos de proveedores y compras
├── assets/                  # Imágenes, CSS, JS y datos de ubicaciones de Ecuador
├── uploads/                 # Fotos subidas por los usuarios
├── vendor/phpmailer/        # Librería para enviar correos
└── migracion_*.sql          # Actualizaciones de la base de datos
```

---

## 🩺 Problemas comunes

| Problema | Solución |
|---|---|
| *"No se pudo conectar con la base de datos"* | Enciende **MySQL** en XAMPP y revisa `config/conexion.php`. |
| *"Falta actualizar la base de datos…"* | Ejecuta en phpMyAdmin la migración que indica el mensaje. |
| *"El servicio de recuperación no está configurado"* | Completa `config/correo.local.php`. |
| No llega el código de recuperación | Revisa **Spam** y que el correo del usuario sea real. |
| Apache no arranca | El puerto 80 está ocupado (Skype, IIS…). Ciérralo o cambia el puerto en XAMPP. |

---

<div align="center">

Hecho con 💚 para **Vivero Bugambilias**

</div>
