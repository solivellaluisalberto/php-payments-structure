# 🚀 Instrucciones de Setup - Sistema de Pagos

## ✅ Sistema .env Implementado

He migrado TODO el proyecto para usar variables de entorno (`.env`). **Ahora GitHub no detectará tus claves API** 🎉

---

## 📋 Pasos para Configurar

### 1. Crear tu Archivo .env

```bash
cd /Applications/MAMP/htdocs/LEARN/DB/payments
cp env.example .env
```

### 2. Editar con tus Credenciales Reales

Abre `.env` y pon tus claves:

```bash
nano .env
```

```env
# 💳 STRIPE (Obtén en: https://dashboard.stripe.com/apikeys)
STRIPE_SECRET_KEY=sk_test_51RgrFZPLz20MbpxAkuX9n...
STRIPE_PUBLIC_KEY=pk_test_51RgrFZPLz20MbpxA1HVoj...

# 🏦 REDSYS (Solicita a tu banco)
REDSYS_MERCHANT_CODE=999008881
REDSYS_SECRET_KEY=sq7HjrUOBfKmC576ILgskD5srU870gJ7
REDSYS_TERMINAL=1
REDSYS_ENVIRONMENT=test

# 💰 PAYPAL (Obtén en: https://developer.paypal.com/dashboard/)
PAYPAL_CLIENT_ID=tu_client_id_real
PAYPAL_CLIENT_SECRET=tu_client_secret_real
PAYPAL_ENVIRONMENT=sandbox
```

### 3. Verificar que Funciona

```bash
php -r "require 'bootstrap.php'; echo '✅ Config OK: ' . $_ENV['STRIPE_SECRET_KEY'];"
```

---

## 🎯 ¿Qué He Cambiado?

### ✅ Archivos Nuevos Creados

| Archivo | Descripción |
|---------|-------------|
| `env.example` | Plantilla sin credenciales (✅ se sube a Git) |
| `bootstrap.php` | Carga automática del `.env` |
| `CONFIGURACION.md` | Guía completa de configuración |
| `INSTRUCCIONES_SETUP.md` | Este archivo (guía rápida) |

### 🔄 Archivos Actualizados

**Todos los ejemplos** ahora usan `bootstrap.php`:

- ✅ `ejemplo-stripe.php` - Ya NO tiene claves hardcoded
- ✅ `ejemplo-redsys.php` - Ya NO tiene claves hardcoded
- ✅ `ejemplo-paypal.php` - Ya NO tiene claves hardcoded
- ✅ `ejemplo-reembolso.php` - Ya NO tiene claves hardcoded
- ✅ `ejemplo-comparativo.php` - Ya NO tiene claves hardcoded
- ✅ `ejemplo-redsys-bizum.php` - Ya NO tiene claves hardcoded
- ✅ `ejemplo-redsys-notification.php` - Ya NO tiene claves hardcoded

**Antes:**
```php
$config = [
    'stripe' => [
        'api_key' => 'sk_test_51RgrFZPLz...',  // ❌ Hardcoded
    ]
];
```

**Ahora:**
```php
require_once 'bootstrap.php';
$config = getPaymentConfig();  // ✅ Desde .env
```

### ❌ Archivos Eliminados

- ❌ `config.php` - Ya no es necesario (sustituido por `.env`)
- ❌ `config.example.php` - Ya no es necesario (sustituido por `env.example`)

---

## 🔒 Seguridad

### ✅ Protección Implementada

1. **`.env` en `.gitignore`** ✅
   - Tu archivo `.env` NUNCA se subirá a GitHub
   - GitHub no verá tus claves

2. **`env.example` sin claves reales** ✅
   - Este SÍ se sube a Git
   - Solo tiene placeholders

3. **Bootstrap centralizado** ✅
   - Un solo punto de configuración
   - Fácil de mantener

### ⚠️ Limpiar Historial de Git (IMPORTANTE)

Si ya subiste commits con claves hardcoded, **necesitas limpiar el historial**:

```bash
# Ver guía completa
cat LIMPIAR_GIT.md

# O ejecutar directamente (Opción 1 - Recomendada):
git checkout --orphan temp-clean
git add -A
git commit -m "🔒 Initial clean commit - Sistema con .env"
git branch -D main
git branch -m main
git push -f origin main
```

**🚨 Después de limpiar el historial:**
1. Revoca tus claves antiguas en Stripe Dashboard
2. Genera nuevas claves
3. Actualiza tu `.env` con las nuevas claves

---

## 🧪 Probar que Funciona

### Test 1: Verificar .env

```bash
php -r "require 'bootstrap.php'; var_dump($_ENV);"
```

Deberías ver tus variables cargadas.

### Test 2: Ejecutar Ejemplo

```bash
php -S localhost:8888
```

Abre: http://localhost:8888/ejemplo-stripe.php

---

## 📚 Documentación Completa

| Documento | Qué Contiene |
|-----------|--------------|
| **`CONFIGURACION.md`** | Guía completa de configuración |
| **`SEGURIDAD.md`** | Mejores prácticas de seguridad |
| **`LIMPIAR_GIT.md`** | Cómo limpiar historial si subiste claves |
| **`README.md`** | Documentación general del proyecto |
| **`CHANGELOG.md`** | Historial de cambios (v2.5) |

---

## ✨ Beneficios del Nuevo Sistema

### Antes (.env)

| Problema | Impacto |
|----------|---------|
| Claves hardcoded | 🚨 GitHub las detecta |
| Config en cada archivo | 😫 Difícil mantener |
| Riesgo de subir claves | ⚠️ Alto |
| Diferentes configs | 🤷 Inconsistente |

### Ahora (con .env)

| Solución | Beneficio |
|----------|-----------|
| Claves en `.env` | ✅ GitHub no las ve |
| `bootstrap.php` único | 😊 Fácil mantener |
| `.env` en `.gitignore` | 🔒 Seguro por defecto |
| Config centralizada | 🎯 Consistente |

---

## 🎓 Estructura del Proyecto

```
📁 Tu Proyecto
│
├── 🔐 .env                         # ❌ NO SUBIR (tus claves reales)
├── 📋 env.example                  # ✅ Plantilla (se sube a Git)
├── ⚙️ bootstrap.php                 # ✅ Carga el .env automáticamente
│
├── 📁 src/                          # ✅ Código del sistema
│   ├── Services/Payments/
│   ├── DTOs/
│   └── Enums/
│
├── 📝 ejemplo-stripe.php            # ✅ Usa bootstrap.php
├── 📝 ejemplo-redsys.php            # ✅ Usa bootstrap.php
├── 📝 ejemplo-paypal.php            # ✅ Usa bootstrap.php
└── 📝 ejemplo-*.php                 # ✅ Todos usan bootstrap.php
```

---

## 🚀 Subir a GitHub (Sin Problemas)

```bash
# 1. Verificar que .env NO está en Git
git status  # .env NO debe aparecer

# 2. Añadir cambios
git add .

# 3. Commit
git commit -m "✨ v2.5: Sistema .env implementado"

# 4. Push (GitHub NO detectará claves)
git push origin main
```

---

## 💡 Tips Finales

### ✅ Hacer

- ✅ Copiar `env.example` a `.env`
- ✅ Poner tus claves reales en `.env`
- ✅ Usar `bootstrap.php` en nuevos ejemplos
- ✅ Compartir `env.example` con el equipo
- ✅ `.env` diferente para dev/staging/prod

### ❌ NO Hacer

- ❌ Subir `.env` a Git (ya está protegido)
- ❌ Hardcodear claves en el código
- ❌ Compartir `.env` por email/chat
- ❌ Usar claves `live` en desarrollo

---

## 🆘 ¿Problemas?

### GitHub aún detecta claves

**Causa:** Están en el historial de Git  
**Solución:** Ver `LIMPIAR_GIT.md`

### "Undefined index: STRIPE_SECRET_KEY"

**Causa:** `.env` no está cargado  
**Solución:** Verifica que usas `require_once 'bootstrap.php';`

### Los ejemplos no funcionan

**Causa:** Credenciales inválidas en `.env`  
**Solución:** Verifica tus claves en Stripe/Redsys/PayPal Dashboard

---

## 🎉 ¡Listo!

Ahora tu proyecto está configurado de forma profesional y segura. **GitHub no detectará ninguna clave API** 🔒

**Siguiente paso:** Lee `CONFIGURACION.md` para más detalles.

---

**¿Dudas?** Revisa la documentación completa en:
- `CONFIGURACION.md` - Configuración detallada
- `SEGURIDAD.md` - Mejores prácticas
- `README.md` - Documentación general

