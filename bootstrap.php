<?php
/**
 * Bootstrap - Carga de Configuración y Variables de Entorno
 * 
 * Este archivo carga las variables de entorno desde .env
 * y configura el sistema de pagos.
 */

// Suprimir warnings de deprecación del SDK de PayPal (problema conocido con PHP 8.2+)
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);

// Autoload de Composer
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Cargar variables de entorno desde archivo .env
 */
function loadEnv(string $path): void
{
    if (!file_exists($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        // Ignorar comentarios
        $line = trim($line);
        if (strpos($line, '#') === 0) {
            continue;
        }

        // Parsear línea KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Remover comillas si existen
            $value = trim($value, '"\'');

            // Establecer en $_ENV si no existe ya
            if (!isset($_ENV[$key])) {
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
}

// Cargar .env
loadEnv(__DIR__ . '/.env');

/**
 * Obtener configuración para el PaymentManager
 * 
 * @return array
 */
function getPaymentConfig(): array
{
    return [
        'stripe' => [
            'api_key' => $_ENV['STRIPE_SECRET_KEY'] ?? null,
        ],
        'redsys' => [
            'merchant_code' => $_ENV['REDSYS_MERCHANT_CODE'] ?? null,
            'secret_key' => $_ENV['REDSYS_SECRET_KEY'] ?? null,
            'terminal' => $_ENV['REDSYS_TERMINAL'] ?? '1',
            'environment' => $_ENV['REDSYS_ENVIRONMENT'] ?? 'test',
        ],
        'paypal' => [
            'client_id' => $_ENV['PAYPAL_CLIENT_ID'] ?? null,
            'client_secret' => $_ENV['PAYPAL_CLIENT_SECRET'] ?? null,
            'environment' => $_ENV['PAYPAL_ENVIRONMENT'] ?? 'sandbox',
        ],
    ];
}

/**
 * Obtener clave pública de Stripe para frontend
 * 
 * @return string
 */
function getStripePublicKey(): string
{
    return $_ENV['STRIPE_PUBLIC_KEY'] ?? 'pk_test_...';
}

/**
 * Obtener URL base de la aplicación
 * 
 * @return string
 */
function getAppUrl(): string
{
    return $_ENV['APP_URL'] ?? 'http://localhost:8888/LEARN/DB/payments';
}

/**
 * Verificar si estamos en modo debug
 * 
 * @return bool
 */
function isDebugMode(): bool
{
    return ($_ENV['APP_DEBUG'] ?? 'true') === 'true';
}

/**
 * Verificar si estamos en producción
 * 
 * @return bool
 */
function isProduction(): bool
{
    return ($_ENV['APP_ENV'] ?? 'development') === 'production';
}

