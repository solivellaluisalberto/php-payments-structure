<?php
/**
 * ÍNDICE PRINCIPAL - Sistema de Pagos Multi-Proveedor
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Pagos - Arquitectura DTO</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            font-size: 2.5em;
            color: #333;
            margin-bottom: 10px;
        }
        .header p {
            color: #666;
            font-size: 1.2em;
        }
        .badge {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            margin: 5px;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
        }
        .card h3 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 1.5em;
        }
        .card p {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        .card-icon {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        .btn {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 12px 24px;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s;
            margin-top: 10px;
        }
        .btn:hover {
            background: #5568d3;
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }
        .section h2 {
            color: #333;
            margin-bottom: 20px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        .doc-list {
            list-style: none;
        }
        .doc-list li {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .doc-list a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .doc-list a:hover {
            color: #5568d3;
        }
        .doc-list span {
            color: #999;
            font-size: 0.9em;
        }
        .feature-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .feature {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        .feature strong {
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="card-icon">🚀</div>
            <h1>Sistema de Pagos Multi-Proveedor</h1>
            <p>Arquitectura profesional con DTOs y Strategy Pattern</p>
            <div>
                <span class="badge">PHP 8.1+</span>
                <span class="badge">DTOs</span>
                <span class="badge">Strategy Pattern</span>
                <span class="badge">Type-Safe</span>
            </div>
        </div>

        <!-- Ejemplos Interactivos -->
        <div class="section">
            <h2>🎯 Ejemplos Interactivos</h2>
            <div class="grid">
                <div class="card">
                    <div class="card-icon">💳</div>
                    <h3>Stripe</h3>
                    <p>Pago moderno con API. El usuario completa el pago sin salir de tu página.</p>
                    <p><strong>Flujo:</strong> API REST + JavaScript</p>
                    <a href="ejemplo-stripe.php" class="btn">Probar Stripe →</a>
                </div>

                <div class="card">
                    <div class="card-icon">🏦</div>
                    <h3>Redsys</h3>
                    <p>Pago tradicional con redirección al TPV del banco.</p>
                    <p><strong>Flujo:</strong> Redirección + Callback</p>
                    <a href="ejemplo-redsys.php" class="btn">Probar Redsys →</a>
                </div>

                <div class="card">
                    <div class="card-icon">📱</div>
                    <h3>Redsys + Bizum</h3>
                    <p>Redsys con selección de método de pago (Tarjeta o Bizum).</p>
                    <p><strong>Novedad:</strong> Múltiples métodos</p>
                    <a href="ejemplo-redsys-bizum.php" class="btn" style="background: #00a19c;">Probar Bizum →</a>
                </div>

                <div class="card">
                    <div class="card-icon">💙</div>
                    <h3>PayPal</h3>
                    <p>¡NUEVO! Ejemplo de lo fácil que es añadir proveedores.</p>
                    <p><strong>Extensibilidad:</strong> Solo 3 pasos</p>
                    <a href="ejemplo-paypal.php" class="btn" style="background: #0070ba;">Probar PayPal →</a>
                </div>

                <div class="card">
                    <div class="card-icon">⚖️</div>
                    <h3>Comparativa</h3>
                    <p>Comparación visual de ambos proveedores en una sola página.</p>
                    <p><strong>Ver:</strong> Diferencias técnicas y de UX</p>
                    <a href="ejemplo-comparativo.php" class="btn btn-secondary">Ver Comparación →</a>
                </div>
                
                <div class="card">
                    <div class="card-icon">💰</div>
                    <h3>Reembolsos</h3>
                    <p>Aprende cómo hacer devoluciones con Stripe y Redsys.</p>
                    <p><strong>Soporte:</strong> Ambos proveedores vía API</p>
                    <a href="ejemplo-reembolso.php" class="btn btn-secondary">Probar Reembolsos →</a>
                </div>
            </div>
        </div>

        <!-- Características -->
        <div class="section">
            <h2>✨ Características Principales</h2>
            <div class="feature-list">
                <div class="feature">
                    <strong>📦 DTOs</strong><br>
                    <span style="color: #666;">Data Transfer Objects para tipado estricto</span>
                </div>
                <div class="feature">
                    <strong>🎯 Strategy Pattern</strong><br>
                    <span style="color: #666;">Mismo código para múltiples proveedores</span>
                </div>
                <div class="feature">
                    <strong>🏭 Factory Pattern</strong><br>
                    <span style="color: #666;">PaymentManager con caché de instancias</span>
                </div>
                <div class="feature">
                    <strong>💉 Dependency Injection</strong><br>
                    <span style="color: #666;">Configuración flexible e inyectable</span>
                </div>
                <div class="feature">
                    <strong>🔒 Type Safety</strong><br>
                    <span style="color: #666;">PHP 8.1+ con tipos estrictos</span>
                </div>
                <div class="feature">
                    <strong>🧪 Testeable</strong><br>
                    <span style="color: #666;">Fácil de mockear y testear</span>
                </div>
            </div>
        </div>

        <!-- Arquitectura -->
        <div class="section">
            <h2>🏗️ Arquitectura</h2>
            <div class="grid">
                <div class="card">
                    <h3>📦 DTOs</h3>
                    <ul style="color: #666; line-height: 2;">
                        <li>✓ PaymentRequest</li>
                        <li>✓ PaymentResponse</li>
                        <li>✓ PaymentResult</li>
                    </ul>
                </div>
                <div class="card">
                    <h3>⚙️ Services</h3>
                    <ul style="color: #666; line-height: 2;">
                        <li>✓ PaymentGateway (interface)</li>
                        <li>✓ PaymentManager (factory)</li>
                        <li>✓ StripePaymentService</li>
                        <li>✓ RedsysPaymentService</li>
                        <li>✓ PayPalPaymentService</li>
                    </ul>
                </div>
                <div class="card">
                    <h3>🏷️ Enums</h3>
                    <ul style="color: #666; line-height: 2;">
                        <li>✓ PaymentProvider</li>
                        <li>✓ PaymentMethod</li>
                        <li>✓ PaymentState</li>
                        <li>✓ PaymentType</li>
                    </ul>
                </div>
            </div>
            
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid #4CAF50;">
                <strong>💡 Patrón Strategy:</strong> Cada proveedor implementa <code>PaymentGateway</code> con su lógica específica.<br>
                <strong>🏭 Factory Pattern:</strong> <code>PaymentManager</code> crea y cachea las instancias de servicios.<br>
                <strong>💉 Dependency Injection:</strong> Configuración desde <code>.env</code> inyectada en constructores.
            </div>
        </div>

        

        <!-- Código de Ejemplo -->
        <div class="section">
            <h2>💻 Uso Básico</h2>
            <pre style="background: #2d2d2d; color: #f8f8f2; padding: 20px; border-radius: 8px; overflow-x: auto;"><code>// 1. Configurar el manager
$manager = new PaymentManager([
    'stripe' => ['api_key' => 'sk_test_...'],
    'redsys' => ['merchant_code' => '999008881', ...]
]);

// 2. Elegir proveedor
$gateway = $manager->driver(PaymentProvider::STRIPE);

// 3. Crear solicitud
$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'ORDER-123'
);

// 4. Iniciar pago
$response = $gateway->initiate($request);

// 5. Manejar según el tipo
if ($response->isApi()) {
    // Stripe: usar clientSecret
    echo $response->clientSecret;
}

if ($response->isRedirect()) {
    // Redsys: mostrar formulario
    echo $response->formHtml;
}</code></pre>
        </div>

        <!-- Footer -->
        <div style="text-align: center; color: white; margin-top: 30px; padding: 20px;">
            <p>Desarrollado como proyecto educativo</p>
            <p style="margin-top: 10px;">
                <a href="https://stripe.com/docs" style="color: white; margin: 0 10px;">Docs Stripe</a> |
                <a href="https://pagosonline.redsys.es/desarrolladores.html" style="color: white; margin: 0 10px;">Docs Redsys</a>
            </p>
        </div>
    </div>
</body>
</html>

