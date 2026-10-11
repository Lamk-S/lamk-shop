# LamkShop - Sistema de Punto de Venta Corporativo para Retail Deportivo

![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat-square&logo=laravel)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?style=flat-square&logo=bootstrap)

Sistema POS corporativo desarrollado para **Lamk Sports**, orientado a la gestión de alto volumen de tiendas de ropa, calzado y accesorios deportivos. Diseñado bajo principios de transaccionalidad ACID, inventario perpetuo y trazabilidad financiera completa.

### Resumen

LamkShop resuelve la operación diaria de un retail deportivo: venta rápida en caja, control de stock por variantes y tallas, cuadre de caja por turnos y centralización de la liquidez en tesorería. El sistema está optimizado para terminales de punto de venta con escáner de código de barras y operación concurrente.

### Problema que resuelve

- Sobreventa por concurrencia en caja
- Pérdida de trazabilidad entre venta, stock y caja
- Falta de control de efectivo por turno de cajero
- Catálogos sin gestión de variantes (talla, color, SKU)

### Características Principales

**1. Punto de Venta (POS) de Alto Rendimiento**
- Lector de código de barras / QR integrado vía WebSocket (Laravel Reverb + Echo)
- Búsqueda asíncrona con debouncing y carrito reactivo
- Pagos mixtos: Efectivo, Tarjeta, Yape, Plin, Transferencia Bancaria
- Cálculo algorítmico de vuelto y creación de cliente en tiempo real
- Emisión de comprobantes: Ticket, Boleta y Factura

**2. Gestión de Inventario Perpetuo**
- Modelo de variantes: Producto base + Variante (SKU único por talla/calibre)
- Guía de tallas diferenciada: calzado, ropa y accesorios
- Kardex inmutable (solo inserción): todo movimiento genera entrada/salida con saldo resultante y costo unitario congelado
- Prevención de sobreventa con bloqueo pesimista a nivel de fila (`SELECT ... FOR UPDATE`)
- Alertas de stock crítico y reporte de inventario

**3. Tesorería y Control de Caja**
- Gestión de terminales físicas (Cajas)
- Sesiones de caja por usuario: apertura con saldo inicial, cierre con saldo esperado vs. declarado
- Libro Mayor Financiero (`movimientos_tesoreria`): registra origen (VENTA, COMPRA, CAJA), tipo (INGRESO/EGRESO), saldo anterior y posterior con precisión decimal (12,2)
- Consolidación de capital en Caja Fuerte y Cuentas Bancarias

**4. Dashboard y KPIs Operativos**
- Ingresos del día, terminales activas, alertas de stock, gastos
- Fluctuación comercial últimos 7 días (ventas vs. compras)
- Distribución por método de pago
- Artículos con stock crítico

### Arquitectura Técnica

- **Patrón:** MVC sobre Laravel 12
- **Transaccionalidad:** Todas las operaciones críticas (Venta, Compra, Cierre de Caja) envueltas en `DB::transaction()` con atomicidad garantizada
- **Concurrencia:** Bloqueo pesimista para evitar condiciones de carrera en stock
- **Tiempo Real:** Laravel Reverb para eventos de escáner y actualización de stock
- **Auditoría:** Soft Deletes, registro de usuario, timestamp e IP en cada movimiento crítico

### Stack Tecnológico

- **Backend:** Laravel 12, PHP 8.2+
- **Frontend:** Blade, Bootstrap 5, CSS3 custom, JavaScript vanilla / jQuery
- **Base de Datos:** MySQL 8.0 / MariaDB 10.3+
- **Tiempo Real:** Laravel Reverb, Laravel Echo
- **Librerías:** SweetAlert2, Bootstrap Select, Vite
- **Testing:** PHPUnit

### Modelo de Datos - Núcleo Transaccional

| Tabla | Rol |
| :--- | :--- |
| `kardex` | Libro mayor logístico. Inmutable. Campos clave: `producto_variante_id`, `tipo_transaccion`, `entrada`, `salida`, `saldo`, `costeo_unitario`, `user_id` |
| `ventas` | Cabecera comercial. Separa evento comercial de obligación financiera. `cliente_id`, `comprobante_id`, `sesion_caja_id`, `total`, `estado_documento` |
| `producto_venta` | Detalle enriquecido. Congela `precio_venta` al momento de la transacción para no alterar histórico contable |
| `sesiones_caja` | Control operativo de turnos. Garantiza accountability. `saldo_inicial`, `saldo_final_esperado`, `saldo_final_declarado`, `estado_sesion` |
| `movimientos_tesoreria` | Libro diario financiero. Núcleo de liquidez. `tesoreria_id`, `origen`, `tipo`, `monto`, `saldo_anterior`, `saldo_posterior` |

### Módulos del Sistema

- **Gestión Principal:** Panel de control
- **Comerciales:** Punto de Venta, Historial de Ventas, Pagos
- **Abastecimiento:** Compras y Proveedores
- **Finanzas:** Terminales/Cajas, Apertura/Cierre, Movimientos de Caja, Bóveda/Tesorería
- **Inventario Deportivo:** Kardex, Catálogo de Ropa, Calzado y Variantes, Categorías, Marcas, Guía de Tallas
- **Contactos:** Clientes, Proveedores
- **Administración:** Empresa, Usuarios, Roles y Permisos, Auditoría

### Seguridad, Roles y Auditoría

- **RBAC:** Administrador (acceso total), Cajero (POS, apertura/cierre), Vendedor (solo ventas)
- **Reglas de negocio:** Un usuario solo puede tener una sesión de caja activa
- **Auditoría:** Registro inmutable de creación, edición y anulación con responsable y fecha exacta
- **Integridad:** Restricciones `ON DELETE RESTRICT` en tablas críticas para preservar historial

### Requisitos Previos

- PHP >= 8.2
- Composer >= 2.0
- MySQL >= 8.0 o MariaDB >= 10.3
- Node.js >= 18 y NPM
- Extensiones PHP: BCMath, Ctype, Fileinfo, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML

### Instalación

```bash
git clone https://github.com/Lamk-S/lamk-shop.git
cd lamk-shop

composer install
cp .env.example .env
php artisan key:generate

# Configurar DB en .env
php artisan migrate --seed

npm install
npm run build

php artisan reverb:start
php artisan serve
