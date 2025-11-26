# 🚀 Guía Rápida - Nueva Arquitectura

## 📋 Lo que se ha Implementado

✅ **DTOs (Data Transfer Objects)**
- `PaymentRequest` - Datos de entrada unificados
- `PaymentResponse` - Respuesta adaptada al tipo de flujo
- `PaymentResult` - Resultado de operaciones

✅ **Interfaz Unificada**
- `PaymentGateway` - Contrato común para todos los proveedores

✅ **Servicios Implementados**
- `StripePaymentService` - Integración completa con Stripe
- `RedsysPaymentService` - Integración completa con Redsys

✅ **Factory Pattern**
- `PaymentManager` - Gestiona la creación de gateways con caché

---

## 🎯 Cómo Empezar en 3 Pasos

### 1️⃣ Configura tus credenciales

```php
$config = [
    'stripe' => [
        'api_key' => 'tu_clave_stripe',
    ],
    'redsys' => [
        'merchant_code' => 'tu_codigo_comercio',
        'secret_key' => 'tu_clave_secreta',
        'terminal' => '1',
        'environment' => 'test', // o 'live'
    ]
];
```

### 2️⃣ Crea el manager

```php
$manager = new PaymentManager($config);
```

### 3️⃣ Usa cualquier gateway

```php
// Elige el proveedor
$gateway = $manager->driver(PaymentProvider::STRIPE);
// o
$gateway = $manager->driver(PaymentProvider::REDSYS);

// Crea la solicitud
$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'ORDER-123'
);

// Inicia el pago
$response = $gateway->initiate($request);

// Maneja según el tipo
if ($response->isApi()) {
    // Stripe: usa $response->clientSecret en tu frontend
    echo json_encode(['client_secret' => $response->clientSecret]);
}

if ($response->isRedirect()) {
    // Redsys: muestra el formulario
    echo $response->formHtml;
}
```

---

## 📂 Archivos Listos para Probar

### 🔵 Stripe
**Archivo:** `ejemplo-stripe.php`
```bash
http://localhost:8888/LEARN/DB/payments/ejemplo-stripe.php
```
- Frontend completo con Stripe.js
- Formulario de tarjeta integrado
- Procesamiento en tiempo real

### 🔴 Redsys
**Archivo:** `ejemplo-redsys.php`
```bash
http://localhost:8888/LEARN/DB/payments/ejemplo-redsys.php
```
- Redirección automática al TPV
- Formulario pre-firmado
- Callback automático

**Archivo de callback:** `ejemplo-redsys-notification.php`
- Recibe notificaciones del servidor
- Verifica firma de seguridad
- Genera log en `redsys_notifications.log`

---

## 🔄 Flujo de Cada Proveedor

### Stripe (Flujo API)
```
1. Backend: initiate() → devuelve client_secret
2. Frontend: Stripe.js confirma el pago con client_secret
3. Usuario: Completa el pago EN TU PÁGINA
4. Backend: Recibe webhook de confirmación
```

### Redsys (Flujo Redirect)
```
1. Backend: initiate() → devuelve formHtml
2. Frontend: Auto-envía formulario → redirige a Redsys
3. Usuario: Completa el pago EN LA PÁGINA DEL BANCO
4. Banco: Redirige de vuelta a tu web
5. Backend: Recibe notificación en callback
```

---

## 🆚 Diferencias Clave

| Aspecto | Stripe | Redsys |
|---------|--------|--------|
| **PaymentResponse.type** | `PaymentType::API` | `PaymentType::REDIRECT` |
| **Datos clave** | `clientSecret` | `formHtml` |
| **Usuario sale de tu web** | ❌ NO | ✅ SÍ |
| **JavaScript necesario** | ✅ Obligatorio | ⚠️ Opcional |
| **Confirmación** | Webhook | POST callback |

---

## 🎨 Ventajas del Diseño Actual

### 1. **Mismo código, diferentes flujos**
```php
// Funciona para CUALQUIER proveedor
function procesarPago(PaymentProvider $provider) {
    $gateway = $manager->driver($provider);
    $response = $gateway->initiate($request);
    
    // El DTO te dice cómo manejarlo
    return $response->isApi() 
        ? renderStripeForm($response->clientSecret)
        : renderRedirectForm($response->formHtml);
}
```

### 2. **Fácil de extender**
```php
// Añadir PayPal es solo crear una nueva clase
class PayPalPaymentService implements PaymentGateway {
    public function initiate(PaymentRequest $request): PaymentResponse {
        // Lógica de PayPal
    }
}

// Y añadirlo al manager
PaymentProvider::PAYPAL => new PayPalPaymentService()
```

### 3. **Type-safe**
```php
// El IDE autocompleta todo
$response->type;         // PaymentType enum
$response->clientSecret; // string|null
$response->formHtml;     // string|null

// Imposible meter un tipo incorrecto
$request = new PaymentRequest(
    amount: "cincuenta", // ❌ Error de tipo
    amount: 50.00,       // ✅ Correcto
);
```

---

## 🔧 Operaciones Adicionales

### Consultar estado de un pago
```php
$result = $gateway->getStatus($paymentId);

if ($result->success) {
    echo "Estado: " . $result->status;
    echo "ID Transacción: " . $result->transactionId;
}
```

### Hacer un reembolso
```php
// Reembolso total
$result = $gateway->refund($paymentId);

// Reembolso parcial
$result = $gateway->refund($paymentId, 25.00);
```

### Capturar un pago (Stripe)
```php
$result = $gateway->capture($paymentId);
```

---

## 📝 Notas Importantes

### ⚠️ Redsys Limitations
```php
// Redsys NO soporta consulta de estado por API
$result = $gateway->getStatus($paymentId);
// Devuelve: status = 'not_supported'

// ✅ Redsys SÍ soporta reembolsos vía REST API (tipo transacción 3)
$result = $gateway->refund($paymentId);        // Devolución total
$result = $gateway->refund($paymentId, 25.00); // Devolución parcial
```

### ✅ Stripe Full Support
```php
// Stripe soporta todas las operaciones
$gateway->initiate($request);   // ✅
$gateway->getStatus($id);       // ✅
$gateway->capture($id);         // ✅
$gateway->refund($id);          // ✅
```

### ✅ Redsys Partial Support
```php
// Redsys soporta algunas operaciones
$gateway->initiate($request);   // ✅ Redirección
$gateway->getStatus($id);       // ❌ No soportado
$gateway->capture($id);         // ❌ No aplicable (captura automática)
$gateway->refund($id);          // ✅ REST API (tipo 3)
```

---

## 🐛 Debug y Logging

### Redsys
- Log automático en: `redsys_notifications.log`
- Incluye todos los datos POST recibidos
- Marca si la firma es válida

### Stripe
- Usa excepciones claras
- Logs en `$result->message`
- Datos completos en `$result->data`

---

## 📚 Archivos de Referencia

- `README.md` - Documentación completa
- `ARQUITECTURA_CORRECTA.md` - Explicación del diseño
- `pago-ok.php` - Página de éxito
- `pago-error.php` - Página de error

---

## 🎓 Próximos Pasos

1. ✅ Prueba los ejemplos con tarjetas de test
2. ✅ Revisa los logs para entender el flujo
3. 🔧 Adapta a tu base de datos
4. 🚀 Implementa webhooks de Stripe
5. 🔐 Configura HTTPS en producción

---

**¿Dudas?** Revisa `ARQUITECTURA_CORRECTA.md` para entender el diseño completo.

