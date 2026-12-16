# Annabellica 🎟️

Sistema para **generar boletos con código QR** y **validarlos en la entrada** de un evento.
Lo desarrollé y usé en **Annabellica**, una serie de fiestas de Halloween que organicé con
amigos. El sistema se usó en eventos reales para emitir los boletos y controlar el acceso
en la puerta.

<p align="center">
  <img src="docs/boleto-ejemplo.jpg" alt="Boleto de ejemplo generado por el sistema" width="280">
</p>

## En números

Datos reales de **Annabellica IV** (30 de octubre de 2026):

- **900 boletos de preventa** generados con el sistema y distribuidos a **6 vendedores**
  mediante carpetas de Google Drive (150 a cada uno).
- **730 boletos entregados** a asistentes, entre ventas, promociones y cortesías.
- **647 accesos validados** con QR en la entrada (el **89 %** de los boletos entregados),
  en unas **3 horas**.
- Hora pico: **279 validaciones** entre las 11 PM y las 12 AM (unas 4–5 por minuto).
- Cada boleto solo se pudo usar una vez: el sistema rechazaba los repetidos y mostraba a
  qué hora se había usado.

### El sistema en el evento

<p align="center">
  <img src="docs/demo-evento.gif" alt="Validación de boletos en la entrada de Annabellica IV" width="300">
</p>

## ¿Qué hace?

1. **Genera boletos únicos**: registra cada boleto en la base de datos con un código
   aleatorio y crea su código QR.
2. **Crea el boleto visual**: inserta cada QR en la plantilla gráfica del evento y produce
   una imagen lista para enviar por WhatsApp o imprimir.
3. **Valida en la entrada**: al escanear el QR se abre `validar.php`, que comprueba el
   boleto en la base de datos y lo marca como usado. Si alguien intenta entrar de nuevo con
   el mismo boleto (o una captura de pantalla), el sistema lo rechaza y muestra a qué hora
   se usó.
4. **Muestra estadísticas en vivo**: `stats.php` muestra cuántas personas han entrado, el
   porcentaje de asistencia y el rendimiento de cada vendedor. Se actualiza sola cada 30 segundos.

### Pantallas de validación

![Validación: acceso válido, boleto ya usado y boleto inválido](docs/validacion.png)

### Panel de estadísticas

![Panel de estadísticas del evento](docs/stats.png)

## Tecnologías

- **PHP 8** con **MySQL / MariaDB** (extensión `mysqli` con sentencias preparadas)
- **[endroid/qr-code](https://github.com/endroid/qr-code)** para generar los QR, instalado con **Composer**
- **GD** para componer el QR sobre la plantilla del boleto
- **XAMPP** (Apache + MariaDB + phpMyAdmin) como servidor local durante los eventos

## Cómo funciona

```
generar_boletos.php ──► BD: boletos (id, codigo_qr)  +  qrcodes/<id>.png
                                         │
crear_boletos_visuales.php ──► plantilla.png + QR ──► boletos/<id>.jpg ──► se envía al cliente
                                         │
   Staff escanea el QR en la entrada ──► validar.php?id=<codigo_qr>
                                         │
                ┌────────────────────────┼─────────────────────────┐
           No existe                No escaneado                Ya escaneado
        BOLETO INVÁLIDO       ACCESO VÁLIDO (se marca)     ACCESO DENEGADO (+ hora)
```

- El **número** del boleto (`id`) es el que aparece en estadísticas; el **código QR** es una
  cadena aleatoria única (`uniqid()` + `random_bytes()`), así que no se puede adivinar el
  código de otro boleto a partir de su número.
- Todas las consultas que reciben datos del QR usan **sentencias preparadas** para evitar
  inyección SQL, y `validar.php` escapa con `htmlspecialchars` todo lo que muestra en pantalla.

## Estructura del proyecto

| Archivo | Descripción |
|---|---|
| `config.php` | Datos de conexión a la base de datos |
| `schema.sql` | Estructura de la base de datos (tablas `boletos` y `vendedores`) |
| `generar_boletos.php` | Registra los boletos y genera sus QR en `qrcodes/` |
| `crear_boletos_visuales.php` | Inserta los QR en `plantilla.png` y guarda los boletos en `boletos/` |
| `validar.php` | Página que se abre al escanear un QR en la entrada |
| `stats.php` | Panel de estadísticas del evento |
| `plantilla.png` | Diseño del boleto (1080×1920) |

## Instalación (XAMPP)

Así se usó en los eventos:

1. Instala [XAMPP](https://www.apachefriends.org/) y [Composer](https://getcomposer.org/).
2. Clona el repositorio dentro de `htdocs`, con el nombre `annabellica`:
   ```bash
   cd C:/xampp/htdocs
   git clone https://github.com/Rommel-Duarte/Annabellica3 annabellica
   cd annabellica
   composer install
   ```
3. Inicia **Apache** y **MySQL** desde el panel de XAMPP.
4. Crea la base de datos: en phpMyAdmin (`http://localhost/phpmyadmin`) entra a
   **Importar** y selecciona `schema.sql`.
5. Si tu MySQL tiene otro usuario o contraseña, ajústalos en `config.php`.
6. Verifica que la extensión **GD** esté activa (en `php.ini`, `extension=gd`).

## Uso

1. **Generar boletos**: en `generar_boletos.php` ajusta `$cantidad_boletos` y la URL que se
   guarda en cada QR. Después abre `http://localhost/annabellica/generar_boletos.php`.
2. **Crear los boletos visuales**: abre `http://localhost/annabellica/crear_boletos_visuales.php`.
   Las imágenes quedan en `boletos/`. La posición y el tamaño del QR sobre la plantilla
   se ajustan con `$posicion_x`, `$posicion_y` y `$qr_size`.
3. **Asignar vendedores** (opcional): en phpMyAdmin agrega los vendedores a la tabla
   `vendedores` y pon su `id` en la columna `vendedor_id` de los boletos que vendió cada uno.
4. **Día del evento**: el staff escanea el QR de cada asistente y ve en pantalla si puede
   pasar. Las estadísticas se consultan en `http://localhost/annabellica/stats.php`.

> En los eventos, la validación se hizo con la **webcam de la laptop** y un escáner de QR en
> el navegador: al leer el código se abre `validar.php` en `localhost` y aparece la pantalla
> verde o roja. Para escanear desde un celular, la URL del QR tendría que apuntar a la IP de
> la computadora en la red local (por ejemplo `http://192.168.1.50/annabellica/validar.php`).

## Alternativa: Docker

El proyecto se usó con XAMPP, pero también podría ejecutarse con **Docker** sin instalar
XAMPP: un contenedor con la imagen oficial `php:8-apache` (con las extensiones `mysqli` y
`gd`) y otro con `mariadb`, que cargue `schema.sql` al iniciar. En `config.php` solo habría
que cambiar `$dbHost` por el nombre del servicio de la base de datos.
