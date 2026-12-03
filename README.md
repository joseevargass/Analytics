# Tienda con analíticas

Tienda online básica en Laravel 13 con panel de administración en Filament 5 y SQLite.

## Puesta en marcha

Requisitos: PHP 8.3+ (extensiones `intl`, `mbstring`, `pdo_sqlite`, `zip`, `curl`, `fileinfo`, `openssl`) y Composer.

```powershell
composer install
```

```powershell
Copy-Item .env.example .env
```

```powershell
php artisan key:generate
```

```powershell
New-Item -ItemType File database\database.sqlite
```

```powershell
php artisan migrate --seed
```

```powershell
php artisan filament:assets
```

```powershell
php artisan serve
```

- Tienda: http://localhost:8000
- Panel: http://localhost:8000/admin

Cuentas de demostración (solo para local; el seeder se niega a ejecutarse en producción), con la contraseña definida en `database/seeders/DatabaseSeeder.php`:

- `admin@tienda.test` (administrador)
- `cliente@tienda.test` (cliente)

Tests: `php artisan test`.

## Estructura

| Parte | Dónde |
| --- | --- |
| User: registro, login, edición y borrado | `Auth/RegisterController`, `Auth/LoginController`, `AccountController` |
| Product: buscador, filtros y ficha | `ProductController`, `Product::scopeFilter` |
| Cart | `CartController`, `Services/CartService` |
| Order y estado de envío | `OrderController`, `Services/CheckoutService`, `Enums/OrderStatus` |
| Analytic | `Models/Analytic`, `Enums/AnalyticKey`, `Services/Analytics` |
| Exception | `Models/Exception`, `Services/ExceptionRecorder` |
| Panel | `app/Filament` |

## Analíticas

Embudo por producto: **mostrado en listado → ficha vista → añadido al carrito → checkout iniciado → comprado**.
También se registran búsquedas, filtros, cambios y bajas del carrito, pedidos, cambios de estado y eventos de cuenta.

- Los pasos anteriores y posteriores al login se unen con la cookie propia `visitor_id` (90 días).
- El embudo cuenta **visitantes únicos** por paso. Cada paso se cuenta por separado dentro del periodo elegido.
- Para añadir un evento: un caso nuevo en `AnalyticKey` y una llamada a `Analytics::track()`.

## Errores

Cada excepción reportable se guarda en la tabla `exceptions` (además del log). No se guardan los argumentos de la traza,
la query string ni los valores de las consultas SQL. Los 404 y los errores de validación no se registran.
El fichero `storage/logs/laravel.log` es el estándar de Laravel y sí puede contener esos valores.

## Antes de usarlo en serio

- No hay pasarela de pago: el pedido se crea en estado «pendiente».
- No hay verificación de email ni recuperación de contraseña.
- No se filtran bots: una petición sin cookies cuenta como visitante nuevo.
- La cookie de analítica necesita aviso o consentimiento según la normativa aplicable.
- Al borrar una cuenta, los pedidos (con sus datos de envío) y los eventos se conservan sin vincular al usuario.
- Las tablas `analytics` y `exceptions` crecen sin límite: falta una política de purga.
