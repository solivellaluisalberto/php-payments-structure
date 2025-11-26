# 🚀 Cómo Añadir un Nuevo Proveedor de Pago

## 🎯 Ejemplo Real: Añadiendo PayPal

Acabamos de añadir PayPal al sistema en **solo 3 pasos**. Aquí te mostramos exactamente cómo:

---

## Paso 1: Añadir al Enum (30 segundos)

### Archivo: `src/Enums/PaymentProvider.php`

```php
enum PaymentProvider: string
{
    case STRIPE = 'stripe';
    case REDSYS = 'redsys';
    case PAYPAL = 'paypal';  // ✨ AÑADIDO
    case CASH = 'cash';

    public function label(): string
    {
        return match($this) {
            self::STRIPE => 'Stripe',
            self::REDSYS => 'Redsys',
            self::PAYPAL => 'PayPal',  // ✨ AÑADIDO
            self::CASH => 'Efectivo',
        };
    }
}
```

**Total:** 2 líneas añadidas ✅

---

## Paso 2: Crear el Servicio (10-30 minutos)

### Archivo: `src/Services/Payments/PayPalPaymentService.php`

```php
class PayPalPaymentService implements PaymentGateway
{
    // 1. Constructor con configuración
    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        ?string $environment = null
    ) {
        $this->clientId = $clientId ?? 'default_value';
        // ...
    }

    // 2. Implementar initiate() - OBLIGATORIO
    public function initiate(PaymentRequest $request): PaymentResponse
    {
        // Lógica específica de PayPal
        // ...
        
        return new PaymentResponse(
            type: PaymentType::REDIRECT,  // PayPal usa redirección
            data: [...],
            redirectUrl: $approveUrl,
            formHtml: $this->generateForm($approveUrl)
        );
    }

    // 3. Implementar capture() - OBLIGATORIO
    public function capture(string $paymentId): PaymentResult
    {
        // Lógica de captura
        // ...
    }

    // 4. Implementar refund() - OBLIGATORIO
    public function refund(string $paymentId, ?float $amount = null): PaymentResult
    {
        // Lógica de reembolso
        // ...
    }

    // 5. Implementar getStatus() - OBLIGATORIO
    public function getStatus(string $paymentId): PaymentResult
    {
        // Lógica de consulta
        // ...
    }
}
```

**Métodos obligatorios:** 4 (define la interfaz `PaymentGateway`)  
**Total:** ~250 líneas (dependiendo de la complejidad) ✅

---

## Paso 3: Registrar en PaymentManager (2 minutos)

### Archivo: `src/Services/Payments/PaymentManager.php`

```php
public function driver(PaymentProvider $provider): PaymentGateway
{
    // Caché...
    
    $gateway = match($provider) {
        PaymentProvider::STRIPE => $this->createStripeGateway(),
        PaymentProvider::REDSYS => $this->createRedsysGateway(),
        PaymentProvider::PAYPAL => $this->createPayPalGateway(),  // ✨ AÑADIDO
        PaymentProvider::CASH => throw new \Exception('...'),
    };
    
    // ...
}

// ✨ AÑADIDO - Método factory
private function createPayPalGateway(): PayPalPaymentService
{
    return new PayPalPaymentService(
        clientId: $this->config['paypal']['client_id'] ?? null,
        clientSecret: $this->config['paypal']['client_secret'] ?? null,
        environment: $this->config['paypal']['environment'] ?? null
    );
}
```

**Total:** 1 línea en match + 1 método factory ✅

---

## ✅ ¡Listo! Ahora funciona

```php
// ¡El mismo código funciona para PayPal!
$gateway = $manager->driver(PaymentProvider::PAYPAL);
$response = $gateway->initiate($request);

if ($response->isRedirect()) {
    echo $response->formHtml;
}
```

---

## 🎯 Resumen de Esfuerzo

| Paso | Tiempo Estimado | Dificultad |
|------|----------------|-----------|
| 1. Añadir enum | 30 segundos | ⭐ Trivial |
| 2. Crear servicio | 10-30 minutos | ⭐⭐⭐ Medio |
| 3. Registrar en manager | 2 minutos | ⭐ Trivial |
| **TOTAL** | **15-35 minutos** | **⭐⭐ Fácil** |

---

## 💡 Consejos para Implementar tu Proveedor

### 1. Identifica el Tipo de Flujo

**¿Tu proveedor usa API moderna (JavaScript)?**
```php
return new PaymentResponse(
    type: PaymentType::API,
    clientSecret: $secret  // Para el frontend
);
```

**¿Tu proveedor usa redirección?**
```php
return new PaymentResponse(
    type: PaymentType::REDIRECT,
    redirectUrl: $url,
    formHtml: $formHtml
);
```

### 2. Usa los DTOs

```php
// PaymentRequest - entrada unificada
$request->amount;      // float
$request->currency;    // string
$request->orderId;     // string
$request->metadata;    // array
$request->returnUrl;   // ?string
$request->cancelUrl;   // ?string

// PaymentResponse - salida adaptativa
new PaymentResponse(
    type: PaymentType::API | PaymentType::REDIRECT,
    data: [...],  // Datos específicos del proveedor
    // Según el tipo:
    clientSecret: ...,  // Para API
    redirectUrl: ...,   // Para Redirect
    formHtml: ...,      // Para Redirect
);

// PaymentResult - resultado de operaciones
new PaymentResult(
    success: true|false,
    status: 'succeeded',
    paymentId: $id,
    transactionId: $txId,
    message: 'Mensaje descriptivo',
    data: [...]  // Datos completos
);
```

### 3. Maneja Errores Graciosamente

```php
try {
    // Tu lógica
} catch (ProveedorException $e) {
    return new PaymentResult(
        success: false,
        status: 'error',
        message: $e->getMessage()
    );
}
```

---

## 📚 Ejemplos de Proveedores que Podrías Añadir

### Bizum (API/Redirect)
```php
class BizumPaymentService implements PaymentGateway {
    public function initiate(PaymentRequest $request): PaymentResponse {
        // Generar QR o deeplink
        return new PaymentResponse(
            type: PaymentType::ALTERNATIVE,
            data: ['qr_code' => $qr]
        );
    }
}
```

### Transferencia Bancaria (Manual)
```php
class BankTransferPaymentService implements PaymentGateway {
    public function initiate(PaymentRequest $request): PaymentResponse {
        // Generar referencia única
        return new PaymentResponse(
            type: PaymentType::ALTERNATIVE,
            data: [
                'bank_account' => 'ES00 1234...',
                'reference' => $reference,
                'amount' => $request->amount
            ]
        );
    }
}
```

### Apple Pay / Google Pay
```php
class ApplePayPaymentService implements PaymentGateway {
    public function initiate(PaymentRequest $request): PaymentResponse {
        // Similar a Stripe con token
        return new PaymentResponse(
            type: PaymentType::API,
            clientSecret: $secret
        );
    }
}
```

---

## 🔧 Checklist para Nuevos Proveedores

### Antes de Empezar
- [ ] ¿Tienes acceso a la documentación de la API?
- [ ] ¿Tienes credenciales de sandbox/test?
- [ ] ¿Conoces el flujo de pago (API/Redirect)?

### Durante la Implementación
- [ ] Añadir al enum `PaymentProvider`
- [ ] Crear clase que implemente `PaymentGateway`
- [ ] Implementar los 4 métodos obligatorios
- [ ] Añadir al `PaymentManager`
- [ ] Crear ejemplo de uso
- [ ] Probar con credenciales de test

### Después de Implementar
- [ ] Documentar en README
- [ ] Añadir a la comparativa
- [ ] Actualizar CHANGELOG
- [ ] Crear tests (opcional)

---

## 🎓 Lo que Aprendes

Al añadir un nuevo proveedor, practicas:

1. **Strategy Pattern** - Diferentes algoritmos, misma interfaz
2. **Factory Pattern** - Creación centralizada
3. **Dependency Injection** - Configuración flexible
4. **DTOs** - Transferencia de datos tipada
5. **Adapter Pattern** - Unificar APIs diferentes

---

## 💬 Preguntas Frecuentes

### ¿Puedo añadir un proveedor sin modificar el core?
**No.** Necesitas modificar:
- El enum (añadir el caso)
- El PaymentManager (añadir la factory)

Pero es **mínimo** y **seguro** gracias al sistema de tipos.

### ¿Qué pasa si mi proveedor no encaja en API/Redirect?
Usa `PaymentType::ALTERNATIVE` y adapta la respuesta:

```php
return new PaymentResponse(
    type: PaymentType::ALTERNATIVE,
    data: ['custom_field' => 'value']
);
```

### ¿Necesito implementar TODOS los métodos?
Sí, pero puedes devolver "no soportado":

```php
public function capture(string $paymentId): PaymentResult {
    return new PaymentResult(
        success: false,
        status: 'not_supported',
        message: 'Este proveedor no soporta captura'
    );
}
```

---

## 🚀 ¡Ahora te toca a ti!

Intenta añadir tu proveedor favorito:
- **Mercado Pago**
- **Klarna**
- **Revolut**
- **Coinbase** (cripto)
- Cualquier otro

**¡Es más fácil de lo que parece!** 💪

---

**Última actualización:** Noviembre 2025  
**Versión:** 2.1  
**Ejemplos incluidos:** Stripe, Redsys, PayPal

