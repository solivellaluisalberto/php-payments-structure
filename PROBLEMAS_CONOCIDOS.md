# ⚠️ Problemas Conocidos y Soluciones

## 🐛 PayPal SDK - Warnings de Deprecación

### Problema

Al usar PayPal con PHP 8.2+, aparecen warnings:

```
Deprecated: Creation of dynamic property PayPalCheckoutSdk\Core\PayPalHttpClient::$curlCls is deprecated
```

### Causa

El SDK oficial de PayPal (`paypal/paypal-checkout-sdk`) tiene un bug conocido:
- Crea propiedades dinámicas sin declararlas
- PHP 8.2+ marca esto como deprecated
- **NO es un error de nuestro código**, es del SDK

### Enlaces

- [GitHub Issue #1408](https://github.com/paypal/PayPal-PHP-SDK/issues/1408)
- [GitHub Issue #1415](https://github.com/paypal/PayPal-PHP-SDK/issues/1415)

### ✅ Solución 1: Suprimir Warnings (Temporal)

Añadir al inicio de tus archivos que usen PayPal:

```php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
```

O usar el archivo de configuración global:

```php
require_once 'config.php'; // Ya incluye la supresión
```

### ✅ Solución 2: Esperar Actualización

PayPal está trabajando en el fix. Mientras tanto:

```bash
# Seguir usando el SDK actual
composer require paypal/paypal-checkout-sdk

# Cuando se lance el fix:
composer update paypal/paypal-checkout-sdk
```

### ✅ Solución 3: Fork Community (Avanzado)

Existe un fork de la comunidad que ya tiene el fix:

```bash
# Añadir al composer.json
"repositories": [
    {
        "type": "vcs",
        "url": "https://github.com/usuario/paypal-php-sdk-fix"
    }
]
```

---

## 🎯 Recomendación Actual

**Usar Solución 1** (suprimir warnings):
- ✅ Los warnings no afectan la funcionalidad
- ✅ El código funciona perfectamente
- ✅ Es solo un problema cosmético
- ✅ PayPal lo arreglará en futuras versiones

---

## 🔍 Otros Posibles Issues

### Stripe - Webhooks

Si usas webhooks de Stripe, necesitas:

```php
// Verificar firma del webhook
$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'];
$endpoint_secret = 'whsec_...';

try {
    $event = \Stripe\Webhook::constructEvent(
        $payload, $sig_header, $endpoint_secret
    );
} catch(\Stripe\Exception\SignatureVerificationException $e) {
    // Firma inválida
    http_response_code(400);
    exit();
}
```

### Redsys - URLs Públicas

Para testing en local, Redsys no puede llamar a tu `notification_url` porque está en localhost.

**Soluciones:**

1. **ngrok** (Recomendado para testing)
```bash
ngrok http 8888
# Usar la URL pública que te da: https://xxxx.ngrok.io
```

2. **Servidor de staging**
```
https://tu-servidor-test.com/notification.php
```

3. **Revisar manualmente**
```php
// Simular notificación en local con datos de ejemplo
```

### PHP Memory Limit

Si trabajas con muchos pagos simultáneos:

```php
// En php.ini o al inicio del script
ini_set('memory_limit', '256M');
```

---

## 🔐 Seguridad

### ⚠️ NUNCA en Repositorio Público

```php
// ❌ MAL - Hardcoded
$key = 'sk_live_xxxxxxx';

// ✅ BIEN - Variables de entorno
$key = $_ENV['STRIPE_SECRET_KEY'];
```

### ✅ Usar .env en Producción

```bash
# .env (no subir a git)
STRIPE_SECRET_KEY=sk_live_...
REDSYS_SECRET_KEY=...
PAYPAL_CLIENT_SECRET=...
```

```php
// composer require vlucas/phpdotenv
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();
```

---

## 🧪 Testing

### Tarjetas de Prueba

Ya documentadas en README.md

### Sandbox PayPal

Crear cuentas de prueba en:
- [PayPal Sandbox](https://developer.paypal.com/dashboard/accounts)

---

## 📞 Soporte

### Stripe
- [Documentación](https://stripe.com/docs)
- [Soporte](https://support.stripe.com/)

### Redsys
- [Manual](https://pagosonline.redsys.es/desarrolladores.html)
- Contacto: Tu banco

### PayPal
- [Documentación](https://developer.paypal.com/docs/)
- [Foros](https://www.paypal-community.com/t5/Developer-s-Community/ct-p/developer)

---

## 🔄 Actualizaciones

Para mantener el sistema actualizado:

```bash
# Ver versiones actuales
composer show

# Actualizar dependencias
composer update

# Verificar problemas
composer diagnose
```

---

**Última actualización:** Noviembre 2025  
**Versión:** 2.3  
**Estado:** ✅ Producción Ready (con supresión de warnings de PayPal SDK)

