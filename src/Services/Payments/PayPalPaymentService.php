<?php

namespace Luisalbertomurciasolivella\Payments\Services\Payments;

use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentResponse;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentResult;
use Luisalbertomurciasolivella\Payments\Enums\PaymentType;
use PayPalCheckoutSdk\Core\PayPalHttpClient;
use PayPalCheckoutSdk\Core\SandboxEnvironment;
use PayPalCheckoutSdk\Core\ProductionEnvironment;
use PayPalCheckoutSdk\Orders\OrdersCreateRequest;
use PayPalCheckoutSdk\Orders\OrdersCaptureRequest;
use PayPalCheckoutSdk\Orders\OrdersGetRequest;
use PayPalCheckoutSdk\Payments\CapturesRefundRequest;
use PayPalHttp\HttpException;

/**
 * Servicio de pago para PayPal usando el nuevo SDK oficial
 * 
 * Instalar con: composer require paypal/paypal-checkout-sdk
 */
class PayPalPaymentService implements PaymentGateway
{
    private PayPalHttpClient $client;
    private string $environment;

    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        ?string $environment = null
    ) {
        // Prioridad: 1. Parámetro, 2. Variable de entorno, 3. Excepción o default
        $clientId = $clientId ?? $_ENV['PAYPAL_CLIENT_ID'] ?? null;
        $clientSecret = $clientSecret ?? $_ENV['PAYPAL_CLIENT_SECRET'] ?? null;
        $this->environment = $environment ?? $_ENV['PAYPAL_ENVIRONMENT'] ?? 'sandbox';
        
        if (!$clientId) {
            throw new \Exception(
                'PayPal Client ID not configured. ' .
                'Set PAYPAL_CLIENT_ID in .env or pass it to constructor.'
            );
        }
        
        if (!$clientSecret) {
            throw new \Exception(
                'PayPal Client Secret not configured. ' .
                'Set PAYPAL_CLIENT_SECRET in .env or pass it to constructor.'
            );
        }
        
        // Configurar el entorno
        $env = $this->environment === 'live'
            ? new ProductionEnvironment($clientId, $clientSecret)
            : new SandboxEnvironment($clientId, $clientSecret);
        
        // Crear el cliente HTTP
        $this->client = new PayPalHttpClient($env);
    }

    public function initiate(PaymentRequest $request): PaymentResponse
    {
        try {
            // Crear la petición de orden
            $orderRequest = new OrdersCreateRequest();
            $orderRequest->prefer('return=representation');
            
            // Construir el body de la orden
            $orderRequest->body = [
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'reference_id' => $request->orderId,
                        'amount' => [
                            'currency_code' => strtoupper($request->currency),
                            'value' => number_format($request->amount, 2, '.', ''),
                        ],
                        'description' => $request->metadata['description'] ?? 'Pago',
                    ]
                ],
                'application_context' => [
                    'brand_name' => $request->metadata['brand_name'] ?? 'Mi Tienda',
                    'landing_page' => 'BILLING',
                    'user_action' => 'PAY_NOW',
                    'return_url' => $request->returnUrl ?? 'http://localhost/pago-ok',
                    'cancel_url' => $request->cancelUrl ?? 'http://localhost/pago-error',
                ]
            ];
            
            // Ejecutar la petición
            $response = $this->client->execute($orderRequest);
            
            // Obtener la URL de aprobación
            $approveUrl = null;
            foreach ($response->result->links as $link) {
                if ($link->rel === 'approve') {
                    $approveUrl = $link->href;
                    break;
                }
            }
            
            // Generar HTML de redirección
            $formHtml = $this->generateRedirectForm($approveUrl);
            
            return new PaymentResponse(
                type: PaymentType::REDIRECT,
                data: [
                    'order_id' => $response->result->id,
                    'status' => $response->result->status,
                    'amount' => $request->amount,
                    'currency' => $request->currency,
                    'reference_id' => $request->orderId,
                    'create_time' => $response->result->create_time ?? null,
                ],
                redirectUrl: $approveUrl,
                formHtml: $formHtml
            );
            
        } catch (HttpException $e) {
            $message = $e->getMessage();
            if ($e->statusCode) {
                $message .= " (HTTP {$e->statusCode})";
            }
            throw new \Exception("Error al crear pago en PayPal: " . $message);
        } catch (\Exception $e) {
            throw new \Exception("Error al crear pago en PayPal: " . $e->getMessage());
        }
    }

    public function capture(string $paymentId): PaymentResult
    {
        try {
            // Capturar la orden
            $request = new OrdersCaptureRequest($paymentId);
            $request->prefer('return=representation');
            
            // Ejecutar la captura
            $response = $this->client->execute($request);
            
            $result = $response->result;
            $success = $result->status === 'COMPLETED';
            
            // Obtener el ID de la captura
            $captureId = null;
            if (isset($result->purchase_units[0]->payments->captures[0])) {
                $captureId = $result->purchase_units[0]->payments->captures[0]->id;
            }
            
            return new PaymentResult(
                success: $success,
                status: strtolower($result->status),
                paymentId: $paymentId,
                transactionId: $captureId,
                message: $success ? 'Pago capturado correctamente' : 'Error al capturar pago',
                data: json_decode(json_encode($result), true)
            );
            
        } catch (HttpException $e) {
            $message = $e->getMessage();
            if ($e->statusCode) {
                $message .= " (HTTP {$e->statusCode})";
            }
            return new PaymentResult(
                success: false,
                status: 'error',
                paymentId: $paymentId,
                message: "Error: " . $message
            );
        } catch (\Exception $e) {
            return new PaymentResult(
                success: false,
                status: 'error',
                paymentId: $paymentId,
                message: "Error: " . $e->getMessage()
            );
        }
    }

    public function refund(string $paymentId, ?float $amount = null): PaymentResult
    {
        try {
            // $paymentId aquí debería ser el capture_id, no el order_id
            $request = new CapturesRefundRequest($paymentId);
            $request->prefer('return=representation');
            
            // Si se especifica un importe, reembolso parcial
            if ($amount !== null) {
                $request->body = [
                    'amount' => [
                        'value' => number_format($amount, 2, '.', ''),
                        'currency_code' => 'EUR' // En producción, guardar la moneda original
                    ]
                ];
            }
            
            // Ejecutar el reembolso
            $response = $this->client->execute($request);
            
            $result = $response->result;
            $success = $result->status === 'COMPLETED';
            
            return new PaymentResult(
                success: $success,
                status: strtolower($result->status),
                paymentId: $paymentId,
                transactionId: $result->id,
                message: $success ? 'Reembolso procesado' : 'Error al procesar reembolso',
                data: json_decode(json_encode($result), true)
            );
            
        } catch (HttpException $e) {
            $message = $e->getMessage();
            if ($e->statusCode) {
                $message .= " (HTTP {$e->statusCode})";
            }
            return new PaymentResult(
                success: false,
                status: 'error',
                paymentId: $paymentId,
                message: "Error: " . $message
            );
        } catch (\Exception $e) {
            return new PaymentResult(
                success: false,
                status: 'error',
                paymentId: $paymentId,
                message: "Error: " . $e->getMessage()
            );
        }
    }

    public function getStatus(string $paymentId): PaymentResult
    {
        try {
            // Obtener detalles de la orden
            $request = new OrdersGetRequest($paymentId);
            
            // Ejecutar la petición
            $response = $this->client->execute($request);
            
            $result = $response->result;
            $status = $result->status;
            $success = $status === 'COMPLETED';
            
            return new PaymentResult(
                success: $success,
                status: strtolower($status),
                paymentId: $paymentId,
                message: $this->getStatusMessage($status),
                data: json_decode(json_encode($result), true)
            );
            
        } catch (HttpException $e) {
            $message = $e->getMessage();
            if ($e->statusCode) {
                $message .= " (HTTP {$e->statusCode})";
            }
            return new PaymentResult(
                success: false,
                status: 'error',
                paymentId: $paymentId,
                message: "Error: " . $message
            );
        } catch (\Exception $e) {
            return new PaymentResult(
                success: false,
                status: 'error',
                paymentId: $paymentId,
                message: "Error: " . $e->getMessage()
            );
        }
    }
    
    /**
     * Generar formulario HTML de redirección
     */
    private function generateRedirectForm(string $approveUrl): string
    {
        return <<<HTML
        <form id="paypal-redirect-form" action="{$approveUrl}" method="GET" style="display: none;">
            <button type="submit" id="paypal-submit-btn">Ir a PayPal</button>
        </form>
        <script>
            // Auto-enviar después de cargar
            window.addEventListener('load', function() {
                document.getElementById('paypal-redirect-form').submit();
            });
        </script>
        HTML;
    }
    
    private function getStatusMessage(string $status): string
    {
        return match($status) {
            'CREATED' => 'Orden creada, pendiente de aprobación',
            'SAVED' => 'Orden guardada',
            'APPROVED' => 'Orden aprobada, pendiente de captura',
            'VOIDED' => 'Orden anulada',
            'COMPLETED' => 'Pago completado',
            'PAYER_ACTION_REQUIRED' => 'Requiere acción del pagador',
            default => 'Estado desconocido: ' . $status
        };
    }
}
