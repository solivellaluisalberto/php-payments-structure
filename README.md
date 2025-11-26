# 🚀 Sistema de Pagos con Arquitectura DTO

Sistema profesional de gestión de pagos con múltiples pasarelas (Stripe, Redsys) usando el patrón Strategy y DTOs.

## 📁 Estructura del Proyecto

```
src/
├── DTOs/                          # Data Transfer Objects
│   ├── PaymentRequest.php         # Solicitud de pago unificada
│   ├── PaymentResponse.php        # Respuesta de pago (API/Redirect)
│   └── PaymentResult.php          # Resultado de operaciones
├── Enums/
│   ├── PaymentProvider.php        # Proveedores (Stripe, Redsys, Cash)
│   ├── PaymentType.php            # Tipos de flujo (API, Redirect, Alternative)
│   ├── PaymentMethod.php          # Métodos de pago
│   └── PaymentState.php           # Estados de pago
└── Services/Payments/
    ├── PaymentGateway.php         # Interfaz principal
    ├── PaymentManager.php         # Factory de gateways
    ├── StripePaymentService.php   # Implementación Stripe
    └── RedsysPaymentService.php   # Implementación Redsys
```

## 🎯 Características Principales

### ✅ Arquitectura Profesional
- **DTOs** para transferencia de datos tipada
- **Strategy Pattern** para múltiples proveedores
- **Factory Pattern** para creación de gateways
- **Dependency Injection** para configuración

### ✅ Soporte Múltiples Flujos
- **API moderna** (Stripe): Pago en tu página sin redirección
- **Redirección** (Redsys): Flujo tradicional de TPV
- Fácil de extender con nuevos proveedores

### ✅ Type Safety
- PHP 8.1+ con tipos estrictos
- Enums para valores constantes
- Readonly properties en DTOs

## 🚀 Instalación

### 1. Instalar Dependencias

```bash
composer require sermepa/sermepa stripe/stripe-php paypal/paypal-checkout-sdk
```

### 2. Configurar Variables de Entorno

```bash
# Copiar plantilla
cp env.example .env

# Editar con tus credenciales
nano .env
```

**📖 Ver guía completa:** [`CONFIGURACION.md`](CONFIGURACION.md)

### ✨ Nuevo: PayPal Incluido
Ahora incluye soporte para PayPal como ejemplo de **lo fácil que es añadir proveedores**.  
Ver: [`COMO_AÑADIR_PROVEEDORES.md`](COMO_AÑADIR_PROVEEDORES.md)

### ⚠️ Nota sobre PHP 8.2+
El SDK de PayPal genera warnings de deprecación en PHP 8.2+. Esto es un problema conocido del SDK.  
**Solución:** Los ejemplos incluyen supresión automática de estos warnings.  
Ver: [`PROBLEMAS_CONOCIDOS.md`](PROBLEMAS_CONOCIDOS.md)

### 🔒 Seguridad
Este proyecto incluye un `.gitignore` completo para proteger tus credenciales.  
**⚠️ IMPORTANTE:** Nunca subas `config.php` o archivos `.env` con claves reales a Git.  
Ver: [`SEGURIDAD.md`](SEGURIDAD.md) para guía completa de mejores prácticas.

## 💻 Uso Básico

### Ejemplo 1: Pago con Stripe

```php
use Luisalbertomurciasolivella\Payments\Services\Payments\PaymentManager;
use Luisalbertomurciasolivella\Payments\Enums\PaymentProvider;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;

// Configurar el manager
$config = [
    'stripe' => [
        'api_key' => 'sk_test_...',
    ]
];

$manager = new PaymentManager($config);

// Obtener gateway de Stripe
$gateway = $manager->driver(PaymentProvider::STRIPE);

// Crear solicitud de pago
$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'ORDER-123',
    metadata: ['customer_email' => 'cliente@example.com']
);

// Iniciar pago
$response = $gateway->initiate($request);

if ($response->isApi()) {
    // Stripe: Usar clientSecret en el frontend
    $clientSecret = $response->clientSecret;
    // Pasar al frontend para completar el pago con Stripe.js
}
```

### Ejemplo 2: Pago con Redsys

```php
// Configurar el manager
$config = [
    'redsys' => [
        'merchant_code' => '999008881',
        'secret_key' => 'sq7HjrUOBfKmC576ILgskD5srU870gJ7',
        'terminal' => '1',
        'environment' => 'test',
    ]
];

$manager = new PaymentManager($config);

// Obtener gateway de Redsys
$gateway = $manager->driver(PaymentProvider::REDSYS);

// Crear solicitud de pago
$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'ORDER-456',
    metadata: [
        'product_description' => 'Producto ejemplo',
        'merchant_name' => 'Mi Tienda'
    ],
    returnUrl: 'https://tuweb.com/pago-ok',
    cancelUrl: 'https://tuweb.com/pago-error',
    notificationUrl: 'https://tuweb.com/notification'
);

// Iniciar pago
$response = $gateway->initiate($request);

if ($response->isRedirect()) {
    // Redsys: Mostrar formulario HTML que redirige al TPV
    echo $response->formHtml;
}
```

### Ejemplo 3: Procesar Notificación de Redsys

```php
// En tu archivo de callback (notification.php)
$gateway = $manager->driver(PaymentProvider::REDSYS);

// Procesar la notificación
$result = $gateway->handleNotification($_POST);

if ($result->success) {
    // Pago exitoso
    $orderId = $result->paymentId;
    $transactionId = $result->transactionId;
    
    // Actualizar base de datos
    // Enviar email de confirmación
    // etc.
}
```

## 📚 Ejemplos Completos

Incluye ejemplos funcionales listos para probar:

### `ejemplo-stripe.php`
- Frontend completo con Stripe.js
- Integración del clientSecret
- Manejo de errores
- UI moderna

### `ejemplo-redsys.php`
- Generación automática de formulario
- Redirección al TPV
- Tarjetas de prueba incluidas

### `ejemplo-paypal.php` ✨ NUEVO
- Ejemplo de extensibilidad
- Muestra lo fácil que es añadir proveedores
- Implementación REST API
- Solo tomó 3 pasos añadirlo

### `ejemplo-redsys-notification.php`
- Callback seguro con verificación de firma
- Logging completo
- Manejo de errores

### `ejemplo-reembolso.php`
- Reembolsos con Stripe y Redsys
- Devoluciones totales y parciales
- Interfaz interactiva

## 🎨 Ventajas de esta Arquitectura

### 1. **Flexibilidad**
```php
// El mismo código funciona para cualquier proveedor
$gateway = $manager->driver($provider); // Stripe o Redsys
$response = $gateway->initiate($request);

// Pero puedes adaptar el comportamiento según el tipo
if ($response->isApi()) {
    // Lógica para pagos API (Stripe)
} elseif ($response->isRedirect()) {
    // Lógica para pagos con redirección (Redsys)
}
```

### 2. **Extensibilidad**
Añadir un nuevo proveedor es fácil:

```php
class PayPalPaymentService implements PaymentGateway
{
    public function initiate(PaymentRequest $request): PaymentResponse
    {
        // Implementar lógica de PayPal
    }
    // ... otros métodos
}
```

### 3. **Type Safety**
```php
// Los DTOs garantizan tipos correctos
$request = new PaymentRequest(
    amount: 50.00,        // float
    currency: 'EUR',      // string
    orderId: 'ORD-123',   // string
    metadata: []          // array
);
```

### 4. **Testeable**
```php
// Fácil de mockear para tests
$mockGateway = $this->createMock(PaymentGateway::class);
$mockGateway->method('initiate')
    ->willReturn(new PaymentResponse(...));
```

## 🔐 Seguridad

### Redsys
- ✅ Verificación de firma HMAC-SHA256
- ✅ Validación de parámetros
- ✅ Logging de intentos sospechosos

### Stripe
- ✅ API Key segura
- ✅ Webhooks con verificación de firma
- ✅ PCI-DSS compliant (sin tocar datos de tarjetas)

## 📊 Comparación de Flujos

| Característica | Stripe | Redsys |
|---------------|--------|--------|
| Flujo | API (sin salir de tu web) | Redirección (TPV del banco) |
| JavaScript | Obligatorio (Stripe.js) | Opcional |
| Confirmación | Webhook JSON | POST con parámetros firmados |
| UX | ⭐⭐⭐⭐⭐ | ⭐⭐⭐ |
| Integración | ⭐⭐⭐⭐⭐ | ⭐⭐ |
| Comisiones | ~1.4% + 0.25€ | Variable según banco |
| Reembolsos | ✅ API completa | ✅ API REST (tipo 3) |

## 🧪 Testing

### Tarjetas de Prueba Stripe
```
Visa: 4242 4242 4242 4242
Mastercard: 5555 5555 5555 4444
Rechazada: 4000 0000 0000 0002
CVV: Cualquiera de 3 dígitos
Fecha: Cualquier fecha futura
```

### Tarjetas de Prueba Redsys
```
Exitosa: 4548 8120 4940 0004
Rechazada: 4548 8120 4940 0008
CVV: 123
Fecha: 12/25
```

## 📖 Recursos Adicionales

- `ARQUITECTURA_CORRECTA.md` - Explicación detallada del diseño
- `README_EJEMPLOS.md` - Guía de ejemplos antiguos (referencia)
- `pago-ok.php` - Página de éxito
- `pago-error.php` - Página de error

## 🤝 Contribuir

Este es un proyecto educativo. Siéntete libre de:
- Añadir nuevos proveedores de pago
- Mejorar la documentación
- Reportar bugs
- Sugerir mejoras

## 📝 Licencia

MIT License - Siéntete libre de usar este código en tus proyectos.

---

**Desarrollado con ❤️ como proyecto de aprendizaje**

