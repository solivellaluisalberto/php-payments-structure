# 📖 Cómo Probar los Ejemplos de Redsys

## ✅ Archivos Corregidos

He corregido el error y creado estos archivos:

### 1. `example_redsys_real.php`
- ✅ **CORREGIDO**: Ahora usa la API correctamente
- Genera el formulario de pago para Redsys
- Auto-redirige al usuario al TPV

### 2. `redsys-notification.php`
- Recibe la notificación del servidor de Redsys
- Verifica la firma (seguridad)
- Procesa el pago (aquí actualizas tu BD)
- Crea un log en `redsys_log.txt`

### 3. `pago-ok.php`
- Página de éxito cuando el usuario vuelve de Redsys

### 4. `pago-error.php`
- Página de error si el pago falla

---

## 🚀 Cómo Probar con MAMP

### Paso 1: Configurar las URLs

Abre `example_redsys_real.php` y ajusta las URLs según tu configuración de MAMP:

```php
// Si MAMP está en puerto 8888 (por defecto):
$tpv->setNotification('http://localhost:8888/LEARN/DB/payments/redsys-notification.php');
$tpv->setUrlOk('http://localhost:8888/LEARN/DB/payments/pago-ok.php');
$tpv->setUrlKo('http://localhost:8888/LEARN/DB/payments/pago-error.php');
```

### Paso 2: Acceder al ejemplo

En tu navegador:
```
http://localhost:8888/LEARN/DB/payments/example_redsys_real.php
```

### Paso 3: Serás redirigido a Redsys

El formulario se auto-enviará y te llevará al TPV de pruebas de Redsys.

### Paso 4: Usar tarjetas de prueba

En el entorno de pruebas, usa estas tarjetas:

**✅ Tarjeta para PAGO EXITOSO:**
- Número: `4548 8120 4940 0004`
- Caducidad: Cualquier fecha futura (ej: `12/25`)
- CVV: `123`

**❌ Tarjeta para SIMULAR ERROR:**
- Número: `4548 8120 4940 0008`
- Caducidad: Cualquier fecha futura
- CVV: `123`

### Paso 5: Revisar el log

Después de completar el pago, revisa el archivo:
```
/Applications/MAMP/htdocs/LEARN/DB/payments/redsys_log.txt
```

Ahí verás toda la información del pago.

---

## ⚠️ El Problema que tenías

### Código Anterior (INCORRECTO):
```php
$parameters = $tpv->getMerchantParameters(); // ❌ Sin argumentos
```

**Error:** `getMerchantParameters()` necesita UN argumento (los parámetros codificados que vienen de Redsys).

### ¿Para qué sirve `getMerchantParameters()`?

Es para **DECODIFICAR** la respuesta que viene de Redsys:

```php
// ✅ Uso CORRECTO: en redsys-notification.php
$parametrosCodificados = $_POST['Ds_MerchantParameters']; // Base64 codificado
$parametrosDecodificados = $tpv->getMerchantParameters($parametrosCodificados);

// Ahora puedes acceder a los datos:
$pedido = $parametrosDecodificados['Ds_Order'];
$importe = $parametrosDecodificados['Ds_Amount'];
```

### ¿Cómo generar el formulario entonces?

La librería hace TODO por ti con un solo método:

```php
$form = $tpv->createForm(); // ✅ Genera el HTML completo
echo $form; // Muestra el formulario
```

---

## 🎯 Flujo Completo de Redsys

```
┌─────────────────────────────────────────────────────────────────┐
│ 1. Usuario en tu web                                            │
│    example_redsys_real.php                                      │
│    - Configuras el pago                                         │
│    - Generas formulario con createForm()                        │
│    - Auto-envías al TPV de Redsys                              │
└────────────────────┬────────────────────────────────────────────┘
                     │ REDIRECCIÓN
                     ▼
┌─────────────────────────────────────────────────────────────────┐
│ 2. Usuario en web de Redsys                                     │
│    https://sis-t.redsys.es/sis/realizarPago                    │
│    - Usuario introduce datos de tarjeta                         │
│    - Redsys procesa el pago                                     │
└────────────────────┬────────────────────────────────────────────┘
                     │ DOS LLAMADAS SIMULTÁNEAS
        ┌────────────┴────────────┐
        ▼                         ▼
┌──────────────────┐    ┌─────────────────────────┐
│ 3A. NAVEGADOR    │    │ 3B. SERVIDOR REDSYS     │
│ Vuelve a tu web  │    │ Llama a tu servidor     │
│                  │    │                         │
│ pago-ok.php      │    │ redsys-notification.php │
│ (solo UI)        │    │ ⚠️ AQUÍ confirmas pago  │
└──────────────────┘    └─────────────────────────┘
```

---

## 🔐 Seguridad Importante

### ⚠️ NUNCA confíes en `pago-ok.php` para confirmar pagos

**¿Por qué?**
- El usuario puede manipular la URL
- Puede escribir directamente: `/pago-ok.php` sin pagar
- Un atacante podría simular pagos falsos

### ✅ SIEMPRE procesa el pago en `redsys-notification.php`

**¿Por qué?**
- Es llamado por el SERVIDOR de Redsys (no el navegador)
- Incluye una firma criptográfica (imposible de falsificar)
- Es la única fuente confiable

### Código de verificación:

```php
// ✅ Verificar firma ANTES de confirmar el pago
if ($tpv->check($key, $_POST)) {
    // Firma válida → El pago es real
    // Actualizar base de datos
} else {
    // Firma inválida → Posible fraude
    // Rechazar y registrar intento
}
```

---

## 🆚 Diferencia entre Stripe y Redsys

| Aspecto | Stripe | Redsys |
|---------|--------|--------|
| **Integración** | API REST moderna | Formulario HTML antiguo |
| **Usuario** | Paga en TU página | Paga en página de Redsys |
| **JavaScript** | Obligatorio (Stripe.js) | No necesario |
| **Redirección** | NO | SÍ |
| **Confirmación** | Webhook (JSON) | POST con parámetros firmados |
| **Facilidad** | ⭐⭐⭐⭐⭐ | ⭐⭐ |
| **Documentación** | Excelente | Confusa |

---

## 💡 Próximos Pasos

1. ✅ Prueba el ejemplo con las tarjetas de test
2. 📝 Revisa el log para entender los datos
3. 🏗️ Decide si necesitas la arquitectura mejorada con DTOs
4. 🚀 Implementa una solución más profesional

¿Necesitas que implemente la **Solución 2 con DTOs** del archivo `ARQUITECTURA_CORRECTA.md`?

