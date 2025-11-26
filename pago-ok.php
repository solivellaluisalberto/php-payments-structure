<?php
/**
 * PÁGINA DE ÉXITO
 * 
 * El usuario llega aquí después de pagar en Redsys
 * cuando el pago ha sido exitoso.
 * 
 * IMPORTANTE: NO confíes en esta página para confirmar el pago.
 * Usa SIEMPRE la notificación (redsys-notification.php) para 
 * actualizar tu base de datos.
 */
?>
<!DOCTYPE html>
<html>
<head>
    <title>¡Pago Completado!</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            text-align: center;
        }
        .success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
        .info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="success">
        <div class="icon">✅</div>
        <h1>¡Pago Completado con Éxito!</h1>
        <p>Tu pago ha sido procesado correctamente.</p>
        <p>En breve recibirás un email de confirmación.</p>
    </div>
    
    <div class="info">
        <h3>⚠️ Nota para el desarrollador:</h3>
        <p>Esta página solo muestra un mensaje al usuario. La confirmación real del pago debe procesarse en <code>redsys-notification.php</code> que es llamado por el servidor de Redsys.</p>
        <p>NUNCA confíes en esta página para actualizar el estado del pedido, ya que el usuario podría manipular la URL.</p>
    </div>
    
    <a href="/" class="btn">Volver a la tienda</a>
</body>
</html>

