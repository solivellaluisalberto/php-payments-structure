<?php
/**
 * CALLBACK DE PAYPAL - Return URL
 * 
 * El usuario llega aquí después de aprobar el pago en PayPal.
 * Necesitamos capturar la orden para completar el pago.
 */

require_once 'vendor/autoload.php';

use Luisalbertomurciasolivella\Payments\Services\Payments\PaymentManager;
use Luisalbertomurciasolivella\Payments\Enums\PaymentProvider;

// Obtener token de la URL (PayPal lo envía)
$token = $_GET['token'] ?? null;

if (!$token) {
    die('Error: No se recibió token de PayPal');
}

// Configuración
$config = [
    'paypal' => [
        'client_id' => 'YOUR_PAYPAL_CLIENT_ID',
        'client_secret' => 'YOUR_PAYPAL_CLIENT_SECRET',
        'environment' => 'sandbox',
    ]
];

$manager = new PaymentManager($config);

try {
    $paypalGateway = $manager->driver(PaymentProvider::PAYPAL);
    
    // Capturar la orden (completar el pago)
    $result = $paypalGateway->capture($token);
    
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $result->success ? '✅ Pago Completado' : '❌ Error'; ?></title>
        <style>
            body {
                font-family: Arial, sans-serif;
                max-width: 600px;
                margin: 50px auto;
                padding: 20px;
                text-align: center;
            }
            .result-box {
                padding: 30px;
                border-radius: 10px;
                margin-bottom: 20px;
            }
            .success {
                background: #d4edda;
                border: 2px solid #c3e6cb;
                color: #155724;
            }
            .error {
                background: #f8d7da;
                border: 2px solid #f5c6cb;
                color: #721c24;
            }
            .icon {
                font-size: 64px;
                margin-bottom: 20px;
            }
            .details {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 5px;
                margin-top: 20px;
                text-align: left;
            }
            .btn {
                display: inline-block;
                padding: 12px 24px;
                background: #0070ba;
                color: white;
                text-decoration: none;
                border-radius: 5px;
                margin-top: 20px;
            }
            .btn:hover {
                background: #005ea6;
            }
        </style>
    </head>
    <body>
        <div class="result-box <?php echo $result->success ? 'success' : 'error'; ?>">
            <div class="icon"><?php echo $result->success ? '✅' : '❌'; ?></div>
            <h1><?php echo $result->success ? '¡Pago Completado!' : 'Error en el Pago'; ?></h1>
            <p><strong><?php echo $result->message; ?></strong></p>
        </div>

        <?php if ($result->success): ?>
            <div class="details">
                <h3>📋 Detalles del Pago</h3>
                <p><strong>Estado:</strong> <?php echo strtoupper($result->status); ?></p>
                <p><strong>Order ID:</strong> <?php echo $result->paymentId; ?></p>
                <?php if ($result->transactionId): ?>
                    <p><strong>Capture ID:</strong> <?php echo $result->transactionId; ?></p>
                <?php endif; ?>
                
                <?php if (!empty($result->data)): ?>
                    <details style="margin-top: 15px;">
                        <summary style="cursor: pointer; font-weight: bold;">Ver datos completos</summary>
                        <pre style="background: white; padding: 10px; border-radius: 5px; overflow-x: auto; margin-top: 10px; text-align: left;"><?php echo json_encode($result->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); ?></pre>
                    </details>
                <?php endif; ?>
            </div>

            <p style="color: #666; margin-top: 20px;">
                En breve recibirás un email de confirmación de PayPal.
            </p>
        <?php else: ?>
            <p style="color: #666;">
                Por favor, intenta de nuevo o contacta con soporte.
            </p>
        <?php endif; ?>

        <a href="/" class="btn">Volver a la tienda</a>
    </body>
    </html>
    <?php
    
} catch (\Exception $e) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Error</title>
    </head>
    <body style="font-family: Arial; max-width: 600px; margin: 50px auto; padding: 20px;">
        <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 20px; border-radius: 8px;">
            <h2>❌ Error al procesar el pago</h2>
            <p><?php echo htmlspecialchars($e->getMessage()); ?></p>
        </div>
    </body>
    </html>
    <?php
}

