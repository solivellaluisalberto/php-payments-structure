<?php

namespace Luisalbertomurciasolivella\Payments\Services\Payments;

use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentResponse;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentResult;
use Luisalbertomurciasolivella\Payments\Enums\PaymentType;
use Stripe\StripeClient;
use Stripe\Exception\ApiErrorException;

class StripePaymentService implements PaymentGateway
{
    private StripeClient $stripe;

    public function __construct(?string $apiKey = null)
    {
        // Prioridad: 1. Parámetro, 2. Variable de entorno, 3. Excepción
        $key = $apiKey ?? $_ENV['STRIPE_SECRET_KEY'] ?? null;
        
        if (!$key) {
            throw new \Exception(
                'Stripe API key not configured. ' .
                'Set STRIPE_SECRET_KEY in .env or pass it to constructor.'
            );
        }
        
        $this->stripe = new StripeClient($key);
    }

    public function initiate(PaymentRequest $request): PaymentResponse
    {
        try {
            // Convertir el importe a centavos
            $amountInCents = (int)($request->amount * 100);
            
            // Crear PaymentIntent en Stripe
            $paymentIntent = $this->stripe->paymentIntents->create([
                'amount' => $amountInCents,
                'currency' => strtolower($request->currency),
                'metadata' => array_merge($request->metadata, [
                    'order_id' => $request->orderId,
                ]),
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
            ]);

            // Devolver respuesta con el client_secret para el frontend
            return new PaymentResponse(
                type: PaymentType::API,
                data: [
                    'id' => $paymentIntent->id,
                    'amount' => $paymentIntent->amount,
                    'currency' => $paymentIntent->currency,
                    'status' => $paymentIntent->status,
                    'created' => $paymentIntent->created,
                ],
                clientSecret: $paymentIntent->client_secret
            );
            
        } catch (ApiErrorException $e) {
            throw new \Exception("Error al crear pago en Stripe: " . $e->getMessage());
        }
    }

    public function capture(string $paymentId): PaymentResult
    {
        try {
            $paymentIntent = $this->stripe->paymentIntents->capture($paymentId);
            
            return new PaymentResult(
                success: $paymentIntent->status === 'succeeded',
                status: $paymentIntent->status,
                paymentId: $paymentIntent->id,
                transactionId: $paymentIntent->charges->data[0]->id ?? null,
                message: $paymentIntent->status === 'succeeded' ? 'Pago capturado exitosamente' : 'Error al capturar pago',
                data: $paymentIntent->toArray()
            );
            
        } catch (ApiErrorException $e) {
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
            $refundData = ['payment_intent' => $paymentId];
            
            if ($amount !== null) {
                $refundData['amount'] = (int)($amount * 100);
            }
            
            $refund = $this->stripe->refunds->create($refundData);
            
            return new PaymentResult(
                success: $refund->status === 'succeeded',
                status: $refund->status,
                paymentId: $paymentId,
                transactionId: $refund->id,
                message: 'Reembolso procesado',
                data: $refund->toArray()
            );
            
        } catch (ApiErrorException $e) {
            return new PaymentResult(
                success: false,
                status: 'error',
                paymentId: $paymentId,
                message: "Error al procesar reembolso: " . $e->getMessage()
            );
        }
    }

    public function getStatus(string $paymentId): PaymentResult
    {
        try {
            $paymentIntent = $this->stripe->paymentIntents->retrieve($paymentId);
            
            return new PaymentResult(
                success: $paymentIntent->status === 'succeeded',
                status: $paymentIntent->status,
                paymentId: $paymentIntent->id,
                transactionId: $paymentIntent->charges->data[0]->id ?? null,
                message: $this->getStatusMessage($paymentIntent->status),
                data: $paymentIntent->toArray()
            );
            
        } catch (ApiErrorException $e) {
            return new PaymentResult(
                success: false,
                status: 'error',
                paymentId: $paymentId,
                message: "Error al obtener estado: " . $e->getMessage()
            );
        }
    }
    
    private function getStatusMessage(string $status): string
    {
        return match($status) {
            'succeeded' => 'Pago completado',
            'processing' => 'Pago en proceso',
            'requires_payment_method' => 'Requiere método de pago',
            'requires_confirmation' => 'Requiere confirmación',
            'requires_action' => 'Requiere acción del usuario',
            'canceled' => 'Pago cancelado',
            'failed' => 'Pago fallido',
            default => 'Estado desconocido'
        };
    }
}
