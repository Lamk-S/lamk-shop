# LamkShop

Punto de venta e inventario para una tienda de ropa, calzado y accesorios deportivos.
Gestiona ventas, stock por talla, turnos de caja, compras y tesorería en una aplicación web Laravel.

![PHP](https://img.shields.io/badge/PHP-%5E8.2-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-7-646CFF?logo=vite&logoColor=white)
![MySQL](https://img.shields.io/badge/BD-MySQL-4479A1?logo=mysql&logoColor=white)
[![Licencia MIT](https://img.shields.io/badge/Licencia-MIT-green)](LICENSE)

> **Estado: en desarrollo.** Hay flujos que fallan y brechas de seguridad conocidas (ver [Problema, alcance y limitaciones](#problema-alcance-y-limitaciones)). No lo exponga a internet ni lo use con datos o dinero reales.

## Captura principal del POS

_Captura pendiente: se añadirá cuando esté implementado el rediseño de la interfaz (I-19)._

<!-- ![Pantalla de venta de LamkShop con el buscador de productos, el carrito y el resumen de totales](docs/images/pos-venta.png) -->

## Problema, alcance y limitaciones

### Problema

Una tienda deportiva vende el mismo producto en varias tallas y necesita saber qué stock queda, cuánto dinero debe haber en cada caja y de dónde salió cada movimiento. LamkShop reúne esas tareas en un solo sistema.

### Alcance

- **Incluye:** punto de venta, catálogo con variantes por talla, kardex, apertura y cierre de caja, compras, cuentas por pagar, tesorería, clientes, proveedores, usuarios y roles.
- **No incluye:** facturación electrónica ante SUNAT, devoluciones ni cambios de talla, varios almacenes o sucursales, pasarela de pagos, exportación de reportes ni operación sin conexión.
- Los comprobantes (ticket, boleta y factura) son **internos y sin validez tributaria**, aunque algunas etiquetas de la interfaz digan «electrónica».

### Limitaciones conocidas

Proceden de la revisión del código. La columna «Issue» remite al [roadmap](#roadmap).

| Área | Situación actual | Issue |
|---|---|---|
| Empresa e IGV | La configuración no se puede guardar; la pantalla de venta calcula con IGV fijo de 18 % | I-09 |
| Tesorería | Un depósito o retiro mal registrado no se anula: se corrige con el movimiento contrario | Sin issue |
| Despliegue | La consulta de DNI/RUC lee `env()` desde el controlador y falla con `php artisan config:cache` | I-17 |
| Inventario | El stock se puede sobrescribir desde los formularios sin registro en kardex | I-06 |
| Caja | El saldo inicial es libre | I-07 |
| Consultas y vistas | Un arqueo exacto aparece como faltante; la búsqueda del kardex falla; el listado de ventas muestra siempre «Efectivo» | I-11 |
| Catálogo | Eliminar un producto probablemente afecte las pantallas de venta y compra (inferido) | I-11 |
| Auditoría y privacidad | Solo se auditan ventas y compras; las altas rápidas escriben datos personales en los logs | I-13 |
| Flujo de venta | El bloqueo de doble envío solo existe en el navegador | I-14 |

## Funcionalidades

El estado se desprende del código; las anulaciones, el pago a proveedores, los depósitos y retiros, la validación de montos, los permisos por rol, el límite de intentos de acceso y la protección web tienen además pruebas automatizadas. Las capturas se añadirán tras el rediseño.

### Punto de venta — parcial

- Búsqueda y lectura por código de variante o de producto.
- Pagos en efectivo, tarjeta, transferencia, Yape o Plin, combinables. Se registran como método de pago; no hay integración con esos servicios.
- Vuelto cuando hay un único pago en efectivo.
- Validación de stock en el servidor para evitar sobreventa.
- El servidor compara el precio con el catálogo y limita el descuento por línea: 10 % para vendedor y cajero; el administrador, hasta el importe de la línea.
- La factura exige un cliente con RUC. Se opera solo en soles (PEN).
- Alta rápida de clientes y consulta opcional de DNI/RUC mediante ApiPeru.
- Ticket imprimible de 80 mm con correlativo por serie.
- Anulación con motivo obligatorio: repone stock y devuelve el dinero. Con el turno abierto solo anulan su dueño o el administrador; con el turno cerrado, el efectivo sale de tesorería.
- Escáner remoto: `POST /api/scanner/push` envía el código a las pantallas de venta abiertas mediante Reverb. Exige la cabecera `X-Scanner-Token` y admite hasta 120 peticiones por minuto.

<!-- <img src="docs/images/venta-ticket.png" alt="Ticket de venta de 80 mm con detalle, totales y pagos" width="320"> -->

### Caja — parcial

- Una sesión abierta por caja y por usuario.
- Movimientos manuales, saldo esperado, arqueo al cierre y traslado del excedente sobre el fondo fijo a tesorería.
- Solo el dueño del turno o el administrador pueden cerrarlo.

<!-- <img src="docs/images/caja-sesion.png" alt="Detalle de una sesión de caja abierta con sus movimientos y saldo esperado" width="420"> -->

### Catálogo e inventario — parcial

- Productos con marca, categorías, imagen y variantes por talla; categorías, marcas y tallas.
- Kardex de ventas y compras.
- Costo promedio ponderado al registrar compras.

<!-- <img src="docs/images/inventario-variantes.png" alt="Listado de variantes con SKU, talla y stock" width="420"> -->

<!-- <img src="docs/images/kardex.png" alt="Kardex con entradas, salidas y saldo por variante" width="420"> -->

### Compras, proveedores y tesorería — parcial

- Registro de compras con ingreso de stock, pagos y egreso de tesorería. Los pagos no pueden superar el total.
- Anulación de compras: retira el stock y devuelve a tesorería lo pagado; se rechaza si la mercadería ya se vendió.
- Cuentas de efectivo y banco con historial de movimientos.
- Depósitos y retiros manuales con motivo y número de operación opcional. Los registra el administrador; no se puede retirar más del saldo ni registrar dos veces el mismo envío.
- Cuentas por pagar: abonos parciales o totales, desde el listado o desde la compra. Los registra quien gestiona tesorería (el administrador) y requieren saldo suficiente.

<!-- <img src="docs/images/compras-listado.png" alt="Listado de compras registradas con proveedor, total y estado de pago" width="420"> -->

### Administración — parcial

- Usuarios, 4 roles y 23 permisos (spatie/laravel-permission); el menú muestra a cada rol solo lo que puede abrir.
- Solo el administrador puede eliminar definitivamente clientes y proveedores (sin botón en la interfaz).
- Auditoría de creación de ventas y compras.
- Límite de intentos de acceso: 5 fallos con el mismo correo desde una IP, o 20 desde una IP, la bloquean durante un minuto.
- Panel con indicadores; el umbral de stock bajo está fijado en 10.
- Atajos F2 (nueva venta), F3 (kardex) y F4 (sesiones de caja), inactivos mientras el cursor está en un campo de texto.

<!-- <img src="docs/images/panel.png" alt="Panel principal con indicadores de ventas y stock" width="420"> -->

<!-- <img src="docs/images/roles-permisos.png" alt="Edición de un rol con su lista de permisos" width="420"> -->

| Rol | Acceso principal |
|---|---|
| `administrador` | Todos los permisos |
| `vendedor` | Ventas, clientes, caja y consulta de productos |
| `cajero` | Lo del vendedor y anulación de ventas |
| `encargado_almacen` | Catálogo, proveedores, compras y kardex |

## Decisiones técnicas y compromisos

| Decisión | Beneficio | Compromiso |
|---|---|---|
| Monolito Laravel con vistas Blade | Una sola aplicación que instalar y depurar | La lógica de interfaz creció en scripts dentro de las vistas |
| Reglas de negocio en servicios | Venta, compra y caja quedan localizadas | Parte de la lógica sigue en controladores |
| Transacciones con `lockForUpdate` | Protege stock y correlativos entre cajas | No hay pruebas concurrentes ni reintento ante interbloqueos |
| Importes en `decimal(12,2)` | Almacenamiento exacto | Varios cálculos en PHP y JavaScript usan punto flotante |
| Copia de datos en los detalles | El historial no cambia al editar el catálogo | Duplica información |
| Reverb para el escáner remoto | Envía lecturas a la caja sin recargar | Requiere un proceso adicional; si no responde, el escáner devuelve error; el canal es público |
| Librerías de interfaz por CDN | Menos configuración de compilación | Depende de internet y de terceros |

### Separación de responsabilidades y SOLID

| Principio | Aplicación verificable | Evidencia | Límite o compromiso |
|---|---|---|---|
| Separación de responsabilidades | Rutas, Form Requests, servicios, modelos y vistas | `app/Services`, `app/Http/Requests` | Controladores de producto y movimientos concentran reglas |
| Responsabilidad única | Un servicio por dominio | 8 clases en `app/Services` | Algunos controladores validan, calculan y persisten |
| Abierto/cerrado | Enums para estados y métodos de pago | `app/Enums` | Un método nuevo obliga a editar condicionales |
| Sustitución de Liskov | No hay jerarquías propias | `app/` | No aplica hoy |
| Segregación de interfaces | No hay interfaces propias | `app/` | No se añaden sin un segundo implementador |
| Inversión de dependencias | Servicios inyectados por constructor | `VentaController`, `CompraController` | Se depende de clases concretas; ApiPeru se llama desde su controlador |

## Arquitectura, flujo de venta y modelo de datos

### Arquitectura

```mermaid
flowchart LR
    NAV["Navegador<br/>Blade, jQuery, Bootstrap"] --> RUT["Rutas web<br/>auth y permisos"]
    RUT --> CTR["Controladores y<br/>Form Requests"]
    CTR --> SRV["Servicios"]
    SRV --> ORM["Modelos Eloquent"]
    CTR --> ORM
    ORM --> DB[("MySQL")]
    CTR --> EXT["ApiPeru<br/>consulta DNI/RUC"]
    SCN["Lector externo"] -->|"X-Scanner-Token"| API["POST /api/scanner/push"]
    API --> EVT["Evento BarcodeScanned"]
    EVT --> REV["Reverb"]
    REV --> NAV
```

### Flujo de venta

```mermaid
sequenceDiagram
    actor C as Cajero
    participant P as Pantalla de venta
    participant V as VentaController
    participant S as VentaService
    participant D as Base de datos
    C->>P: Agrega productos y pagos
    P->>V: POST de la venta
    V->>S: Datos validados por StoreVentaRequest
    S->>D: Inicia transacción
    S->>D: Bloquea sesión de caja, cliente y comprobante
    S->>D: Bloquea variantes y valida stock
    S->>S: Calcula totales y valida pagos
    S->>D: Guarda venta, detalle y kardex, descuenta stock
    S->>D: Guarda pagos y movimientos de caja o tesorería
    S->>D: Actualiza saldo esperado y auditoría
    S->>D: Confirma transacción
    S-->>V: Venta registrada
    V-->>P: Respuesta al cajero
```

Los precios de venta **incluyen IGV**; los costos de compra **no lo incluyen** y el impuesto se suma.

### Modelo de datos resumido

```mermaid
erDiagram
    documentos ||--o{ personas : identifica
    personas ||--o| clientes : es
    personas ||--o| proveedores : es
    marcas |o--o{ productos : agrupa
    productos }o--o{ categorias : clasifica
    productos ||--o{ producto_variantes : tiene
    tallas ||--o{ producto_variantes : define
    cajas ||--o{ sesiones_caja : abre
    sesiones_caja ||--o{ movimientos_caja : registra
    sesiones_caja ||--o{ ventas : contiene
    clientes |o--o{ ventas : realiza
    ventas ||--o{ producto_venta : detalla
    ventas ||--o{ pagos_venta : cobra
    producto_variantes ||--o{ producto_venta : vendida
    proveedores |o--o{ compras : suministra
    compras ||--o{ compra_producto : detalla
    producto_variantes ||--o{ compra_producto : comprada
    compras ||--o| cuentas_por_pagar : genera
    compras ||--o{ pagos_compra : paga
    producto_variantes ||--o{ kardex : traza
    tesorerias ||--o{ movimientos_tesoreria : registra
```

También existen `users`, las tablas de roles y permisos, `comprobantes`, `empresa_configuracion` y `auditoria_operaciones`.

### Seguridad, privacidad, usuario y compatibilidad

| Principio | Aplicación verificable | Evidencia | Límite o compromiso |
|---|---|---|---|
| Seguridad desde el inicio | CSRF, contraseñas con hash, regeneración de sesión, permisos, límite de intentos de acceso, clave para el escáner y verificación TLS | `LoginController`, `routes/web.php`, `VerificarTokenEscaner` | Canal de difusión público; tras un proxy sin configurar, todos los equipos comparten el límite por IP |
| Integridad de datos | Claves foráneas, restricciones únicas y bloqueos | `database/migrations`, `app/Services` | El stock editable rompe la trazabilidad |
| Privacidad | Escape de salida por defecto en Blade | `resources/views` | Datos personales en logs y nombres enviados a ui-avatars |
| Enfoque en el usuario | Escáner, pagos combinados, atajos e interfaz en español | `resources/views/venta`, `resources/js` | Accesibilidad y uso en tableta sin verificar |
| Compatibilidad | PHP ^8.2, Laravel 12 y Vite 7 | `composer.json`, `package.json` | Versiones de MySQL y navegadores sin declarar |

## Stack tecnológico

| Capa | Tecnología | Versión declarada |
|---|---|---|
| Lenguaje | PHP | ^8.2 |
| Framework | Laravel | ^12.0 |
| Tiempo real | Laravel Reverb, Laravel Echo, pusher-js | ^1.0, ^2.3.7, ^8.5.0 |
| Autorización | spatie/laravel-permission | ^6.25 |
| Base de datos | MySQL (SQLite en memoria para pruebas) | No declarada |
| Interfaz | Blade, Bootstrap, jQuery | Bootstrap 5.3.1 (portada 5.3.2), jQuery 3.7.1 |
| Componentes | bootstrap-select, SweetAlert2, Chart.js, Font Awesome, Bootstrap Icons | Cargados por CDN |
| Compilación | Vite, laravel-vite-plugin | ^7.0.7, ^2.0.0 |
| Pruebas | PHPUnit | ^11.5.50 |

## Instalación y credenciales demo locales

Pasos derivados del código; aún no se han verificado en una instalación limpia.

### Requisitos

- PHP 8.2 o superior, con las extensiones que exige Laravel 12, `pdo_mysql` y, para las pruebas, `pdo_sqlite`.
- Composer.
- Node.js 20.19+ o 22.12+ (requisito de Vite 7) y npm.
- Un servidor MySQL.

### 1. Dependencias y configuración

```bash
git clone PENDIENTE_URL_REPOSITORIO lamkshop
cd lamkshop
composer install
cp .env.example .env
```

Antes de ejecutar otros comandos, edite `.env`: elimine la frase suelta de la última línea y las claves de difusión duplicadas (`BROADCAST_CONNECTION` repetida y `BROADCAST_DRIVER`), y complete:

```env
APP_NAME=LamkShop
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lamk_shop
DB_USERNAME=su_usuario
DB_PASSWORD=su_clave

# No hay migración para la tabla de trabajos en cola
QUEUE_CONNECTION=sync

# Obligatorio para el escáner remoto; sin clave, el endpoint queda cerrado
SCANNER_TOKEN=defina_una_clave_larga

BROADCAST_CONNECTION=reverb
REVERB_APP_ID=defina_un_identificador
REVERB_APP_KEY=defina_una_clave
REVERB_APP_SECRET=defina_un_secreto
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"

# Opcional: consulta de DNI/RUC
APIS_PERU_TOKEN=
```

Para generar `SCANNER_TOKEN`:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

### 2. Base de datos y recursos

```bash
php artisan key:generate
php artisan db:create
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
```

> Ejecute los seeders **solo sobre una base vacía**. Repetirlos reinicia saldos de tesorería, correlativos, stock sembrado y contraseñas demo.

### 3. Ejecución

En dos terminales:

```bash
php artisan serve
```

```bash
php artisan reverb:start
```

Abra `http://localhost:8000`. Para desarrollar la interfaz, ejecute además `npm run dev`. El script `composer dev` no inicia Reverb.

### Escáner remoto

```bash
curl -X POST http://localhost:8000/api/scanner/push \
  -H "Accept: application/json" \
  -H "X-Scanner-Token: su_clave" \
  -d "codigo=LAM-ZAP-001-40"
```

Para usar otros equipos de la red local:

1. Ponga la IP del servidor en `APP_URL` y `REVERB_HOST`.
2. Ejecute `php artisan config:clear` y `npm run build`.
3. Inicie Laravel con `php artisan serve --host=0.0.0.0` y reinicie Reverb.

### Primer uso

1. Inicie sesión con una cuenta demo.
2. Abra una sesión de caja; sin ella no se puede vender.
3. Registre una venta desde «Nueva venta» (F2).

### Credenciales demo

**Solo para entorno local.** `UserSeeder` las crea únicamente cuando `APP_ENV` es `local` o `testing`.

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@lamksports.test` | `password` |
| Vendedor | `vendedor@lamksports.test` | `password` |
| Cajero | `cajero@lamksports.test` | `password` |
| Encargado de almacén | `almacen@lamksports.test` | `password` |

**Otros entornos:** no se crean cuentas demo. Para crear el primer administrador, complete estas variables en `.env` antes de ejecutar los seeders:

```env
ADMIN_NAME=
ADMIN_EMAIL=
ADMIN_PASSWORD=
```

La contraseña necesita 12 caracteres o más. Si la cuenta ya existe, no se modifica. Borre `ADMIN_PASSWORD` después de crearla. En un servidor donde ya se crearon las cuentas demo, cambie sus contraseñas o desactívelas: esta comprobación no las elimina.

En cualquier entorno, los seeders cargan además datos ficticios de la empresa, 50 productos con sus variantes, 4 categorías, 10 marcas, tallas, 2 proveedores, 2 cajas, 2 cuentas de tesorería y las series `T001`, `B001`, `F001` y `C001`.

## Pruebas y cómo ejecutarlas

```bash
composer test
```

Requiere `.env` con `APP_KEY` y la extensión `pdo_sqlite`. Las pruebas usan SQLite en memoria.

| Archivo | Qué comprueba |
|---|---|
| `tests/Feature/Services/VentaServiceIntegrationTest.php` | Una venta al contado: registro, stock, movimiento de caja y auditoría |
| `tests/Feature/Anulacion/` | Anulación de ventas y compras: stock, dinero, turnos, permisos y doble anulación |
| `tests/Feature/Permisos/PermisosPorRolTest.php` | Acciones protegidas, cierre de turnos y menú de cada rol |
| `tests/Feature/CuentasPorPagar/PagoProveedorTest.php` | Pagos a proveedores, rechazos sin efectos parciales y eliminación definitiva |
| `tests/Feature/Tesoreria/MovimientoManualTest.php` | Depósitos y retiros: saldo, historial, validación, permisos y envíos repetidos |
| `tests/Feature/Montos/MontosServidorTest.php` | Precio, descuento, pagos de compra, moneda y factura con RUC |
| `tests/Feature/Acceso/AccesoTest.php` | Límite de intentos de acceso y creación de cuentas según el entorno |
| `tests/Feature/Seguridad/SeguridadWebTest.php` | Clave del escáner, verificación TLS, validación del documento y avisos sin HTML |
| `tests/Unit/Services/InventarioServiceUnitTest.php` | Rechazo por stock insuficiente y ausencia de error con stock suficiente |
| `tests/Feature/ExampleTest.php` | La ruta `/` responde 200 |
| `tests/Unit/ExampleTest.php` | Prueba de ejemplo de la plantilla |

No hay pruebas específicas del ingreso de stock por compras, el arqueo de caja ni la concurrencia. SQLite no reproduce los bloqueos de MySQL. No hay informe de cobertura ni integración continua.

## Roadmap

Orden de prioridad: primero corregir y probar lo existente. Los issues pendientes aún no tienen URL.

| ID | Trabajo | Issue o estado |
|---|---|---|
| | **Etapa 1 · Correcciones críticas** | |
| I-01 | Exigir permisos en todas las acciones | Corregido |
| I-02 | Reparar anulaciones de venta y compra | Corregido |
| I-03 | Calcular y validar montos en el servidor y retirar la moneda USD | Corregido |
| I-04 | Proteger escáner, salida HTML y consulta ApiPeru | Corregido |
| I-05 | Limitar intentos de acceso y cuentas demo | Corregido |
| I-06 | Modificar stock solo mediante movimientos | PENDIENTE_URL_ISSUE |
| I-07 | Asegurar transacciones y caja | PENDIENTE_URL_ISSUE |
| | **Etapa 2 · Núcleo funcional** | |
| I-08 | Completar cuentas por pagar | Corregido |
| I-09 | Guardar datos de empresa y aplicar el IGV configurado | PENDIENTE_URL_ISSUE |
| I-10 | Registrar depósitos y retiros de tesorería | Corregido |
| I-11 | Corregir estados, arqueo, kardex, costos y catálogo | PENDIENTE_URL_ISSUE |
| | **Etapa 3 · Calidad** | |
| I-12 | Añadir integración continua y pruebas sobre MySQL | PENDIENTE_URL_ISSUE |
| I-13 | Reforzar auditoría, cuentas y privacidad | PENDIENTE_URL_ISSUE |
| I-14 | Mejorar el flujo de venta y evitar duplicados | PENDIENTE_URL_ISSUE |
| I-15 | Ajustar indicadores y retirar código sin uso | PENDIENTE_URL_ISSUE |
| I-19 | Rediseñar la interfaz por tipo de usuario y servir sus recursos con Vite | PENDIENTE_URL_ISSUE |
| | **Etapa 4 · Funcionalidad nueva** | |
| I-16 | Conteo físico de inventario con ajustes aprobados | PENDIENTE_URL_ISSUE |
| | **Etapa 5 · Presentación** | |
| I-17 | Instalación reproducible y verificada | PENDIENTE_URL_ISSUE |
| I-18 | Capturas, portada y revisión del README | PENDIENTE_URL_ISSUE |

Candidatas posteriores, sin issue: exportación de reportes en CSV y devoluciones o cambios de talla.

## Cómo contribuir y licencia

**Contribuciones:** consulte la [guía de contribución](CONTRIBUTING.md).

**Licencia:** [MIT](LICENSE).