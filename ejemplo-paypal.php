<?php
/**
 * EJEMPLO COMPLETO: Pago con PayPal usando la nueva arquitectura
 * 
 * ¡MIRA LO FÁCIL QUE FUE AÑADIR UN NUEVO PROVEEDOR!
 * Solo necesitamos:
 * 1. Añadir PAYPAL al enum (1 línea)
 * 2. Crear PayPalPaymentService (implementar PaymentGateway)
 * 3. Añadir al PaymentManager (3 líneas)
 * ¡Y YA FUNCIONA CON TODA LA ARQUITECTURA!
 */

require_once 'bootstrap.php';

use Luisalbertomurciasolivella\Payments\Services\Payments\PaymentManager;
use Luisalbertomurciasolivella\Payments\Enums\PaymentProvider;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;

// Configuración desde .env
$config = getPaymentConfig();
$manager = new PaymentManager($config);

try {
    // ¡EL MISMO CÓDIGO QUE CON STRIPE Y REDSYS!
    $gateway = $manager->driver(PaymentProvider::PAYPAL);
    
    // Crear una solicitud de pago
    $paymentRequest = new PaymentRequest(
        amount: 50.00,
        currency: 'EUR',
        orderId: 'PAYPAL-' . time(),
        metadata: [
            'description' => 'Producto de ejemplo',
            'brand_name' => 'Mi Tienda Online',
        ],
        returnUrl: 'http://localhost:8888/LEARN/DB/payments/pago-ok.php',
        cancelUrl: 'http://localhost:8888/LEARN/DB/payments/pago-error.php'
    );
    
    // Iniciar el pago
    $response = $gateway->initiate($paymentRequest);
    
    // ¡El DTO sabe que PayPal usa REDIRECT!
    if ($response->isRedirect()) {
        $paymentData = $response->data;
        
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Pago con PayPal</title>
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
                    border-top: 4px solid #0070ba;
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
                .success-box {
                    background: #d4edda;
                    border: 1px solid #c3e6cb;
                    padding: 20px;
                    border-radius: 8px;
                    margin-bottom: 20px;
                }
                .code-box {
                    background: #2d2d2d;
                    color: #f8f8f2;
                    padding: 20px;
                    border-radius: 8px;
                    overflow-x: auto;
                    margin: 20px 0;
                }
                .highlight {
                    background: #ffeb3b;
                    padding: 2px 6px;
                    border-radius: 3px;
                    font-weight: bold;
                }
            </style>
        </head>
        <body>
            <h1>💳 Pago con PayPal</h1>
            
            <div class="success-box">
                <h3>✅ ¡Mira lo fácil que fue añadir PayPal!</h3>
                <p>Con la arquitectura de DTOs, añadir un nuevo proveedor fue <strong>súper sencillo</strong>:</p>
                <ol>
                    <li>✅ Añadir <code>PAYPAL</code> al enum <span class="highlight">(1 línea)</span></li>
                    <li>✅ Crear <code>PayPalPaymentService</code> <span class="highlight">(implementar interfaz)</span></li>
                    <li>✅ Añadir al <code>PaymentManager</code> <span class="highlight">(3 líneas)</span></li>
                </ol>
                <p><strong>¡Y YA FUNCIONA!</strong> 🎉</p>
            </div>
            
            <div class="payment-info">
                <h3>Información del Pago</h3>
                <div class="info-item">
                    <strong>Importe:</strong> <?php echo $paymentRequest->amount; ?> €
                </div>
                <div class="info-item">
                    <strong>Pedido:</strong> <?php echo $paymentRequest->orderId; ?>
                </div>
                <div class="info-item">
                    <strong>PayPal Order ID:</strong> <?php echo $paymentData['order_id']; ?>
                </div>
                <div class="info-item">
                    <strong>Estado:</strong> <?php echo $paymentData['status']; ?>
                </div>
            </div>
            
            <div class="redirect-box">
                <div class="spinner"></div>
                <p>Redirigiendo a PayPal...</p>
                <p style="font-size: 12px; color: #666; margin-top: 20px;">
                    Serás redirigido a la página de PayPal para completar el pago de forma segura.
                </p>
            </div>
            
            <!-- Formulario generado automáticamente por PayPalPaymentService -->
            <?php echo $response->formHtml; ?>
            
            <div class="code-box">
                <h3 style="color: #f8f8f2; margin-top: 0;">💻 El código es idéntico para todos los proveedores:</h3>
                <pre style="margin: 0; line-height: 1.6;"><code>// 1. Obtener gateway (IGUAL para Stripe, Redsys, PayPal)
$gateway = $manager->driver(PaymentProvider::PAYPAL);

// 2. Crear solicitud (IGUAL para todos)
$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'ORDER-123'
);

// 3. Iniciar pago (IGUAL para todos)
$response = $gateway->initiate($request);

// 4. El DTO se adapta automáticamente
if ($response->isApi()) {
    // Stripe: usar clientSecret
}
if ($response->isRedirect()) {
    // Redsys/PayPal: mostrar formulario
    echo $response->formHtml;
}</code></pre>
            </div>

            <div style="background: #e7f3ff; padding: 20px; border-radius: 8px; margin-top: 20px;">
                <h3>🎓 Lo que demuestra este ejemplo:</h3>
                <ul>
                    <li>✅ <strong>Extensibilidad:</strong> Añadir proveedores es trivial</li>
                    <li>✅ <strong>Consistencia:</strong> Mismo código para todos</li>
                    <li>✅ <strong>Flexibilidad:</strong> Los DTOs se adaptan al flujo</li>
                    <li>✅ <strong>Type Safety:</strong> Todo está tipado</li>
                    <li>✅ <strong>Mantenibilidad:</strong> Código limpio y organizado</li>
                </ul>
            </div>

            <div style="text-align: center; margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                <p style="color: #666; margin: 0;">
                    <strong>Nota:</strong> Este ejemplo usa credenciales de demostración.
                    Para usar PayPal real, necesitas registrarte en 
                    <a href="https://developer.paypal.com/" target="_blank">PayPal Developer</a>
                    y obtener tus credenciales.
                </p>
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
            <p><small>Este es un ejemplo de demostración. Para usar PayPal real, necesitas credenciales válidas.</small></p>
        </div>
    </body>
    </html>
    <?php
}
