<?php

namespace Luisalbertomurciasolivella\Payments\Services\Payments;

use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentResponse;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentResult;
use Luisalbertomurciasolivella\Payments\Enums\PaymentType;
use Sermepa\Tpv\Tpv;
use Sermepa\Tpv\TpvException;

class RedsysPaymentService implements PaymentGateway
{
    private string $merchantCode;
    private string $secretKey;
    private string $terminal;
    private string $environment;

    public function __construct(
        ?string $merchantCode = null,
        ?string $secretKey = null,
        ?string $terminal = null,
        ?string $environment = null
    ) {
        // Prioridad: 1. Parámetro, 2. Variable de entorno, 3. Excepción o default
        $this->merchantCode = $merchantCode ?? $_ENV['REDSYS_MERCHANT_CODE'] ?? null;
        $this->secretKey = $secretKey ?? $_ENV['REDSYS_SECRET_KEY'] ?? null;
        $this->terminal = $terminal ?? $_ENV['REDSYS_TERMINAL'] ?? '1';
        $this->environment = $environment ?? $_ENV['REDSYS_ENVIRONMENT'] ?? 'test';
        
        if (!$this->merchantCode) {
            throw new \Exception(
                'Redsys Merchant Code not configured. ' .
                'Set REDSYS_MERCHANT_CODE in .env or pass it to constructor.'
            );
        }
        
        if (!$this->secretKey) {
            throw new \Exception(
                'Redsys Secret Key not configured. ' .
                'Set REDSYS_SECRET_KEY in .env or pass it to constructor.'
            );
        }
    }

    public function initiate(PaymentRequest $request): PaymentResponse
    {
        try {
            $tpv = new Tpv();
            
            // Configuración del TPV
            $tpv->setAmount($request->amount);
            $tpv->setOrder($this->generateOrderNumber($request->orderId));
            $tpv->setMerchantcode($this->merchantCode);
            $tpv->setCurrency($this->getCurrencyCode($request->currency));
            $tpv->setTransactiontype('0'); // 0 = Autorización
            $tpv->setTerminal($this->terminal);
            
            // Establecer método de pago
            $paymentMethodCode = $request->paymentMethod?->getRedsysCode() ?? 'C';
            $tpv->setMethod($paymentMethodCode); // T=Tarjeta, z=Bizum, C=Todos
            
            $tpv->setVersion('HMAC_SHA256_V1');
            $tpv->setEnvironment($this->environment);
            
            // URLs de retorno
            if ($request->notificationUrl) {
                $tpv->setNotification($request->notificationUrl);
            }
            if ($request->returnUrl) {
                $tpv->setUrlOk($request->returnUrl);
            }
            if ($request->cancelUrl) {
                $tpv->setUrlKo($request->cancelUrl);
            }
            
            // Metadata
            if (isset($request->metadata['product_description'])) {
                $tpv->setProductDescription($request->metadata['product_description']);
            }
            if (isset($request->metadata['merchant_name'])) {
                $tpv->setTradeName($request->metadata['merchant_name']);
            }
            if (isset($request->metadata['customer_name'])) {
                $tpv->setTitular($request->metadata['customer_name']);
            }
            
            // Generar firma
            $signature = $tpv->generateMerchantSignature($this->secretKey);
            $tpv->setMerchantSignature($signature);
            
            // Generar formulario HTML
            $formHtml = $tpv->createForm();
            
            // Determinar URL del TPV según el entorno
            $tpvUrl = $this->environment === 'live' 
                ? 'https://sis.redsys.es/sis/realizarPago'
                : 'https://sis-t.redsys.es:25443/sis/realizarPago';
            
            return new PaymentResponse(
                type: PaymentType::REDIRECT,
                data: [
                    'order' => $request->orderId,
                    'amount' => $request->amount,
                    'currency' => $request->currency,
                    'merchant_code' => $this->merchantCode,
                    'terminal' => $this->terminal,
                ],
                redirectUrl: $tpvUrl,
                formHtml: $formHtml
            );
            
        } catch (TpvException $e) {
            throw new \Exception("Error al crear pago en Redsys: " . $e->getMessage());
        }
    }

    public function capture(string $paymentId): PaymentResult
    {
        // Redsys no soporta captura separada en el flujo estándar
        // La autorización y captura se hacen juntas
        return new PaymentResult(
            success: false,
            status: 'not_supported',
            paymentId: $paymentId,
            message: 'Redsys no soporta captura separada en el flujo estándar'
        );
    }

    public function refund(string $paymentId, ?float $amount = null): PaymentResult
    {
        try {
            $tpv = new Tpv();
            
            // Configuración para devolución
            $tpv->setAmount($amount ?? 0); // Si no se especifica importe, devolución total
            $tpv->setOrder($this->generateOrderNumber($paymentId));
            $tpv->setMerchantcode($this->merchantCode);
            $tpv->setCurrency('978'); // EUR
            $tpv->setTransactiontype('3'); // 3 = Devolución
            $tpv->setTerminal($this->terminal);
            $tpv->setVersion('HMAC_SHA256_V1');
            $tpv->setEnvironment($this->environment === 'live' ? 'restLive' : 'restTest');
            
            // Generar firma
            $signature = $tpv->generateMerchantSignature($this->secretKey);
            $tpv->setMerchantSignature($signature);
            
            // Enviar petición REST
            $response = json_decode($tpv->send(), true);
            
            // Verificar si hay error
            if (isset($response['errorCode'])) {
                return new PaymentResult(
                    success: false,
                    status: 'error',
                    paymentId: $paymentId,
                    message: 'Error de Redsys: ' . $response['errorCode']
                );
            }
            
            // Verificar firma de respuesta
            if (!$tpv->check($this->secretKey, $response)) {
                return new PaymentResult(
                    success: false,
                    status: 'error',
                    paymentId: $paymentId,
                    message: 'Firma inválida en respuesta de devolución'
                );
            }
            
            // Decodificar parámetros
            $parameters = $tpv->getMerchantParameters($response['Ds_MerchantParameters']);
            $responseCode = (int)$parameters['Ds_Response'];
            $success = $responseCode >= 0 && $responseCode <= 99;
            
            return new PaymentResult(
                success: $success,
                status: $success ? 'refunded' : 'failed',
                paymentId: $paymentId,
                transactionId: $parameters['Ds_AuthorisationCode'] ?? null,
                message: $success ? 'Devolución procesada correctamente' : $this->getErrorMessage($responseCode),
                data: $parameters
            );
            
        } catch (TpvException $e) {
            return new PaymentResult(
                success: false,
                status: 'error',
                paymentId: $paymentId,
                message: 'Error al procesar devolución: ' . $e->getMessage()
            );
        } catch (\Exception $e) {
            return new PaymentResult(
                success: false,
                status: 'error',
                paymentId: $paymentId,
                message: 'Error: ' . $e->getMessage()
            );
        }
    }

    public function getStatus(string $paymentId): PaymentResult
    {
        // Redsys no tiene API REST pública para consultar estados
        // El estado se obtiene mediante las notificaciones
        return new PaymentResult(
            success: false,
            status: 'not_supported',
            paymentId: $paymentId,
            message: 'Redsys no soporta consulta de estado. Use las notificaciones.'
        );
    }
    
    /**
     * Verificar y procesar la notificación de Redsys
     */
    public function handleNotification(array $postData): PaymentResult
    {
        try {
            if (!isset($postData['Ds_SignatureVersion']) || 
                !isset($postData['Ds_MerchantParameters']) || 
                !isset($postData['Ds_Signature'])) {
                throw new \Exception('Faltan parámetros en la notificación');
            }
            
            $tpv = new Tpv();
            
            // Verificar firma
            if (!$tpv->check($this->secretKey, $postData)) {
                throw new \Exception('Firma inválida - posible intento de fraude');
            }
            
            // Decodificar parámetros
            $parameters = $tpv->getMerchantParameters($postData['Ds_MerchantParameters']);
            
            $responseCode = (int)$parameters['Ds_Response'];
            $success = $responseCode >= 0 && $responseCode <= 99;
            
            return new PaymentResult(
                success: $success,
                status: $success ? 'succeeded' : 'failed',
                paymentId: $parameters['Ds_Order'] ?? null,
                transactionId: $parameters['Ds_AuthorisationCode'] ?? null,
                message: $success ? 'Pago completado' : $this->getErrorMessage($responseCode),
                data: $parameters
            );
            
        } catch (\Exception $e) {
            return new PaymentResult(
                success: false,
                status: 'error',
                message: $e->getMessage()
            );
        }
    }
    
    private function generateOrderNumber(string $orderId): string
    {
        // Redsys requiere un número de pedido de máximo 12 caracteres
        // Solo alfanumérico, sin caracteres especiales
        $cleaned = preg_replace('/[^a-zA-Z0-9]/', '', $orderId);
        return substr(str_pad($cleaned, 12, '0', STR_PAD_LEFT), 0, 12);
    }
    
    private function getCurrencyCode(string $currency): string
    {
        // Códigos ISO 4217
        return match(strtoupper($currency)) {
            'EUR' => '978',
            'USD' => '840',
            'GBP' => '826',
            'JPY' => '392',
            default => '978' // EUR por defecto
        };
    }
    
    private function getErrorMessage(int $code): string
    {
        $errors = [
            101 => 'Tarjeta caducada',
            102 => 'Tarjeta en excepción transitoria o bajo sospecha de fraude',
            104 => 'Operación no permitida para esa tarjeta o terminal',
            106 => 'Intentos de PIN excedidos',
            116 => 'Disponible insuficiente',
            118 => 'Tarjeta no registrada',
            125 => 'Tarjeta no efectiva',
            129 => 'Código de seguridad (CVV2/CVC2) incorrecto',
            180 => 'Tarjeta ajena al servicio',
            184 => 'Error en la autenticación del titular',
            190 => 'Denegación del emisor sin especificar motivo',
            191 => 'Fecha de caducidad errónea',
            913 => 'Pedido repetido',
            944 => 'Sesión incorrecta',
        ];
        
        return $errors[$code] ?? "Error desconocido (código: $code)";
    }
}
