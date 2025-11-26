<?php
/**
 * EJEMPLO COMPARATIVO: Uso de la nueva arquitectura con múltiples proveedores
 * 
 * Este ejemplo demuestra cómo el MISMO CÓDIGO funciona con diferentes proveedores
 * gracias a los DTOs y el patrón Strategy.
 */

require_once 'bootstrap.php';

use Luisalbertomurciasolivella\Payments\Services\Payments\PaymentManager;
use Luisalbertomurciasolivella\Payments\Enums\PaymentProvider;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;

// Configuración desde .env
$config = getPaymentConfig();
$manager = new PaymentManager($config);

// Función que funciona con CUALQUIER proveedor
function procesarPago(PaymentManager $manager, PaymentProvider $provider, array $orderData): array
{
    try {
        // 1. Obtener el gateway (funciona para cualquier proveedor)
        $gateway = $manager->driver($provider);
        
        // 2. Crear la solicitud (mismo DTO para todos)
        $request = new PaymentRequest(
            amount: $orderData['amount'],
            currency: $orderData['currency'],
            orderId: $orderData['order_id'],
            metadata: $orderData['metadata'] ?? [],
            returnUrl: $orderData['return_url'] ?? null,
            cancelUrl: $orderData['cancel_url'] ?? null,
            notificationUrl: $orderData['notification_url'] ?? null
        );
        
        // 3. Iniciar el pago (mismo método para todos)
        $response = $gateway->initiate($request);
        
        // 4. Manejar la respuesta según el tipo
        return [
            'success' => true,
            'provider' => $provider->value,
            'type' => $response->type->value,
            'data' => $response->data,
            'client_secret' => $response->clientSecret,
            'form_html' => $response->formHtml,
            'redirect_url' => $response->redirectUrl,
        ];
        
    } catch (\Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage(),
        ];
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Comparativa de Proveedores</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        h1 {
            text-align: center;
            color: #333;
        }
        .container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 30px;
        }
        .provider-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .provider-card h2 {
            margin-top: 0;
            padding-bottom: 10px;
            border-bottom: 3px solid;
        }
        .stripe h2 {
            color: #635BFF;
            border-color: #635BFF;
        }
        .redsys h2 {
            color: #E31B23;
            border-color: #E31B23;
        }
        .info-block {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
        }
        .info-block strong {
            color: #495057;
        }
        button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.3s;
        }
        .stripe button {
            background: #635BFF;
            color: white;
        }
        .stripe button:hover {
            background: #4f46e5;
        }
        .redsys button {
            background: #E31B23;
            color: white;
        }
        .redsys button:hover {
            background: #c41820;
        }
        .comparison {
            grid-column: 1 / -1;
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f8f9fa;
            font-weight: bold;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-api {
            background: #d4edda;
            color: #155724;
        }
        .badge-redirect {
            background: #fff3cd;
            color: #856404;
        }
        code {
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
    <h1>🚀 Sistema de Pagos Multi-Proveedor</h1>
    <p style="text-align: center; color: #666;">
        El <strong>mismo código PHP</strong> funciona con diferentes proveedores gracias a los DTOs
    </p>

    <div class="container">
        <!-- Stripe Card -->
        <div class="provider-card stripe">
            <h2>💳 Stripe</h2>
            
            <div class="info-block">
                <strong>Tipo de flujo:</strong> <span class="badge badge-api">API</span><br>
                <strong>Experiencia:</strong> Pago sin salir de tu web<br>
                <strong>Tecnología:</strong> JavaScript + API REST
            </div>
            
            <?php
            $stripeOrder = [
                'amount' => 50.00,
                'currency' => 'EUR',
                'order_id' => 'STRIPE-' . time(),
                'metadata' => [
                    'customer_email' => 'cliente@example.com',
                    'product' => 'Producto Premium'
                ]
            ];
            
            $stripeResult = procesarPago($manager, PaymentProvider::STRIPE, $stripeOrder);
            
            if ($stripeResult['success']) {
                echo "<div class='info-block'>";
                echo "<strong>✅ Gateway inicializado</strong><br>";
                echo "<strong>Tipo:</strong> " . $stripeResult['type'] . "<br>";
                echo "<strong>Client Secret:</strong> <code>" . substr($stripeResult['client_secret'], 0, 30) . "...</code><br>";
                echo "<strong>Payment ID:</strong> <code>" . $stripeResult['data']['id'] . "</code>";
                echo "</div>";
            }
            ?>
            
            <p style="font-size: 14px; color: #666;">
                Con Stripe, el usuario completa el pago <strong>en tu página</strong> 
                usando Stripe.js. No hay redirección.
            </p>
            
            <button onclick="window.location.href='ejemplo-stripe.php'">
                Ver Ejemplo Completo de Stripe →
            </button>
        </div>

        <!-- Redsys Card -->
        <div class="provider-card redsys" style="grid-column: 1;">
            <h2>🏦 Redsys</h2>
            
            <div class="info-block">
                <strong>Tipo de flujo:</strong> <span class="badge badge-redirect">REDIRECT</span><br>
                <strong>Experiencia:</strong> Redirección al banco<br>
                <strong>Tecnología:</strong> Formulario HTML + POST
            </div>
            
            <?php
            $redsysOrder = [
                'amount' => 50.00,
                'currency' => 'EUR',
                'order_id' => 'REDSYS-' . time(),
                'metadata' => [
                    'product_description' => 'Producto Premium',
                    'merchant_name' => 'Mi Tienda',
                    'customer_name' => 'Cliente Test'
                ],
                'return_url' => 'http://localhost:8888/LEARN/DB/payments/pago-ok.php',
                'cancel_url' => 'http://localhost:8888/LEARN/DB/payments/pago-error.php',
                'notification_url' => 'http://localhost:8888/LEARN/DB/payments/ejemplo-redsys-notification.php'
            ];
            
            $redsysResult = procesarPago($manager, PaymentProvider::REDSYS, $redsysOrder);
            
            if ($redsysResult['success']) {
                echo "<div class='info-block'>";
                echo "<strong>✅ Gateway inicializado</strong><br>";
                echo "<strong>Tipo:</strong> " . $redsysResult['type'] . "<br>";
                echo "<strong>Redirect URL:</strong> <code>" . $redsysResult['redirect_url'] . "</code><br>";
                echo "<strong>Order:</strong> <code>" . $redsysResult['data']['order'] . "</code>";
                echo "</div>";
            }
            ?>
            
            <p style="font-size: 14px; color: #666;">
                Con Redsys, el usuario es <strong>redirigido al TPV del banco</strong> 
                para completar el pago.
            </p>
            
            <button onclick="window.location.href='ejemplo-redsys.php'">
                Ver Ejemplo Completo de Redsys →
            </button>
        </div>

        <!-- PayPal Card -->
        <div class="provider-card" style="background: #f0f7ff; grid-column: 2;">
            <h2 style="color: #0070ba; border-color: #0070ba;">💙 PayPal</h2>
            
            <div class="info-block">
                <strong>Tipo de flujo:</strong> <span class="badge badge-redirect">REDIRECT</span><br>
                <strong>Experiencia:</strong> Redirección a PayPal<br>
                <strong>Tecnología:</strong> REST API + OAuth
            </div>
            
            <?php
            $paypalOrder = [
                'amount' => 50.00,
                'currency' => 'EUR',
                'order_id' => 'PAYPAL-' . time(),
                'metadata' => [
                    'description' => 'Producto Premium',
                    'brand_name' => 'Mi Tienda Online'
                ],
                'return_url' => 'http://localhost:8888/LEARN/DB/payments/pago-ok.php',
                'cancel_url' => 'http://localhost:8888/LEARN/DB/payments/pago-error.php'
            ];
            
            // Nota: Usaría credenciales demo
            echo "<div class='info-block'>";
            echo "<strong>✨ NUEVO PROVEEDOR</strong><br>";
            echo "<p>¡Añadido en solo 3 pasos!</p>";
            echo "<strong>Demuestra:</strong> Lo fácil que es extender el sistema<br>";
            echo "</div>";
            ?>
            
            <p style="font-size: 14px; color: #666;">
                Con PayPal, el usuario es <strong>redirigido a PayPal</strong> 
                para completar el pago de forma segura.
            </p>
            
            <button onclick="window.location.href='ejemplo-paypal.php'" style="background: #0070ba; border: none;">
                Ver Ejemplo Completo de PayPal →
            </button>
        </div>
    </div>

    <!-- Comparison Table -->
    <div class="comparison">
        <h2>📊 Comparativa Técnica</h2>
        <table>
            <thead>
                <tr>
                    <th>Característica</th>
                    <th>Stripe</th>
                    <th>Redsys</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>PaymentResponse.type</strong></td>
                    <td><code>PaymentType::API</code></td>
                    <td><code>PaymentType::REDIRECT</code></td>
                </tr>
                <tr>
                    <td><strong>Dato clave devuelto</strong></td>
                    <td><code>clientSecret</code></td>
                    <td><code>formHtml</code></td>
                </tr>
                <tr>
                    <td><strong>Usuario sale de tu web</strong></td>
                    <td>❌ NO</td>
                    <td>✅ SÍ</td>
                </tr>
                <tr>
                    <td><strong>JavaScript necesario</strong></td>
                    <td>✅ Obligatorio (Stripe.js)</td>
                    <td>⚠️ Opcional</td>
                </tr>
                <tr>
                    <td><strong>Método de confirmación</strong></td>
                    <td>Webhook (JSON)</td>
                    <td>POST callback (firmado)</td>
                </tr>
                <tr>
                    <td><strong>Consulta de estado</strong></td>
                    <td>✅ Soportado</td>
                    <td>❌ No soportado</td>
                </tr>
                <tr>
                    <td><strong>Reembolsos por API</strong></td>
                    <td>✅ Soportado</td>
                    <td>✅ REST API (tipo 3)</td>
                </tr>
                <tr>
                    <td><strong>Experiencia de usuario</strong></td>
                    <td>⭐⭐⭐⭐⭐</td>
                    <td>⭐⭐⭐</td>
                </tr>
                <tr>
                    <td><strong>Facilidad de integración</strong></td>
                    <td>⭐⭐⭐⭐⭐</td>
                    <td>⭐⭐</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="comparison">
        <h2>💻 El Mismo Código para Ambos</h2>
        <p>Gracias a los DTOs, el código PHP es <strong>idéntico</strong> para ambos proveedores:</p>
        
        <div style="background: #1e1e1e; color: #d4d4d4; padding: 25px; border-radius: 8px; overflow-x: auto; font-family: 'Consolas', 'Monaco', monospace; font-size: 14px; line-height: 1.8;">
            <div style="color: #6a9955;">// Funciona para STRIPE, REDSYS y cualquier futuro proveedor</div>
            <div><span style="color: #9cdcfe;">$gateway</span> = <span style="color: #9cdcfe;">$manager</span><span style="color: #d4d4d4;">-></span><span style="color: #dcdcaa;">driver</span>(<span style="color: #9cdcfe;">$provider</span>);</div>
            <div><span style="color: #9cdcfe;">$request</span> = <span style="color: #569cd6;">new</span> <span style="color: #4ec9b0;">PaymentRequest</span>(<span style="color: #9cdcfe;">$amount</span>, <span style="color: #9cdcfe;">$currency</span>, <span style="color: #9cdcfe;">$orderId</span>);</div>
            <div><span style="color: #9cdcfe;">$response</span> = <span style="color: #9cdcfe;">$gateway</span><span style="color: #d4d4d4;">-></span><span style="color: #dcdcaa;">initiate</span>(<span style="color: #9cdcfe;">$request</span>);</div>
            <div style="height: 10px;"></div>
            <div style="color: #6a9955;">// El DTO te dice cómo procesarlo</div>
            <div><span style="color: #c586c0;">if</span> (<span style="color: #9cdcfe;">$response</span><span style="color: #d4d4d4;">-></span><span style="color: #dcdcaa;">isApi</span>()) {</div>
            <div style="padding-left: 20px;"><span style="color: #6a9955;">// Stripe: usar clientSecret</span></div>
            <div style="padding-left: 20px;"><span style="color: #c586c0;">return</span> [<span style="color: #ce9178;">'client_secret'</span> => <span style="color: #9cdcfe;">$response</span><span style="color: #d4d4d4;">-></span><span style="color: #9cdcfe;">clientSecret</span>];</div>
            <div>}</div>
            <div style="height: 10px;"></div>
            <div><span style="color: #c586c0;">if</span> (<span style="color: #9cdcfe;">$response</span><span style="color: #d4d4d4;">-></span><span style="color: #dcdcaa;">isRedirect</span>()) {</div>
            <div style="padding-left: 20px;"><span style="color: #6a9955;">// Redsys: mostrar formulario</span></div>
            <div style="padding-left: 20px;"><span style="color: #569cd6;">echo</span> <span style="color: #9cdcfe;">$response</span><span style="color: #d4d4d4;">-></span><span style="color: #9cdcfe;">formHtml</span>;</div>
            <div>}</div>
        </div>
    </div>

    <div style="text-align: center; margin-top: 30px; padding: 20px; background: white; border-radius: 10px;">
        <h3>📚 Documentación Completa</h3>
        <p>
            <a href="README.md" style="margin: 0 10px; color: #635BFF;">README.md</a> |
            <a href="GUIA_RAPIDA.md" style="margin: 0 10px; color: #635BFF;">GUIA_RAPIDA.md</a> |
            <a href="ARQUITECTURA_CORRECTA.md" style="margin: 0 10px; color: #635BFF;">ARQUITECTURA_CORRECTA.md</a>
        </p>
    </div>
</body>
</html>

