# 🔒 Guía de Seguridad

## ⚠️ IMPORTANTE: Protección de Credenciales

### 🚨 NUNCA Subir a Git

Los siguientes archivos **NUNCA** deben subirse a un repositorio público:

```
❌ config.php          # Contiene claves API reales
❌ .env                 # Variables de entorno
❌ *.key / *.pem       # Certificados y claves privadas
❌ credentials/        # Carpetas con credenciales
❌ secrets/            # Archivos secretos
```

### ✅ Buenas Prácticas

#### 1. **Usa Variables de Entorno**

```php
// ❌ MAL - Hardcoded
$key = 'sk_live_abc123';

// ✅ BIEN - Variables de entorno
$key = $_ENV['STRIPE_SECRET_KEY'] ?? throw new Exception('Stripe key not configured');
```

#### 2. **Separa Configuración por Entorno**

```php
// config.php (no subir a git)
$_ENV['STRIPE_SECRET_KEY'] = 'sk_test_...'; // Para desarrollo

// config.production.php (solo en servidor)
$_ENV['STRIPE_SECRET_KEY'] = 'sk_live_...'; // Para producción
```

#### 3. **Usa Archivo .env**

Instala `vlucas/phpdotenv`:

```bash
composer require vlucas/phpdotenv
```

```php
// bootstrap.php
require_once 'vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Ahora puedes usar $_ENV
$stripeKey = $_ENV['STRIPE_SECRET_KEY'];
```

---

## 🔐 Claves API

### Stripe

#### Tipos de Claves

```
pk_test_*  → Clave pública de TEST (frontend ✅)
sk_test_*  → Clave secreta de TEST (backend ⚠️)
pk_live_*  → Clave pública de PRODUCCIÓN (frontend ✅)
sk_live_*  → Clave secreta de PRODUCCIÓN (backend 🚨)
```

#### ⚠️ Reglas

- ✅ **Claves públicas** (`pk_*`) → Se pueden exponer en el frontend
- 🚨 **Claves secretas** (`sk_*`) → NUNCA exponer, solo en backend
- 🔄 **Test keys** → Para desarrollo, sin cargo real
- 💰 **Live keys** → Para producción, cargos reales

### Redsys

```php
// Credenciales proporcionadas por tu banco
REDSYS_MERCHANT_CODE=999008881      // FUC
REDSYS_SECRET_KEY=sq7HjrU...        // 🚨 SECRETO
REDSYS_TERMINAL=1
REDSYS_ENVIRONMENT=test             // test o live
```

### PayPal

```php
PAYPAL_CLIENT_ID=ABC...             // Identificador público
PAYPAL_CLIENT_SECRET=XYZ...         // 🚨 SECRETO
PAYPAL_ENVIRONMENT=sandbox          // sandbox o live
```

---

## 🛡️ Verificación de Firmas

### Stripe Webhooks

```php
$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'];
$endpoint_secret = $_ENV['STRIPE_WEBHOOK_SECRET'];

try {
    $event = \Stripe\Webhook::constructEvent(
        $payload, 
        $sig_header, 
        $endpoint_secret
    );
    // ✅ Firma válida, procesar evento
} catch(\Stripe\Exception\SignatureVerificationException $e) {
    // ❌ Firma inválida, rechazar
    http_response_code(400);
    exit();
}
```

### Redsys Notificaciones

```php
$tpv = new Sermepa\Tpv\Tpv();
$parameters = $_POST['Ds_MerchantParameters'];
$signature = $_POST['Ds_Signature'];

if ($tpv->check($secretKey, $_POST)) {
    // ✅ Firma válida
    $params = $tpv->getMerchantParameters($parameters);
} else {
    // ❌ Firma inválida, posible ataque
    http_response_code(400);
    exit();
}
```

---

## 🌐 URLs y Redirecciones

### ⚠️ Validar URLs de Retorno

```php
// ❌ MAL - Acepta cualquier URL
$returnUrl = $_GET['return_url'];

// ✅ BIEN - Valida dominio permitido
$allowedDomains = ['example.com', 'app.example.com'];
$returnUrl = $_GET['return_url'];

$parsedUrl = parse_url($returnUrl);
if (!in_array($parsedUrl['host'], $allowedDomains)) {
    throw new Exception('Invalid return URL');
}
```

### 🔒 HTTPS en Producción

```php
// Forzar HTTPS en producción
if ($_ENV['APP_ENV'] === 'production' && !isset($_SERVER['HTTPS'])) {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit();
}
```

---

## 💾 Almacenamiento de Datos

### ❌ NO Guardar

- ❌ **Números de tarjeta completos** (PCI DSS)
- ❌ **CVV** de tarjetas
- ❌ **Claves API secretas** en base de datos

### ✅ SÍ Guardar

- ✅ **Transaction IDs** de pasarelas
- ✅ **Order IDs** propios
- ✅ **Estados de pagos**
- ✅ **Importes y monedas**
- ✅ **Timestamps**

### Ejemplo de Tabla Segura

```sql
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id VARCHAR(50) UNIQUE NOT NULL,
    provider ENUM('stripe', 'redsys', 'paypal') NOT NULL,
    transaction_id VARCHAR(100),  -- ID de la pasarela
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) NOT NULL,
    status VARCHAR(20) NOT NULL,
    -- ❌ NO guardar: card_number, cvv
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

## 🧪 Entornos de Testing

### Desarrollo Local

```php
// config.development.php
$_ENV['STRIPE_SECRET_KEY'] = 'sk_test_...';
$_ENV['REDSYS_ENVIRONMENT'] = 'test';
$_ENV['PAYPAL_ENVIRONMENT'] = 'sandbox';
$_ENV['APP_DEBUG'] = 'true';
```

### Staging/QA

```php
// config.staging.php
$_ENV['STRIPE_SECRET_KEY'] = 'sk_test_...';  // Aún test
$_ENV['REDSYS_ENVIRONMENT'] = 'test';
$_ENV['PAYPAL_ENVIRONMENT'] = 'sandbox';
$_ENV['APP_DEBUG'] = 'false';
```

### Producción

```php
// config.production.php
$_ENV['STRIPE_SECRET_KEY'] = 'sk_live_...';  // 🚨 LIVE
$_ENV['REDSYS_ENVIRONMENT'] = 'live';
$_ENV['PAYPAL_ENVIRONMENT'] = 'live';
$_ENV['APP_DEBUG'] = 'false';
error_reporting(0);  // No mostrar errores en pantalla
```

---

## 🚨 Qué Hacer si Expones una Clave

### 1. **Revoca Inmediatamente**

#### Stripe
1. Ve a https://dashboard.stripe.com/apikeys
2. Click en "Roll secret key"
3. Actualiza tu `.env` con la nueva clave

#### PayPal
1. Ve a https://developer.paypal.com/dashboard/
2. Revoca las credenciales comprometidas
3. Crea nuevas credenciales

#### Redsys
1. Contacta a tu banco
2. Solicita nueva clave secreta

### 2. **Revisa Accesos**

- 🔍 Revisa logs de transacciones
- 🔍 Busca actividad sospechosa
- 🔍 Notifica a tu banco/pasarela

### 3. **Limpia el Historial de Git**

```bash
# Si ya subiste la clave a Git
git filter-branch --force --index-filter \
  "git rm --cached --ignore-unmatch config.php" \
  --prune-empty --tag-name-filter cat -- --all

# O usa BFG Repo-Cleaner (más rápido)
bfg --delete-files config.php
```

---

## 📋 Checklist de Seguridad

### Antes de Hacer Deploy

- [ ] ✅ `.gitignore` incluye archivos sensibles
- [ ] ✅ No hay claves hardcoded en el código
- [ ] ✅ Variables de entorno configuradas
- [ ] ✅ HTTPS activado en producción
- [ ] ✅ Claves de producción diferentes a las de test
- [ ] ✅ Webhooks configurados con secret
- [ ] ✅ Validación de firmas implementada
- [ ] ✅ Error reporting desactivado en producción
- [ ] ✅ Logs configurados correctamente
- [ ] ✅ Backup de base de datos configurado

### Auditoría Mensual

- [ ] 🔍 Revisar logs de acceso
- [ ] 🔍 Actualizar dependencias (`composer update`)
- [ ] 🔍 Revisar transacciones anómalas
- [ ] 🔍 Verificar certificados SSL
- [ ] 🔍 Rotar claves si es necesario

---

## 📚 Recursos

### Stripe
- [Security Best Practices](https://stripe.com/docs/security/guide)
- [API Keys](https://stripe.com/docs/keys)

### Redsys
- [Manual de Seguridad](https://pagosonline.redsys.es/)

### PayPal
- [Security Guidelines](https://developer.paypal.com/docs/security/)

### General
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [PCI DSS Compliance](https://www.pcisecuritystandards.org/)

---

**💡 Recuerda:** La seguridad es responsabilidad de todos. Cuando trabajes con pagos, **nunca te saltes estas prácticas**.

