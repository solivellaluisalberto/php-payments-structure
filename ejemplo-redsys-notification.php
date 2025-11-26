<?php
/**
 * CALLBACK DE REDSYS - Usando la nueva arquitectura con DTOs
 * 
 * Este archivo recibe y procesa las notificaciones del servidor de Redsys.
 */

require_once 'bootstrap.php';

use Luisalbertomurciasolivella\Payments\Services\Payments\PaymentManager;
use Luisalbertomurciasolivella\Payments\Enums\PaymentProvider;

// Log para debugging
$logFile = __DIR__ . '/redsys_notifications.log';

function logNotification(string $message): void
{
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

logNotification("=== NUEVA NOTIFICACIÓN RECIBIDA ===");
logNotification("POST data: " . json_encode($_POST, JSON_PRETTY_PRINT));

try {
    // Validar que vengan los datos
    if (empty($_POST)) {
        throw new \Exception('No se recibieron datos POST');
    }
    
    // Configuración
    $config = [
        'redsys' => [
            'merchant_code' => '999008881',
            'secret_key' => 'sq7HjrUOBfKmC576ILgskD5srU870gJ7',
            'terminal' => '1',
            'environment' => 'test',
        ]
    ];
    
    $manager = new PaymentManager($config);
    $redsysGateway = $manager->driver(PaymentProvider::REDSYS);
    
    // Procesar la notificación
    $result = $redsysGateway->handleNotification($_POST);
    
    if ($result->success) {
        // ✅ PAGO EXITOSO
        logNotification("✅ PAGO EXITOSO");
        logNotification("Payment ID: " . $result->paymentId);
        logNotification("Transaction ID: " . $result->transactionId);
        logNotification("Status: " . $result->status);
        logNotification("Message: " . $result->message);
        logNotification("Data: " . json_encode($result->data, JSON_PRETTY_PRINT));
        
        // Aquí deberías:
        // 1. Actualizar el estado del pedido en tu base de datos
        // 2. Enviar email de confirmación
        // 3. Activar servicios/productos
        
        // Ejemplo de actualización en base de datos (pseudocódigo):
        /*
        $pdo = new PDO(...);
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'paid',
                payment_method = 'redsys',
                transaction_id = ?,
                paid_at = NOW()
            WHERE order_id = ?
        ");
        $stmt->execute([$result->transactionId, $result->paymentId]);
        */
        
        // Responder a Redsys con código 200
        http_response_code(200);
        echo "OK";
        
    } else {
        // ❌ PAGO RECHAZADO O ERROR
        logNotification("❌ PAGO RECHAZADO");
        logNotification("Payment ID: " . ($result->paymentId ?? 'N/A'));
        logNotification("Status: " . $result->status);
        logNotification("Message: " . $result->message);
        
        // Aquí deberías:
        // 1. Marcar el pedido como fallido
        // 2. Notificar al cliente
        // 3. Liberar stock
        
        http_response_code(200);
        echo "PAYMENT_FAILED";
    }
    
} catch (\Exception $e) {
    logNotification("⚠️ ERROR: " . $e->getMessage());
    logNotification("Stack trace: " . $e->getTraceAsString());
    
    http_response_code(500);
    echo "ERROR";
}

logNotification("=== FIN DE NOTIFICACIÓN ===\n");

