<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8f9fa">
    <title>403 | Acceso Denegado</title>
    <link href="{{ asset('css/styles.css') }}" rel="stylesheet">
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous" defer></script>
</head>
<body class="bg-light d-flex align-items-center justify-content-center vh-100 m-0" style="font-family: system-ui, -apple-system, sans-serif;">
    <div class="container px-3" style="max-width: 500px;">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden text-center">
            <div class="bg-dark" style="height: 4px;"></div>
            <div class="card-body p-4 p-md-5">
                <div class="d-inline-flex align-items-center justify-content-center bg-dark bg-opacity-10 text-dark rounded-4 mb-4" style="width: 70px; height: 70px;">
                    <i class="fas fa-shield-halved fs-2"></i>
                </div>
                
                <h1 class="display-1 fw-bold text-secondary opacity-25 mb-0" style="letter-spacing: -3px; line-height: 0.8;">403</h1>
                <h2 class="h4 fw-bold text-dark mt-3 mb-3">Acceso Denegado</h2>
                
                <p class="text-muted small mb-4 lh-lg">
                    No tienes los privilegios o el rol necesario para realizar esta acción o visualizar este módulo. Por motivos de seguridad, la solicitud ha sido bloqueada.
                </p>
                
                <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
                    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('panel') }}" class="btn btn-dark rounded-3 fw-medium py-2 px-4 shadow-sm w-100">
                        <i class="fas fa-arrow-left me-2"></i> Volver atrás
                    </a>
                    <a href="{{ route('panel') }}" class="btn btn-outline-secondary rounded-3 fw-medium py-2 px-4 w-100">
                        <i class="fas fa-house me-2"></i> Panel central
                    </a>
                </div>
            </div>
        </div>
        <div class="text-center mt-4 small text-muted fw-medium">
            &copy; {{ date('Y') }} Lamk Sports. Todos los derechos reservados.
        </div>
    </div>
</body>
</html>