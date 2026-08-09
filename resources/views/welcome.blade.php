<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="theme-color" content="#121416">
    <meta name="description" content="Lamk Sports POS - Sistema de Punto de Venta definitivo para tiendas deportivas. Gestiona tallas, marcas, inventario y ventas con tecnología de vanguardia." />
    <meta name="author" content="Lamk-S" />
    <title>Lamk Sports | POS para Tiendas Deportivas</title>

    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <!-- Estilos Unificados y Optimizados -->
    <style>
        :root { --brand-primary: #0dcaf0; --brand-primary-rgb: 13, 202, 240; --brand-dark: #121416; }
        body { 
            background-color: var(--brand-dark);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Navbar UI */
        .navbar {
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            background-color: rgba(18, 20, 22, 0.85) !important;
            transition: background-color 0.3s ease;
        }
        .hover-info { transition: color 0.2s ease-in-out; }
        .hover-info:hover { color: var(--brand-primary) !important; }

        /* Hero Section */
        .hero-section {
            position: relative;
            min-height: 85vh;
            display: flex;
            align-items: center;
            overflow: hidden;
        }
        .hero-bg {
            position: absolute;
            inset: 0;
            background-image: linear-gradient(to bottom, rgba(18, 20, 22, 0.7), var(--brand-dark)), url('{{ asset("assets/img/Banner.jpg") }}');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            z-index: -1;
        }
        .gradient-text {
            background: linear-gradient(135deg, #ffffff 0%, var(--brand-primary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Feature Cards */
        .feature-card {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 1rem;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.3s ease;
            height: 100%;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            border-color: rgba(var(--brand-primary-rgb), 0.4);
            background: rgba(255, 255, 255, 0.04);
        }
        .feature-icon {
            width: 50px;
            height: 50px;
            background: rgba(var(--brand-primary-rgb), 0.1);
            border-radius: 0.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--brand-primary);
            margin-bottom: 1.25rem;
        }

        /* Separador */
        .separator-line {
            border: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            margin: 0;
        }
    </style>
</head>

<body>
    <!-- Menú de Navegación -->
    <nav class="navbar navbar-expand-md navbar-dark sticky-top border-bottom border-secondary border-opacity-25 shadow-sm">
        <div class="container-fluid px-4 py-2">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="{{ url('/') }}" aria-label="Inicio Lamk Sports">
                <img src="{{ asset('assets/img/Logo.png') }}" alt="Lamk Sports Logo" class="me-2" style="height: 32px; object-fit: contain;">
                <span class="tracking-wide text-white">Lamk</span><span class="text-info ms-1">Sports</span>
            </a>
            
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Navegación móvil">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 fw-medium ms-md-4">
                    <li class="nav-item"><a class="nav-link text-white" href="#">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link hover-info" href="#soluciones">Soluciones</a></li>
                    <li class="nav-item"><a class="nav-link hover-info" href="#modulos">Módulos</a></li>
                </ul>

                <div class="d-flex gap-3 align-items-center mt-3 mt-md-0">
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ route('panel') }}" class="btn btn-info text-dark fw-semibold px-4 rounded-pill shadow-sm">
                                <i class="bi bi-speedometer2 me-2"></i>Ir al Panel
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="text-light text-decoration-none fw-medium hover-info">Ingresar al POS</a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="btn btn-outline-info rounded-pill px-4 fw-medium">Solicitar Demo</a>
                            @endif
                        @endauth
                    @endif
                </div>
            </div>
        </div>
    </nav>

    <main>
        <!-- Sección Hero -->
        <header class="hero-section">
            <div class="hero-bg"></div>
            <div class="container text-center text-md-start position-relative z-1">
                <div class="row align-items-center">
                    <div class="col-lg-7 col-md-10 mx-auto mx-md-0 pt-5 pt-md-0">
                        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-2 rounded-pill mb-4 fw-semibold tracking-wide">
                            v2.0 Retail Deportivo
                        </span>
                        <h1 class="display-4 fw-bold text-white mb-4 lh-sm">
                            Potencia tu Tienda con <br> <span class="gradient-text">Lamk Sports</span>
                        </h1>
                        <p class="fs-5 text-light mb-5 opacity-75 fw-light pe-md-5">
                            El sistema corporativo definitivo para gestionar calzado, ropa y accesorios. Controla tallas, inventario y fideliza a tus clientes en tiempo real.
                        </p>
                        <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center justify-content-md-start">
                            @auth
                                <a href="{{ route('panel') }}" class="btn btn-info btn-lg text-dark fw-semibold px-5 rounded-pill shadow-sm">Acceder al Sistema</a>
                            @else
                                <a href="{{ route('login') }}" class="btn btn-info btn-lg text-dark fw-semibold px-5 rounded-pill shadow-sm">Iniciar Turno</a>
                            @endauth
                            <a href="#soluciones" class="btn btn-outline-light btn-lg px-4 rounded-pill">Ver características</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <hr id="soluciones" class="separator-line">

        <!-- Soluciones (Tarjetas) -->
        <section id="soluciones" class="container my-5 py-5">
            <div class="text-center mb-5 pb-2">
                <h2 class="fw-bold fs-2 text-white">Ingeniería para el <span class="text-info">Retail Deportivo</span></h2>
                <p class="text-muted fs-6">Arquitectura de software creada específicamente para la dinámica del calzado y ropa.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-xl-3">
                    <div class="feature-card p-4">
                        <div class="feature-icon"><i class="bi bi-tag-fill"></i></div>
                        <h5 class="fw-bold text-white mb-2">Tallas y Variantes</h5>
                        <p class="text-muted small mb-0">Gestiona un modelo en múltiples colores y tallas sin generar registros duplicados ni desorden visual.</p>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="feature-card p-4">
                        <div class="feature-icon"><i class="bi bi-upc-scan"></i></div>
                        <h5 class="fw-bold text-white mb-2">Venta Ágil POS</h5>
                        <p class="text-muted small mb-0">Integración nativa con lectores de código de barras para procesar ventas y emitir comprobantes en segundos.</p>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="feature-card p-4">
                        <div class="feature-icon"><i class="bi bi-box-seam-fill"></i></div>
                        <h5 class="fw-bold text-white mb-2">Kardex de Auditoría</h5>
                        <p class="text-muted small mb-0">Trazabilidad total. Conoce la fecha exacta de ingreso, venta o merma de cada unidad en tu almacén.</p>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="feature-card p-4">
                        <div class="feature-icon"><i class="bi bi-wallet-fill"></i></div>
                        <h5 class="fw-bold text-white mb-2">Control de Tesorería</h5>
                        <p class="text-muted small mb-0">Gestión de sesiones de caja, arqueos ciegos y soporte para pagos mixtos y billeteras digitales.</p>
                    </div>
                </div>
            </div>
        </section>

        <hr id="modulos" class="separator-line">

        <!-- Módulos (Imagen y lista) -->
        <section class="container my-5 py-5">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 order-2 order-lg-1">
                    <img src="{{ asset('assets/img/Operacion-Tienda.jpg') }}" loading="lazy" class="img-fluid rounded-4 shadow-sm border border-secondary border-opacity-25" alt="Operación en tienda deportiva">
                </div>
                <div class="col-lg-6 order-1 order-lg-2 ps-lg-5">
                    <h2 class="fw-bold mb-3 fs-2 text-white">Cero mermas, <br><span class="text-info">máxima rentabilidad</span></h2>
                    <p class="text-muted mb-5">El ecosistema Lamk Sports conecta tu almacén directamente con el mostrador. Evita quiebres de stock y descuadres de caja.</p>
                    
                    <div class="d-flex align-items-start mb-4">
                        <i class="bi bi-check-circle-fill text-info fs-4 me-3"></i>
                        <div>
                            <h6 class="fw-bold text-white mb-1">Directorio de Clientes CRM</h6>
                            <p class="text-muted small mb-0">Conoce el historial de compras de tus clientes para diseñar estrategias de recompra efectivas.</p>
                        </div>
                    </div>
                    <div class="d-flex align-items-start mb-4">
                        <i class="bi bi-check-circle-fill text-info fs-4 me-3"></i>
                        <div>
                            <h6 class="fw-bold text-white mb-1">Gestión de Proveedores</h6>
                            <p class="text-muted small mb-0">Control exacto de ingresos de mercadería, cuentas por pagar y representación de marcas.</p>
                        </div>
                    </div>
                    <div class="d-flex align-items-start">
                        <i class="bi bi-check-circle-fill text-info fs-4 me-3"></i>
                        <div>
                            <h6 class="fw-bold text-white mb-1">Seguridad y Roles</h6>
                            <p class="text-muted small mb-0">Accesos segmentados. El cajero factura, el almacenero recibe y tú auditas el negocio.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-dark pt-5 pb-3 border-top border-secondary border-opacity-25">
        <div class="container">
            <div class="row mb-4 g-4">
                <div class="col-lg-5 col-md-12">
                    <a class="navbar-brand fw-bold d-flex align-items-center mb-3" href="#">
                        <img src="{{ asset('assets/img/Logo.png') }}" alt="Lamk Sports" class="me-2" style="height: 28px; object-fit: contain;">
                        <span class="text-white">Lamk</span><span class="text-info ms-1">Sports</span>
                    </a>
                    <p class="text-muted small pe-lg-5 mb-0">
                        Infraestructura tecnológica corporativa diseñada para escalar tiendas de moda deportiva. Innovación, velocidad y trazabilidad contable.
                    </p>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h6 class="text-uppercase fw-bold text-white mb-3 small tracking-wide">Plataforma</h6>
                    <ul class="list-unstyled mb-0 small">
                        <li class="mb-2"><a href="#soluciones" class="text-muted text-decoration-none hover-info">Características Principales</a></li>
                        <li class="mb-2"><a href="#modulos" class="text-muted text-decoration-none hover-info">Módulos Integrados</a></li>
                        <li><a href="{{ route('login') }}" class="text-muted text-decoration-none hover-info">Acceso de Personal</a></li>
                    </ul>
                </div>

                <div class="col-lg-4 col-md-6 text-md-end text-sm-start">
                    <h6 class="text-uppercase fw-bold text-white mb-3 small tracking-wide">Desarrollo</h6>
                    <p class="text-muted small mb-3">Ingeniería de software por <strong class="text-white">Lamk-S</strong></p>
                    <div class="d-flex justify-content-md-end justify-content-start gap-2">
                        <a class="btn btn-outline-secondary border-0 btn-sm rounded-circle bg-white bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" href="https://www.linkedin.com/in/lamk-sd" target="_blank" rel="noopener noreferrer" aria-label="Perfil de LinkedIn">
                            <i class="bi bi-linkedin text-white"></i>
                        </a>
                        <a class="btn btn-outline-secondary border-0 btn-sm rounded-circle bg-white bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" href="https://github.com/Lamk-S" target="_blank" rel="noopener noreferrer" aria-label="Perfil de GitHub">
                            <i class="bi bi-github text-white"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="text-center pt-3 mt-4 border-top border-secondary border-opacity-25">
                <span class="text-muted small">© {{ date('Y') }} Lamk Sports. | Código por </span>
                <a class="text-info text-decoration-none fw-semibold small" href="https://github.com/Lamk-S" target="_blank" rel="noopener noreferrer">Lamk-S</a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>