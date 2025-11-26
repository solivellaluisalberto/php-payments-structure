<?php
/**
 * EJEMPLO COMPLETO: Pago con Redsys usando la nueva arquitectura con DTOs
 * 
 * Este ejemplo muestra cómo usar el PaymentManager con Redsys.
 */

require_once 'bootstrap.php';

use Luisalbertomurciasolivella\Payments\Services\Payments\PaymentManager;
use Luisalbertomurciasolivella\Payments\Enums\PaymentProvider;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;

// Configuración desde .env
$config = getPaymentConfig();
$manager = new PaymentManager($config);

try {
    // Obtener el gateway de Redsys
    $redsysGateway = $manager->driver(PaymentProvider::REDSYS);
    
    // Crear una solicitud de pago
    $paymentRequest = new PaymentRequest(
        amount: 50.00,
        currency: 'EUR',
        orderId: 'ORD-' . time(),
        metadata: [
            'product_description' => 'Producto de ejemplo',
            'merchant_name' => 'Mi Tienda Online',
            'customer_name' => 'Cliente Test',
        ],
        returnUrl: 'http://localhost:8888/LEARN/DB/payments/pago-ok.php',
        cancelUrl: 'http://localhost:8888/LEARN/DB/payments/pago-error.php',
        notificationUrl: 'http://localhost:8888/LEARN/DB/payments/ejemplo-redsys-notification.php'
    );
    
    // Iniciar el pago
    $response = $redsysGateway->initiate($paymentRequest);
    
    // Verificar el tipo de respuesta
    if ($response->isRedirect()) {
        $formHtml = $response->formHtml;
        $paymentData = $response->data;
        
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Pago con Redsys</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    max-width: 600px;
                    margin: 50px auto;
                    padding: 20px;
                }
                .payment-info {
                    background: #fff3cd;
                    padding: 20px;
                    border-radius: 8px;
                    margin-bottom: 20px;
                    border: 1px solid #ffc107;
                }
                .redirect-box {
                    background: white;
                    padding: 30px;
                    border-radius: 8px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    text-align: center;
                }
                .spinner {
                    border: 4px solid #f3f3f3;
                    border-top: 4px solid #3498db;
                    border-radius: 50%;
                    width: 40px;
                    height: 40px;
                    animation: spin 1s linear infinite;
                    margin: 20px auto;
                }
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
                .info-item {
                    margin: 10px 0;
                }
            </style>
        </head>
        <body>
            <h1>🏦 Pago con Redsys</h1>
            
            <div class="payment-info">
                <h3>⚠️ Vas a ser redirigido al TPV de Redsys</h3>
                <p>En unos segundos serás redirigido a la pasarela de pago segura del banco.</p>
                
                <div class="info-item">
                    <strong>Importe:</strong> <?php echo $paymentRequest->amount; ?> €
                </div>
                <div class="info-item">
                    <strong>Pedido:</strong> <?php echo $paymentRequest->orderId; ?>
                </div>
                <div class="info-item">
                    <strong>Comercio:</strong> <?php echo $paymentData['merchant_code']; ?>
                </div>
            </div>
            
            <div class="redirect-box">
                <div class="spinner"></div>
                <p>Redirigiendo al TPV de Redsys...</p>
                <p style="font-size: 12px; color: #666; margin-top: 20px;">
                    Si no eres redirigido automáticamente, haz clic en el botón "Ir a Redsys" que aparecerá.
                </p>
            </div>
            
            <!-- Formulario generado por la librería Redsys -->
            <?php echo $formHtml; ?>
            
            <script>
                // Auto-enviar el formulario después de 2 segundos
                setTimeout(() => {
                    document.forms[0].submit();
                }, 2000);
            </script>
            
            <div style="margin-top: 30px; padding: 15px; background: #e7f3ff; border-radius: 5px;">
                <h4>💳 Tarjetas de Prueba:</h4>
                <p><strong>Pago exitoso:</strong> 4548 8120 4940 0004</p>
                <p><strong>Pago rechazado:</strong> 4548 8120 4940 0008</p>
                <p><strong>CVV:</strong> 123 | <strong>Caducidad:</strong> 12/25</p>
            </div>
        </body>
        </html>
        <?php
    }
    
} catch (\Exception $e) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Error</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                max-width: 600px;
                margin: 50px auto;
                padding: 20px;
            }
            .error-box {
                background: #f8d7da;
                border: 1px solid #f5c6cb;
                color: #721c24;
                padding: 20px;
                border-radius: 8px;
            }
        </style>
    </head>
    <body>
        <div class="error-box">
            <h2>❌ Error</h2>
            <p><?php echo htmlspecialchars($e->getMessage()); ?></p>
        </div>
    </body>
    </html>
    <?php
}

