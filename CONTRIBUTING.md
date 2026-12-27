# Contribuir a LamkShop

1. Elija un punto del [roadmap](README.md#roadmap). Primero se corrige y prueba lo existente.
2. Cree una rama desde la principal y limite el cambio a ese punto.
3. Ejecute `php artisan test`. Si corrige un fallo, añada una prueba que lo reproduzca.
4. Abra un pull request que indique el ID del roadmap, qué cambia y cómo lo probó. En cambios de interfaz, adjunte una captura.

No suba el archivo `.env`, claves ni datos personales reales.

La integración continua todavía no está configurada (I-12), así que las pruebas se ejecutan en local.