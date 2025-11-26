# 🏦 Redsys - Tipos de Transacción

Referencia rápida de los tipos de transacción soportados por Redsys.

## 📋 Tipos Principales

| Tipo | Nombre | Descripción | Soporte |
|------|--------|-------------|---------|
| **0** | Autorización | Pago normal | ✅ Redirección + REST/SOAP |
| **1** | Preautorización | Reserva de importe | ✅ Redirección + REST/SOAP |
| **2** | Confirmación | Confirmar preautorización | ✅ Redirección + REST/SOAP |
| **3** | Devolución | Devolución con original | ✅ Redirección + REST/SOAP |
| **7** | Preautorización Separada | Preautorización sin cargo | ✅ Redirección + REST/SOAP |
| **8** | Confirmación Separada | Confirmar preauth separada | ✅ Redirección + REST/SOAP |
| **9** | Anulación | Anular transacción | ✅ Redirección + REST/SOAP |
| **11** | Preautorización de reemplazo | Modificar preautorización | ✅ Redirección + REST/SOAP |
| **15** | Paygold | Pago aplazado | ✅ Redirección + REST/SOAP |
| **17** | Autenticación Puce | Autenticación tarjeta | ✅ REST/SOAP |
| **34** | Devolución sin original | Devolución sin transacción previa | ✅ Redirección + REST/SOAP |
| **37** | Premio de apuestas | Para apuestas | ✅ REST/SOAP |
| **45** | Anulación de pago | Anular pago | ✅ Redirección + REST/SOAP |
| **46** | Anulación de devolución | Anular devolución | ✅ Redirección + REST/SOAP |
| **47** | Anulación de confirmación | Anular confirmación | ✅ Redirección + REST/SOAP |
| **51** | Modificación Paygold | Modificar caducidad enlace | ✅ Redirección + REST/SOAP |

---

## 🎯 Tipos Más Usados

### 1. Tipo 0 - Autorización (Pago Normal)
```php
$tpv->setTransactiontype('0');
```
- Uso más común
- Cargo inmediato
- Implementado en: `RedsysPaymentService::initiate()`

### 2. Tipo 3 - Devolución
```php
$tpv->setTransactiontype('3');
```
- Devolver dinero de una transacción anterior
- Requiere número de pedido original
- Implementado en: `RedsysPaymentService::refund()`

### 3. Tipo 34 - Devolución sin Original
```php
$tpv->setTransactiontype('34');
```
- Devolver dinero sin transacción previa en el sistema
- Útil para devoluciones manuales

---

## 💻 Implementación en Nuestro Sistema

### ✅ Implementados

#### Tipo 0 - Autorización
```php
// En initiate()
$tpv->setTransactiontype('0'); // Pago normal
```

#### Tipo 3 - Devolución
```php
// En refund()
$tpv->setTransactiontype('3'); // Devolución
```

### ⚠️ Pendientes de Implementar

Si necesitas otros tipos, puedes extender fácilmente:

```php
class RedsysPaymentService implements PaymentGateway
{
    // Añadir método para preautorización
    public function preauthorize(PaymentRequest $request): PaymentResponse
    {
        $tpv = new Tpv();
        $tpv->setTransactiontype('1'); // Preautorización
        // ... resto del código
    }
    
    // Añadir método para confirmar
    public function confirm(string $paymentId): PaymentResult
    {
        $tpv = new Tpv();
        $tpv->setTransactiontype('2'); // Confirmación
        // ... resto del código
    }
    
    // Añadir método para anular
    public function cancel(string $paymentId): PaymentResult
    {
        $tpv = new Tpv();
        $tpv->setTransactiontype('9'); // Anulación
        // ... resto del código
    }
}
```

---

## 🔄 Flujos Típicos

### Flujo 1: Pago Simple
```
1. Tipo 0 (Autorización) → Cargo inmediato
2. Si error → Fin
3. Si necesita devolución → Tipo 3 (Devolución)
```

### Flujo 2: Preautorización + Confirmación
```
1. Tipo 1 (Preautorización) → Reserva el importe
2. ... procesar pedido, verificar stock, etc.
3A. Si todo OK → Tipo 2 (Confirmación) → Cargo real
3B. Si hay problema → Tipo 9 (Anulación) → Liberar reserva
```

### Flujo 3: Devolución
```
1. Cliente solicita devolución
2. Tipo 3 (Devolución) → Especificar pedido original
3. Verificar respuesta
4. Actualizar estado en BD
```

---

## 📚 Códigos de Respuesta

Todos los tipos devuelven códigos de respuesta:

- **0000-0099**: ✅ Operación exitosa
- **0101-9999**: ❌ Operación rechazada

### Códigos Comunes de Devolución

| Código | Significado |
|--------|-------------|
| 0400 | Devolución aceptada |
| 0900 | Transacción anulada (reversión) |
| 0480 | Devolución sin original aceptada |

---

## 🔐 Seguridad

**Importante:** Todas las transacciones requieren:
1. Firma HMAC-SHA256
2. Parámetros codificados en Base64
3. Verificación de firma en respuesta

```php
// Generar firma
$signature = $tpv->generateMerchantSignature($secretKey);
$tpv->setMerchantSignature($signature);

// Verificar respuesta
if ($tpv->check($secretKey, $response)) {
    // Firma válida
}
```

---

## 🌐 Entornos

### Test (Pruebas)
```php
$tpv->setEnvironment('test');      // Redirección
$tpv->setEnvironment('restTest');  // REST API
```

### Live (Producción)
```php
$tpv->setEnvironment('live');      // Redirección
$tpv->setEnvironment('restLive');  // REST API
```

---

## 📖 Documentación Oficial

- [Manual de Integración Redsys](https://pagosonline.redsys.es/desarrolladores.html)
- [Tabla de Tipos de Transacción](vendor/sermepa/sermepa/doc/Tabla DS_MERCHANT_TRANSACTIONTYPE.md)
- [Códigos de Respuesta](vendor/sermepa/sermepa/doc/Códigos de Respuesta.md)

---

## 💡 Notas

- Los tipos de transacción se envían como **string** de 1-2 dígitos
- Algunos tipos solo están disponibles en REST/SOAP
- Otros soportan ambos métodos (Redirección + REST/SOAP)
- La mayoría de proyectos solo necesitan tipos **0** y **3**

---

**Última actualización:** Noviembre 2025  
**Versión del sistema:** 2.1

