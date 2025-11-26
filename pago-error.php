<?php
/**
 * PÁGINA DE ERROR
 * 
 * El usuario llega aquí cuando cancela el pago
 * o cuando hay un error en Redsys.
 */
?>
<!DOCTYPE html>
<html>
<head>
    <title>Pago Cancelado</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            text-align: center;
        }
        .error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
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
            background: #dc3545;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px;
        }
        .btn-secondary {
            background: #6c757d;
        }
    </style>
</head>
<body>
    <div class="error">
        <div class="icon">❌</div>
        <h1>Pago Cancelado</h1>
        <p>No se pudo completar el pago.</p>
        <p>Puedes intentarlo de nuevo o contactar con soporte.</p>
    </div>
    
    <a href="/" class="btn btn-secondary">Volver a la tienda</a>
    <a href="/checkout" class="btn">Intentar de nuevo</a>
</body>
</html>

