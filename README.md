# Impacto Social – Plataforma de Servicio Social

Plataforma web para dar visibilidad y seguimiento a proyectos sociales alineados con los **Objetivos de Desarrollo Sostenible (ODS)**. Se desarrolló en un equipo de 4 personas como proyecto de **Servicio Social** (2025–2026), con avances presentados al socio formador y ajustes según su retroalimentación.

**Stack:** PHP 8 · MySQL · PDO · JavaScript (vanilla) · HTML · CSS · Chart.js

## Funcionalidades

- **Sitio público:** métricas globales, proyectos por ODS, líderes sociales, testimonios e historias de impacto.
- **Vista de proyecto:** detalle, timeline de actividades y galería multimedia.
- **Resultados:** tableros con gráficas de crecimiento, distribución por área y métricas mensuales.
- **Panel de gestión por rol:** proyectos, actividades, métricas, horas de servicio, testimonios, calendario, revisión de propuestas y proyectos descartados.
- **Perfil de usuario** con foto e información personal.
- **Subida de fotos, videos y documentos** a los proyectos.
- **Instalador** (`install.php`) que crea la base de datos, 15 tablas y datos de ejemplo.

## Roles y permisos

Los permisos se validan **en el servidor**: cada página y endpoint de la API revisa la sesión PHP con `requireLogin()` y `hasRole()`.

| Rol          | Puede                                                                                       |
|--------------|---------------------------------------------------------------------------------------------|
| `usuario`    | Ver los proyectos en los que está inscrito, su timeline y el calendario                      |
| `admin`      | Lo anterior + crear y editar proyectos, publicar actividades, registrar métricas, subir multimedia, gestionar horas de servicio y testimonios |
| `superadmin` | Lo anterior + eliminar y restaurar proyectos, aprobar propuestas y gestionar usuarios y roles |

Las contraseñas se guardan con `password_hash` (bcrypt) y todas las consultas usan sentencias preparadas de PDO.

## Estructura

```
index.php, login.php, panel.php,      Páginas
proyecto.php, resultados.php, perfil.php
api/        Endpoints JSON: auth, projects, activities, metrics, hours, testimonials, users
config/     Conexión PDO, sesión y helpers de roles
includes/   Encabezado y pie de página
css/ js/    Estilos e interacción del frontend
images/     Recursos de la interfaz
uploads/    Archivos que suben los usuarios (no se versionan)
install.php Instalador de la base de datos
```

## Cómo ejecutarlo (XAMPP)

1. Clona o copia el proyecto dentro de `htdocs/`.
2. Abre `http://localhost/<carpeta>/install.php`, escribe tus datos de MySQL y da clic en **Instalar Ahora**.
3. Entra a `http://localhost/<carpeta>/` con una de las cuentas de demostración:

| Rol         | Correo                   | Contraseña |
|-------------|--------------------------|------------|
| Usuario     | `usuario@impacto.org`    | `user123`  |
| Admin       | `admin@impacto.org`      | `admin123` |
| Super Admin | `superadmin@impacto.org` | `admin123` |

> Fuera de un entorno local, cambia estas contraseñas y elimina `install.php` después de instalar.
