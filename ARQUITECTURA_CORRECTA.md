# 🏗️ Arquitectura Correcta para Múltiples Pasarelas de Pago

## ❌ Problema Actual

Tu interfaz actual es **demasiado simple**:

```php
interface PaymentServiceInterface
{
    public function createPayment(float $amount, string $currency, array $metadata = []): array;
    public function capturePayment(string $paymentId): bool;
    public function refundPayment(string $paymentId, ?float $amount = null): bool;
    public function getPaymentStatus(string $paymentId): string;
}
```

**¿Por qué falla?**

1. **Stripe** devuelve un `client_secret` para usar en JavaScript
2. **Redsys** devuelve HTML con un formulario para POST
3. **PayPal** necesita redireccionar a su web y recibir callback
4. **Bizum** necesita un QR o deeplink

→ **No puedes unificar flujos tan diferentes con una sola interfaz simple**

---

## ✅ Solución 1: Interfaz por Tipo de Flujo

Agrupar por **flujo similar**, no por proveedor:

```php
// Para pagos con API moderna (Stripe, Mollie)
interface ApiPaymentGateway
{
    public function createIntent(float $amount, string $currency): PaymentIntent;
    public function confirmPayment(string $intentId, array $paymentMethod): PaymentResult;
}

// Para pagos con redirección (Redsys, PayPal)
interface RedirectPaymentGateway
{
    public function prepareRedirect(float $amount, string $currency): RedirectData;
    public function handleCallback(array $data): PaymentResult;
}

// Para pagos alternativos (Bizum, Transferencia)
interface AlternativePaymentGateway
{
    public function generateReference(float $amount): string;
    public function checkStatus(string $reference): PaymentStatus;
}
```

---

## ✅ Solución 2: Adapter Pattern con DTOs

Usar **Data Transfer Objects** para normalizar respuestas:

```php
// DTO común para todos
class PaymentResponse
{
    public function __construct(
        public readonly PaymentType $type,
        public readonly array $data,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $clientSecret = null,
        public readonly ?string $formHtml = null,
    ) {}
    
    public function isRedirect(): bool
    {
        return $this->type === PaymentType::REDIRECT;
    }
    
    public function isApi(): bool
    {
        return $this->type === PaymentType::API;
    }
}

enum PaymentType
{
    case API;
    case REDIRECT;
    case ALTERNATIVE;
}

// Interfaz unificada
interface PaymentGateway
{
    public function initiate(PaymentRequest $request): PaymentResponse;
    public function capture(string $paymentId): bool;
    public function refund(string $paymentId, ?float $amount = null): bool;
}

// Implementación Stripe
class StripeGateway implements PaymentGateway
{
    public function initiate(PaymentRequest $request): PaymentResponse
    {
        $intent = $this->stripe->paymentIntents->create([...]);
        
        return new PaymentResponse(
            type: PaymentType::API,
            data: $intent->toArray(),
            clientSecret: $intent->client_secret
        );
    }
}

// Implementación Redsys
class RedsysGateway implements PaymentGateway
{
    public function initiate(PaymentRequest $request): PaymentResponse
    {
        $formHtml = $this->tpv->generateForm($request);
        
        return new PaymentResponse(
            type: PaymentType::REDIRECT,
            data: ['order' => $request->orderId],
            redirectUrl: 'https://sis.redsys.es/sis/realizarPago',
            formHtml: $formHtml
        );
    }
}
```

---

## ✅ Solución 3: Strategy Pattern con Contexto

La más flexible para tu caso:

```php
// Contexto que sabe qué hacer con cada tipo
class PaymentProcessor
{
    public function __construct(
        private PaymentGateway $gateway
    ) {}
    
    public function processPayment(float $amount, string $currency): PaymentResult
    {
        $response = $this->gateway->initiate(
            new PaymentRequest($amount, $currency)
        );
        
        // El procesador decide qué hacer según el tipo
        return match($response->type) {
            PaymentType::API => $this->handleApiPayment($response),
            PaymentType::REDIRECT => $this->handleRedirectPayment($response),
            PaymentType::ALTERNATIVE => $this->handleAlternativePayment($response),
        };
    }
    
    private function handleApiPayment(PaymentResponse $response): PaymentResult
    {
        // Devolver el clientSecret al frontend
        return new PaymentResult(
            success: true,
            clientSecret: $response->clientSecret,
            needsAction: true
        );
    }
    
    private function handleRedirectPayment(PaymentResponse $response): PaymentResult
    {
        // Devolver el HTML del formulario para renderizar
        return new PaymentResult(
            success: true,
            redirectHtml: $response->formHtml,
            needsAction: true
        );
    }
}
```

---

## 🎯 Mi Recomendación

Para tu nivel de aprendizaje, te recomiendo la **Solución 2** (DTOs):

**Ventajas:**
- Mantiene una interfaz unificada (fácil de usar)
- Es flexible (cada gateway devuelve lo que necesita)
- Fácil de testear
- Escalable

**Implementación:**

1. Crea clases DTO: `PaymentRequest`, `PaymentResponse`, `PaymentResult`
2. Modifica tu interfaz para usar estos DTOs
3. Cada servicio (Stripe/Redsys) devuelve el DTO con sus datos específicos
4. Tu frontend/controller sabe interpretar el DTO según el tipo

---

## 📝 Ejemplo de Uso Final

```php
// En tu controller
$manager = new PaymentManager();
$gateway = $manager->driver(PaymentProvider::STRIPE);

$response = $gateway->initiate(new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: '12345'
));

if ($response->isApi()) {
    // Stripe: devolver clientSecret al frontend
    return json_encode([
        'type' => 'api',
        'client_secret' => $response->clientSecret
    ]);
}

if ($response->isRedirect()) {
    // Redsys: renderizar formulario HTML
    echo $response->formHtml;
}
```

---

## 🤔 ¿Quieres que implemente esta solución?

Te puedo crear toda la estructura con DTOs si quieres ver cómo queda en código real.

