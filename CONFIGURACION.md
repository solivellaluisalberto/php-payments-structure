# ⚙️ Configuración del Sistema de Pagos

## 🔐 Variables de Entorno (.env)

Este proyecto usa un archivo `.env` para gestionar todas las credenciales de forma segura.

---

## 🚀 Instalación Rápida

### 1. Copiar el Archivo de Ejemplo

```bash
cp env.example .env
```

### 2. Editar el Archivo .env

Abre `.env` y completa con tus credenciales reales:

```bash
nano .env  # o usa tu editor favorito
```

### 3. Configurar Credenciales

#### 💳 Stripe

1. Ve a https://dashboard.stripe.com/apikeys
2. Copia tu **Secret key** (`sk_test_...`)
3. Copia tu **Publishable key** (`pk_test_...`)
4. Pégalas en `.env`:

```env
STRIPE_SECRET_KEY=sk_test_51RgrFZPLz20MbpxAkuX9n...
STRIPE_PUBLIC_KEY=pk_test_51RgrFZPLz20MbpxA1HVoj...
```

#### 🏦 Redsys

1. Solicita credenciales a tu banco
2. Obtén:
   - Código de comercio (FUC)
   - Clave secreta
   - Terminal
3. Configura en `.env`:

```env
REDSYS_MERCHANT_CODE=999008881
REDSYS_SECRET_KEY=sq7HjrUOBfKmC576ILgskD5srU870gJ7
REDSYS_TERMINAL=1
REDSYS_ENVIRONMENT=test
```

**Nota:** Los valores de ejemplo son para el entorno de **pruebas** de Redsys.

#### 💰 PayPal

1. Ve a https://developer.paypal.com/dashboard/
2. Crea una app
3. Copia **Client ID** y **Secret**
4. Configura en `.env`:

```env
PAYPAL_CLIENT_ID=AWg8yPCk...
PAYPAL_CLIENT_SECRET=EFSo4pQ...
PAYPAL_ENVIRONMENT=sandbox
```

---

## 📋 Estructura del .env

```env
# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
# 💳 STRIPE
# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STRIPE_SECRET_KEY=sk_test_...
STRIPE_PUBLIC_KEY=pk_test_...

# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
# 🏦 REDSYS
# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
REDSYS_MERCHANT_CODE=999008881
REDSYS_SECRET_KEY=sq7HjrUOBfKmC576ILgskD5srU870gJ7
REDSYS_TERMINAL=1
REDSYS_ENVIRONMENT=test

# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
# 💰 PAYPAL
# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
PAYPAL_CLIENT_ID=demo_client_id
PAYPAL_CLIENT_SECRET=demo_client_secret
PAYPAL_ENVIRONMENT=sandbox

# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
# 🌐 APLICACIÓN
# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
APP_URL=http://localhost:8888/LEARN/DB/payments
APP_ENV=development
APP_DEBUG=true
```

---

## 🔧 Uso en el Código

El archivo `bootstrap.php` carga automáticamente todas las variables:

```php
<?php
// En cualquier ejemplo
require_once 'bootstrap.php';

// Las credenciales están disponibles automáticamente
$config = getPaymentConfig();

// O acceso directo
$stripeKey = $_ENV['STRIPE_SECRET_KEY'];
$publicKey = getStripePublicKey();
```

---

## 🛡️ Seguridad

### ✅ Qué ESTÁ Protegido

- ✅ `.env` está en `.gitignore`
- ✅ GitHub **NO** puede ver tu `.env`
- ✅ Las credenciales solo están en tu máquina local

### ⚠️ NUNCA Hacer

```php
// ❌ MAL - Hardcoded
$key = 'sk_test_51RgrFZPLz20MbpxAkuX9n...';

// ✅ BIEN - Desde .env
$key = $_ENV['STRIPE_SECRET_KEY'];
```

### 🔒 Checklist de Seguridad

- [ ] ✅ `.env` creado y configurado
- [ ] ✅ `.env` NO está en Git (`git status` no debe mostrarlo)
- [ ] ✅ Credenciales reales SOLO en `.env`
- [ ] ✅ Ejemplos usan `bootstrap.php`

---

## 🌍 Entornos

### Desarrollo Local

```env
STRIPE_SECRET_KEY=sk_test_...     # Claves de TEST
REDSYS_ENVIRONMENT=test            # Entorno de PRUEBAS
PAYPAL_ENVIRONMENT=sandbox         # Sandbox
APP_ENV=development
APP_DEBUG=true
```

### Staging/QA

```env
STRIPE_SECRET_KEY=sk_test_...     # Aún TEST
REDSYS_ENVIRONMENT=test
PAYPAL_ENVIRONMENT=sandbox
APP_ENV=staging
APP_DEBUG=false
```

### Producción

```env
STRIPE_SECRET_KEY=sk_live_...     # Claves LIVE 🚨
REDSYS_ENVIRONMENT=live
PAYPAL_ENVIRONMENT=live
APP_ENV=production
APP_DEBUG=false
```

**⚠️ IMPORTANTE:** En producción, asegúrate de:
- Usar claves `live` (no `test`)
- Desactivar debug (`APP_DEBUG=false`)
- HTTPS activado
- Logs configurados correctamente

---

## 🔍 Verificación

### Comprobar que .env está Cargado

Crea un archivo `test-env.php`:

```php
<?php
require_once 'bootstrap.php';

echo "✅ Bootstrap cargado\n";
echo "Stripe Key: " . ($_ENV['STRIPE_SECRET_KEY'] ?? 'NO CONFIGURADO') . "\n";
echo "Redsys Code: " . ($_ENV['REDSYS_MERCHANT_CODE'] ?? 'NO CONFIGURADO') . "\n";
echo "PayPal ID: " . ($_ENV['PAYPAL_CLIENT_ID'] ?? 'NO CONFIGURADO') . "\n";
```

```bash
php test-env.php
```

---

## 🐛 Troubleshooting

### Problema: "Variable no definida"

```
Undefined index: STRIPE_SECRET_KEY
```

**Solución:**
1. Verifica que `.env` existe
2. Verifica que la variable está en `.env`
3. Verifica que usas `require_once 'bootstrap.php';`

### Problema: "GitHub detecta mis claves"

**Solución:**
1. Verifica que `.env` está en `.gitignore`
2. NO uses claves hardcoded en el código
3. Si ya las subiste, ver `LIMPIAR_GIT.md`

### Problema: "Los ejemplos no funcionan"

**Solución:**
1. Verifica que `.env` tiene credenciales válidas
2. Para Stripe: usa claves que empiecen con `sk_test_` y `pk_test_`
3. Para Redsys: usa las credenciales de prueba
4. Para PayPal: crea una app en sandbox

---

## 📚 Archivos Relacionados

| Archivo | Descripción |
|---------|-------------|
| `env.example` | Plantilla sin credenciales reales (✅ se sube a Git) |
| `.env` | Tus credenciales reales (❌ NO subir a Git) |
| `bootstrap.php` | Carga variables de `.env` |
| `.gitignore` | Protege `.env` de ser subido |
| `SEGURIDAD.md` | Guía completa de seguridad |
| `LIMPIAR_GIT.md` | Cómo limpiar si subiste claves |

---

## 💡 Mejores Prácticas

### ✅ Hacer

- ✅ Usar `.env` para TODAS las credenciales
- ✅ Copiar `env.example` como plantilla
- ✅ Usar `bootstrap.php` en todos los ejemplos
- ✅ Diferentes `.env` para dev/staging/prod
- ✅ Compartir `env.example` con el equipo

### ❌ NO Hacer

- ❌ Hardcodear credenciales en el código
- ❌ Subir `.env` a Git
- ❌ Compartir `.env` por email/chat
- ❌ Usar claves `live` en desarrollo
- ❌ Commitear archivos con claves

---

## 🎯 Resumen Rápido

```bash
# 1. Copiar ejemplo
cp env.example .env

# 2. Editar con tus credenciales
nano .env

# 3. Verificar que funciona
php test-env.php

# 4. Usar en tus ejemplos
# Todos los ejemplos ya usan bootstrap.php automáticamente

# 5. Verificar que NO está en Git
git status  # .env NO debe aparecer
```

---

**¿Todo configurado?** ¡Perfecto! Ahora puedes usar los ejemplos sin miedo a exponer tus claves 🎉

Ver también:
- `README.md` - Documentación general
- `GUIA_RAPIDA.md` - Primeros pasos
- `SEGURIDAD.md` - Mejores prácticas de seguridad

