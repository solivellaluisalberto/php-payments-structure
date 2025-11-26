<?php
/**
 * EJEMPLO: Reembolsos con Stripe y Redsys
 * 
 * Este ejemplo muestra cómo hacer reembolsos/devoluciones con ambos proveedores.
 */

require_once 'bootstrap.php';

use Luisalbertomurciasolivella\Payments\Services\Payments\PaymentManager;
use Luisalbertomurciasolivella\Payments\Enums\PaymentProvider;

// Configuración desde .env
$config = getPaymentConfig();
$manager = new PaymentManager($config);

// Obtener datos del formulario
$provider = $_POST['provider'] ?? null;
$paymentId = $_POST['payment_id'] ?? null;
$amount = isset($_POST['amount']) && $_POST['amount'] !== '' ? (float)$_POST['amount'] : null;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reembolsos / Devoluciones</title>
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
        h1 {
            color: #333;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        input, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        button {
            background: #667eea;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
        }
        button:hover {
            background: #5568d3;
        }
        .result {
            margin-top: 20px;
            padding: 15px;
            border-radius: 5px;
        }
        .success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .providers {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        .provider-card {
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            text-align: center;
        }
        .provider-card h3 {
            margin-top: 0;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>💰 Reembolsos / Devoluciones</h1>
        
        <div class="info">
            <h3>ℹ️ Información Importante</h3>
            <ul>
                <li><strong>Stripe:</strong> Reembolsos instantáneos vía API REST</li>
                <li><strong>Redsys:</strong> Devoluciones usando tipo de transacción <code>3</code> vía REST API</li>
                <li>Los reembolsos pueden ser <strong>totales</strong> (sin importe) o <strong>parciales</strong> (con importe)</li>
            </ul>
        </div>

        <?php if (!$provider || !$paymentId): ?>
            
            <!-- Formulario para seleccionar proveedor y payment ID -->
            <form method="POST">
                <div class="form-group">
                    <label for="provider">Proveedor de Pago:</label>
                    <select name="provider" id="provider" required>
                        <option value="">-- Selecciona un proveedor --</option>
                        <option value="stripe">Stripe</option>
                        <option value="redsys">Redsys</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="payment_id">ID del Pago / Pedido:</label>
                    <input 
                        type="text" 
                        name="payment_id" 
                        id="payment_id" 
                        placeholder="Ej: pi_xxxxx (Stripe) o 000123456789 (Redsys)"
                        required
                    >
                    <small style="color: #666;">
                        Para Stripe: Payment Intent ID (pi_xxxx)<br>
                        Para Redsys: Número de pedido original (12 dígitos)
                    </small>
                </div>

                <div class="form-group">
                    <label for="amount">Importe a Devolver (opcional):</label>
                    <input 
                        type="number" 
                        name="amount" 
                        id="amount" 
                        step="0.01"
                        placeholder="Dejar vacío para devolución total"
                    >
                    <small style="color: #666;">
                        Si no especificas importe, se hará una devolución total
                    </small>
                </div>

                <button type="submit">Procesar Reembolso</button>
            </form>

            <div class="providers">
                <div class="provider-card">
                    <h3>💳 Stripe</h3>
                    <p>Reembolsos instantáneos</p>
                    <p><small>Se devuelve automáticamente a la tarjeta del cliente</small></p>
                </div>
                <div class="provider-card">
                    <h3>🏦 Redsys</h3>
                    <p>Devoluciones vía REST</p>
                    <p><small>Tipo de transacción: 3</small></p>
                </div>
            </div>

        <?php else:
            
            // Procesar el reembolso
            try {
                $providerEnum = PaymentProvider::from($provider);
                $gateway = $manager->driver($providerEnum);
                
                // Ejecutar reembolso
                $result = $gateway->refund($paymentId, $amount);
                
                $resultClass = $result->success ? 'success' : 'error';
                $icon = $result->success ? '✅' : '❌';
                
                ?>
                <div class="result <?php echo $resultClass; ?>">
                    <h2><?php echo $icon; ?> Resultado del Reembolso</h2>
                    
                    <p><strong>Proveedor:</strong> <?php echo ucfirst($provider); ?></p>
                    <p><strong>Estado:</strong> <?php echo $result->status; ?></p>
                    <p><strong>Payment ID:</strong> <?php echo $result->paymentId ?? 'N/A'; ?></p>
                    
                    <?php if ($result->transactionId): ?>
                        <p><strong>Transaction ID:</strong> <?php echo $result->transactionId; ?></p>
                    <?php endif; ?>
                    
                    <p><strong>Mensaje:</strong> <?php echo $result->message; ?></p>
                    
                    <?php if ($amount): ?>
                        <p><strong>Importe devuelto:</strong> <?php echo number_format($amount, 2); ?> €</p>
                    <?php else: ?>
                        <p><strong>Tipo:</strong> Devolución total</p>
                    <?php endif; ?>
                    
                    <?php if (!empty($result->data)): ?>
                        <details style="margin-top: 15px;">
                            <summary style="cursor: pointer; font-weight: bold;">Ver datos completos</summary>
                            <pre style="background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; margin-top: 10px;"><?php echo json_encode($result->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); ?></pre>
                        </details>
                    <?php endif; ?>
                </div>
                
                <button onclick="window.location.href='ejemplo-reembolso.php'" style="margin-top: 20px;">
                    Hacer otro reembolso
                </button>
                <?php
                
            } catch (\Exception $e) {
                ?>
                <div class="result error">
                    <h2>❌ Error</h2>
                    <p><?php echo htmlspecialchars($e->getMessage()); ?></p>
                </div>
                
                <button onclick="window.location.href='ejemplo-reembolso.php'" style="margin-top: 20px;">
                    Volver
                </button>
                <?php
            }
            
        endif; ?>

        <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
            <h3>📝 Notas Técnicas:</h3>
            <ul style="color: #666;">
                <li><strong>Stripe:</strong> Usa la API <code>refunds.create()</code></li>
                <li><strong>Redsys:</strong> Usa tipo de transacción <code>3</code> (Devolución) vía REST</li>
                <li>Los reembolsos pueden tardar varios días en reflejarse en la cuenta del cliente</li>
                <li>Redsys también soporta tipo <code>34</code> (Devolución sin original)</li>
            </ul>
        </div>
    </div>
</body>
</html>

