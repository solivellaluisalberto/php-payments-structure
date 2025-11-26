# 💳 Sistema de Pagos Multi-Proveedor

Sistema profesional de pagos con arquitectura DTOs y Strategy Pattern. Soporta **Stripe**, **Redsys** y **PayPal**.

## 🚀 Inicio Rápido

### 1. Instalar Dependencias

```bash
composer require sermepa/sermepa stripe/stripe-php paypal/paypal-checkout-sdk
```

### 2. Configurar Variables de Entorno

```bash
cp env.example .env
nano .env  # Añade tus credenciales
```

Ver guía completa: [`CONFIGURACION.md`](CONFIGURACION.md)

### 3. Usar

```php
require_once 'bootstrap.php';

$manager = new PaymentManager(getPaymentConfig());
$gateway = $manager->driver(PaymentProvider::STRIPE);

$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'ORDER-123'
);

$response = $gateway->initiate($request);

// API (Stripe): $response->clientSecret
// Redirección (Redsys/PayPal): $response->formHtml
```

---

## 📁 Estructura

```
src/
├── DTOs/                    # Data Transfer Objects
├── Enums/                   # PaymentProvider, PaymentMethod, etc
└── Services/Payments/       # PaymentGateway, StripeService, etc
```

---

## ✨ Características

| Característica | Descripción |
|----------------|-------------|
| **🎯 Multi-proveedor** | Stripe, Redsys, PayPal |
| **🔄 DTOs** | Transferencia de datos tipada |
| **⚙️ Strategy Pattern** | Fácil añadir proveedores |
| **🔐 Variables de entorno** | Configuración segura con `.env` |
| **✅ Type Safety** | PHP 8.1+ con tipos estrictos |
| **📝 Documentado** | Ejemplos y guías completas |

---

## 🎯 Proveedores Soportados

### Stripe
- ✅ Pago API moderno (sin redirección)
- ✅ Payment Intents
- ✅ Reembolsos automáticos
- 📄 Ejemplo: `ejemplo-stripe.php`

### Redsys
- ✅ TPV con redirección
- ✅ Múltiples métodos (Tarjeta, Bizum)
- ✅ Reembolsos vía API
- 📄 Ejemplo: `ejemplo-redsys.php`, `ejemplo-redsys-bizum.php`

### PayPal
- ✅ Checkout con redirección
- ✅ SDK oficial
- ✅ Sandbox y producción
- 📄 Ejemplo: `ejemplo-paypal.php`

---

## 📖 Documentación

| Archivo | Descripción |
|---------|-------------|
| [`CONFIGURACION.md`](CONFIGURACION.md) | Configuración del .env |
| [`ARQUITECTURA_CORRECTA.md`](ARQUITECTURA_CORRECTA.md) | Diseño y patrones |
| [`SEGURIDAD.md`](SEGURIDAD.md) | Mejores prácticas |
| [`CHANGELOG.md`](CHANGELOG.md) | Historial de versiones |
| [`PROBLEMAS_CONOCIDOS.md`](PROBLEMAS_CONOCIDOS.md) | Issues y soluciones |

### Documentación Específica Redsys
- [`REDSYS_METODOS_PAGO.md`](REDSYS_METODOS_PAGO.md) - Métodos de pago
- [`REDSYS_TIPOS_TRANSACCION.md`](REDSYS_TIPOS_TRANSACCION.md) - Tipos de transacción

---

## 🧪 Ejemplos

| Archivo | Descripción |
|---------|-------------|
| `ejemplo-stripe.php` | Pago con Stripe |
| `ejemplo-redsys.php` | Pago con Redsys |
| `ejemplo-paypal.php` | Pago con PayPal |
| `ejemplo-redsys-bizum.php` | Redsys con selector Bizum |
| `ejemplo-reembolso.php` | Reembolsos Stripe/Redsys |
| `ejemplo-comparativo.php` | Comparación de proveedores |

---

## 🏗️ Arquitectura

### DTOs (Data Transfer Objects)

```php
// Unifica requests de todos los proveedores
PaymentRequest(amount, currency, orderId, metadata)

// Respuesta adaptada al tipo de flujo
PaymentResponse(type: API|REDIRECT, clientSecret?, formHtml?)

// Resultado de operaciones
PaymentResult(success, status, message, transactionId)
```

### Strategy Pattern

```php
interface PaymentGateway {
    public function initiate(PaymentRequest): PaymentResponse;
    public function capture(string $paymentId): PaymentResult;
    public function refund(string $paymentId): PaymentResult;
    public function getStatus(string $paymentId): PaymentResult;
}
```

Cada proveedor implementa `PaymentGateway` con su lógica específica.

---

## 🔐 Seguridad

### ✅ Implementado
- ✅ Variables de entorno con `.env`
- ✅ `.gitignore` completo
- ✅ Sin credenciales hardcoded
- ✅ Validación estricta en servicios

### ⚠️ Antes de Producción
1. Revocar claves de test
2. Usar claves `live` en `.env`
3. Activar HTTPS
4. Configurar webhooks
5. Revisar checklist en [`SEGURIDAD.md`](SEGURIDAD.md)

---

## 🎓 Cómo Añadir un Proveedor

Ver guía completa: [`COMO_AÑADIR_PROVEEDORES.md`](COMO_AÑADIR_PROVEEDORES.md)

**Resumen:**
1. Crear clase que implemente `PaymentGateway`
2. Añadir al enum `PaymentProvider`
3. Registrar en `PaymentManager`
4. ¡Listo! Ya funciona con toda la arquitectura

---

## 📊 Comparación de Flujos

| Proveedor | Flujo | Integración | Reembolsos |
|-----------|-------|-------------|-----------|
| **Stripe** | API (mismo sitio) | client_secret | Automáticos |
| **Redsys** | Redirección (TPV) | formHtml | API REST |
| **PayPal** | Redirección | SDK oficial | API REST |

---

## 🧪 Testing

### Tarjetas de Prueba Stripe
```
4242 4242 4242 4242  → Éxito
4000 0000 0000 0002  → Rechazo
```

### Redsys Test
```
Merchant: 999008881
Secret: sq7HjrUOBfKmC576ILgskD5srU870gJ7
Tarjeta: 4548 8120 4940 0004
```

### PayPal Sandbox
Crear cuenta de prueba en: https://developer.paypal.com/dashboard/accounts

---

## ⚠️ Problemas Conocidos

### PayPal + PHP 8.2
El SDK de PayPal genera warnings de deprecación. Esto es un bug del SDK, no nuestro.

**Solución:** Los ejemplos incluyen `error_reporting()` para suprimir warnings.

Ver: [`PROBLEMAS_CONOCIDOS.md`](PROBLEMAS_CONOCIDOS.md)

---

## 🔄 Versiones

**Actual:** v2.5 - Sistema .env y validación estricta

Ver cambios completos: [`CHANGELOG.md`](CHANGELOG.md)

---

## 📞 Recursos

### Stripe
- [Documentación](https://stripe.com/docs)
- [API Keys](https://dashboard.stripe.com/apikeys)

### Redsys
- [Manual desarrolladores](https://pagosonline.redsys.es/desarrolladores.html)

### PayPal
- [Documentación](https://developer.paypal.com/docs/)
- [Dashboard](https://developer.paypal.com/dashboard/)

---

## 📄 Licencia

Proyecto educativo. Usa bajo tu responsabilidad.

---

**💡 TIP:** Empieza por `index.php` para ver todos los ejemplos y documentación disponible.
