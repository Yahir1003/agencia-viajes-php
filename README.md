# Plataforma Web para Agencia de Viajes

Aplicación web desarrollada en **PHP**, **HTML5**, **CSS3** y **JSON** diseñada para gestionar las operaciones principales de una agencia de viajes, incluyendo autenticación de usuarios, catálogo de destinos, paquetes turísticos, promociones y procesamiento de compras.

---

## Características Principales

* **Gestión de Usuarios y Sesiones:** Registro de nuevos clientes (`registrar.php`), inicio de sesión (`login.php`) y cierre de sesión seguro (`logout.php`).
* **Catálogo Turístico:** Secciones dedicadas para explorar destinos (`destinos.html`), paquetes vacacionales (`paquetes.html`) y ofertas vigentes (`promociones.html`).
* **Proceso de Compra:** Selección de métodos de pago (`tipo de pago.html`) y procesamiento de reservaciones en el servidor (`procesar_compra.php`).
* **Información Institucional y Contacto:** Secciones informativas sobre la agencia (`nosotros.html`) y formulario/canales de atención (`contactos.html`).

---

## Tecnologías Utilizadas

* **Backend:** PHP (PDO / Conexión a base de datos)
* **Frontend:** HTML5, CSS3
* **Datos y Configuración:** JSON
* **Entorno de Desarrollo:** XAMPP (Apache / MySQL), Visual Studio Code

---

## Estructura del Proyecto

```text
viajes/
├── images/               # Recursos gráficos y fotografías de destinos
├── agencia_viajes.php    # Módulo principal de la agencia
├── conexion.php          # Configuración de conexión a la base de datos
├── contactos.html        # Página de contacto
├── destinos.html         # Catálogo de destinos turísticos
├── index.php             # Página de inicio
├── login.php             # Inicio de sesión de usuarios
├── logout.php            # Cierre de sesión
├── nosotros.html         # Información sobre la empresa
├── paquetes.html         # Paquetes turísticos disponibles
├── procesar_compra.php   # Lógica de procesamiento de compras/reservas
├── promociones.html      # Ofertas y descuentos
├── registrar.php         # Registro de nuevos usuarios
├── style.css             # Hoja de estilos principal
└── tipo de pago.html     # Selección de métodos de pago
