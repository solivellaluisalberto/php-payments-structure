# 💳 Redsys - Métodos de Pago

## 📋 Códigos de Método de Pago (DS_MERCHANT_PAYMETHODS)

Redsys permite especificar qué métodos de pago mostrar al usuario en el TPV.

| Código | Método | Descripción |
|--------|--------|-------------|
| **T** | Tarjeta | Solo pago con tarjeta (no muestra iupay) |
| **z** | Bizum | Solo pago con Bizum |
| **R** | Domiciliación | Domiciliación bancaria o transferencia |
| **P** | iupay | Solo iupay (si está habilitado) |
| **C** | Todos | Todos los métodos disponibles (defecto) |

---

## 🚀 Cómo Usarlo en el Sistema

### Paso 1: Seleccionar Método en PaymentRequest

```php
use Luisalbertomurciasolivella\Payments\Enums\PaymentMethod;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;

// Pago solo con tarjeta
$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'ORDER-123',
    paymentMethod: PaymentMethod::CARD  // ✨ Especificar método
);

// Pago solo con Bizum
$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'ORDER-456',
    paymentMethod: PaymentMethod::BIZUM  // ✨ Bizum
);

// Todos los métodos (por defecto)
$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'ORDER-789',
    paymentMethod: null  // null = mostrar todos
);
```

### Paso 2: El Sistema lo Convierte Automáticamente

```php
// RedsysPaymentService lo convierte automáticamente
$paymentMethodCode = $request->paymentMethod?->getRedsysCode() ?? 'C';
$tpv->setMethod($paymentMethodCode);
```

---

## 📱 Bizum - Características

### ¿Qué es Bizum?
- Sistema de pago móvil instantáneo en España
- Vinculado al número de teléfono del usuario
- Integrado en la mayoría de apps bancarias españolas
- Pago inmediato entre particulares y comercios

### Flujo de Pago con Bizum

```
1. Usuario selecciona Bizum
2. Es redirigido al TPV de Redsys
3. Introduce su número de teléfono
4. Confirma el pago en su app bancaria
5. Vuelve automáticamente a tu tienda
```

### Límites de Bizum

- **Importe mínimo:** 0,50 €
- **Importe máximo por operación:** 1.000 €
- **Importe máximo mensual:** 5.000 € (puede variar según banco)
- **Disponible solo en España**

---

## 💳 Tarjeta - Características

### Tipos de Tarjeta Soportados

- Visa
- Mastercard
- American Express (según comercio)
- Maestro
- Otras tarjetas internacionales

### Seguridad

- **3D Secure / SCA:** Autenticación reforzada
- **Tokenización:** Los datos de tarjeta no pasan por tu servidor
- **PCI-DSS Compliant:** Cumple con estándares de seguridad

---

## 🎯 Casos de Uso

### Caso 1: Tienda que Solo Acepta Tarjeta

```php
$gateway = $manager->driver(PaymentProvider::REDSYS);

$request = new PaymentRequest(
    amount: 99.99,
    currency: 'EUR',
    orderId: 'STORE-' . time(),
    paymentMethod: PaymentMethod::CARD  // Solo tarjeta
);

$response = $gateway->initiate($request);
```

### Caso 2: Tienda que Solo Acepta Bizum

```php
$gateway = $manager->driver(PaymentProvider::REDSYS);

$request = new PaymentRequest(
    amount: 25.00,
    currency: 'EUR',
    orderId: 'BIZ-' . time(),
    paymentMethod: PaymentMethod::BIZUM  // Solo Bizum
);

$response = $gateway->initiate($request);
```

### Caso 3: Dejar que el Usuario Elija

```php
// Opción 1: No especificar método (mostrar todos)
$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'FLEX-' . time(),
    paymentMethod: null  // Redsys mostrará todos los métodos
);

// Opción 2: Dejar que el usuario elija en tu web ANTES
$selectedMethod = $_POST['payment_method']; // 'card' o 'bizum'

$paymentMethod = match($selectedMethod) {
    'card' => PaymentMethod::CARD,
    'bizum' => PaymentMethod::BIZUM,
    default => null,
};

$request = new PaymentRequest(
    amount: 50.00,
    currency: 'EUR',
    orderId: 'USER-' . time(),
    paymentMethod: $paymentMethod
);
```

---

## 🎨 Ejemplo de UI para Selección

```html
<form action="procesar-pago.php" method="POST">
    <h3>Selecciona tu método de pago:</h3>
    
    <label>
        <input type="radio" name="payment_method" value="card" checked>
        💳 Tarjeta de Crédito/Débito
    </label>
    
    <label>
        <input type="radio" name="payment_method" value="bizum">
        📱 Bizum
    </label>
    
    <button type="submit">Pagar 50.00 €</button>
</form>
```

---

## 🔧 Configuración Recomendada

### Para eCommerce General
```php
// Mostrar todos los métodos (dejar que Redsys muestre opciones)
paymentMethod: null
```

### Para Productos de Alto Valor (>100€)
```php
// Solo tarjeta (más garantías para el comercio)
paymentMethod: PaymentMethod::CARD
```

### Para Productos de Bajo Valor (<50€)
```php
// Ofrecer Bizum (más rápido y cómodo)
paymentMethod: PaymentMethod::BIZUM
```

### Para Público Joven / Móvil First
```php
// Priorizar Bizum
paymentMethod: PaymentMethod::BIZUM
```

---

## 📊 Comparación de Métodos

| Característica | Tarjeta | Bizum |
|---------------|---------|-------|
| **Velocidad** | Normal | ⚡ Instantáneo |
| **Límite** | Variable | 1.000 € |
| **Dispositivo** | Cualquiera | Móvil necesario |
| **Edad típica** | Cualquiera | 18-45 años |
| **Comodidad** | Media | Alta |
| **Seguridad** | 3D Secure | App bancaria |
| **Disponibilidad** | Internacional | Solo España |

---

## 🧪 Testing

### Tarjetas de Prueba

Ya documentadas en README.md

### Bizum de Prueba

**Nota:** En el entorno de pruebas de Redsys:
- Bizum puede no estar completamente funcional
- Se recomienda probar en entorno real (con cantidades pequeñas)
- Contacta con tu banco para activar Bizum en pruebas

---

## 📚 Documentación Oficial

- [Tabla de Métodos de Pago](vendor/sermepa/sermepa/doc/Tabla DS_MERCHANT_PAYMETHODS.md)
- [Documentación Bizum Redsys](https://pagosonline.redsys.es/)

---

## 💡 Tips

### Tip 1: Detectar Móvil
```php
$isMobile = preg_match('/(android|iphone|ipad)/i', $_SERVER['HTTP_USER_AGENT']);

if ($isMobile) {
    // Sugerir Bizum en móviles
    $paymentMethod = PaymentMethod::BIZUM;
}
```

### Tip 2: Importe Condicional
```php
$amount = 150.00;

// Bizum no permite >1000€
if ($amount > 1000) {
    $paymentMethod = PaymentMethod::CARD;  // Forzar tarjeta
} else {
    $paymentMethod = null;  // Dejar elegir
}
```

### Tip 3: País del Cliente
```php
$country = 'ES';

if ($country === 'ES') {
    // Ofrecer Bizum solo en España
    $methods = [PaymentMethod::CARD, PaymentMethod::BIZUM];
} else {
    // Solo tarjeta para internacional
    $methods = [PaymentMethod::CARD];
}
```

---

**Última actualización:** Noviembre 2025  
**Versión:** 2.3

