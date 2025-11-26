<?php
/**
 * EJEMPLO: Pago con Redsys usando BIZUM
 * 
 * Redsys permite especificar diferentes métodos de pago:
 * - Tarjeta (T)
 * - Bizum (z)
 * - Todos los métodos (C)
 */

require_once 'bootstrap.php';

use Luisalbertomurciasolivella\Payments\Services\Payments\PaymentManager;
use Luisalbertomurciasolivella\Payments\Enums\PaymentProvider;
use Luisalbertomurciasolivella\Payments\Enums\PaymentMethod;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;

// Configuración desde .env
$config = getPaymentConfig();
$manager = new PaymentManager($config);

// Obtener método de pago del formulario o usar por defecto
$selectedMethod = $_GET['method'] ?? 'card';
$paymentMethod = match($selectedMethod) {
    'bizum' => PaymentMethod::BIZUM,
    'card' => PaymentMethod::CARD,
    default => null, // null = mostrar todos los métodos
};

try {
    $gateway = $manager->driver(PaymentProvider::REDSYS);
    
    // ¡FÍJATE! Ahora pasamos el paymentMethod
    $paymentRequest = new PaymentRequest(
        amount: 50.00,
        currency: 'EUR',
        orderId: 'REDSYS-' . time(),
        metadata: [
            'product_description' => 'Producto de ejemplo',
            'merchant_name' => 'Mi Tienda Online',
            'customer_name' => 'Cliente Test',
        ],
        returnUrl: 'http://localhost:8888/LEARN/DB/payments/pago-ok.php',
        cancelUrl: 'http://localhost:8888/LEARN/DB/payments/pago-error.php',
        notificationUrl: 'http://localhost:8888/LEARN/DB/payments/ejemplo-redsys-notification.php',
        paymentMethod: $paymentMethod  // ✨ NUEVO: Especificar método
    );
    
    $response = $gateway->initiate($paymentRequest);
    
    if ($response->isRedirect()) {
        $paymentData = $response->data;
        
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Redsys - Seleccionar Método de Pago</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    max-width: 800px;
                    margin: 50px auto;
                    padding: 20px;
                    background: #f5f5f5;
                }
                .container {
                    background: white;
                    padding: 30px;
                    border-radius: 10px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                }
                .method-selector {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 15px;
                    margin-bottom: 30px;
                }
                .method-card {
                    padding: 20px;
                    border: 2px solid #ddd;
                    border-radius: 8px;
                    text-align: center;
                    cursor: pointer;
                    transition: all 0.3s;
                    text-decoration: none;
                    color: #333;
                }
                .method-card:hover {
                    border-color: #667eea;
                    transform: translateY(-3px);
                    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                }
                .method-card.active {
                    border-color: #667eea;
                    background: #f0f4ff;
                }
                .method-icon {
                    font-size: 48px;
                    margin-bottom: 10px;
                }
                .info-box {
                    background: #e7f3ff;
                    padding: 20px;
                    border-radius: 8px;
                    margin-bottom: 20px;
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
                    border-top: 4px solid #E31B23;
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
                .code-box {
                    background: #2d2d2d;
                    color: #f8f8f2;
                    padding: 20px;
                    border-radius: 8px;
                    overflow-x: auto;
                    margin: 20px 0;
                }
            </style>
        </head>
        <body>
            <div class="container">
                <h1>🏦 Redsys - Métodos de Pago</h1>
                
                <?php if (!$paymentMethod): ?>
                    <!-- Selector de método -->
                    <div class="info-box">
                        <h3>Selecciona tu método de pago preferido:</h3>
                        <p>Redsys soporta múltiples métodos. Elige el que prefieras:</p>
                    </div>
                    
                    <div class="method-selector">
                        <a href="?method=card" class="method-card">
                            <div class="method-icon">💳</div>
                            <h3>Tarjeta</h3>
                            <p>Crédito o Débito</p>
                        </a>
                        
                        <a href="?method=bizum" class="method-card">
                            <div class="method-icon">📱</div>
                            <h3>Bizum</h3>
                            <p>Pago móvil instantáneo</p>
                        </a>
                    </div>
                    
                    <div class="code-box">
                        <h4 style="color: #f8f8f2; margin-top: 0;">💻 Código para especificar método:</h4>
                        <pre style="margin: 0;"><code>$paymentRequest = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'ORDER-123',
    paymentMethod: PaymentMethod::BIZUM  // ✨ Especificar método
);</code></pre>
                    </div>
                <?php else: ?>
                    <!-- Método seleccionado -->
                    <div class="payment-info">
                        <h3>Método Seleccionado: <?php echo $paymentMethod->label(); ?></h3>
                        <p><strong>Código Redsys:</strong> <?php echo $paymentMethod->getRedsysCode(); ?></p>
                        <p><strong>Importe:</strong> <?php echo $paymentRequest->amount; ?> €</p>
                        <p><strong>Pedido:</strong> <?php echo $paymentRequest->orderId; ?></p>
                    </div>
                    
                    <div class="info-box">
                        <h3>ℹ️ ¿Cómo funciona?</h3>
                        <?php if ($paymentMethod === PaymentMethod::BIZUM): ?>
                            <p>Con <strong>Bizum</strong>, serás redirigido a una página donde podrás:</p>
                            <ol>
                                <li>Introducir tu número de teléfono</li>
                                <li>Confirmar el pago en tu app bancaria</li>
                                <li>Volver automáticamente a la tienda</li>
                            </ol>
                        <?php else: ?>
                            <p>Con <strong>Tarjeta</strong>, serás redirigido a una página donde podrás:</p>
                            <ol>
                                <li>Introducir los datos de tu tarjeta</li>
                                <li>Confirmar el pago (puede requerir 3D Secure)</li>
                                <li>Volver automáticamente a la tienda</li>
                            </ol>
                        <?php endif; ?>
                    </div>
                    
                    <div class="redirect-box">
                        <div class="spinner"></div>
                        <p>Redirigiendo al TPV de Redsys...</p>
                    </div>
                    
                    <!-- Formulario generado -->
                    <?php echo $response->formHtml; ?>
                    
                    <script>
                        setTimeout(() => {
                            document.forms[0].submit();
                        }, 2000);
                    </script>
                    
                    <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <h4>📋 Códigos de Método de Pago Redsys:</h4>
                        <ul>
                            <li><code>T</code> - Solo tarjeta</li>
                            <li><code>z</code> - Bizum</li>
                            <li><code>C</code> - Todos los métodos disponibles</li>
                            <li><code>R</code> - Transferencia/Domiciliación</li>
                            <li><code>P</code> - iupay (si está habilitado)</li>
                        </ul>
                    </div>
                <?php endif; ?>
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

