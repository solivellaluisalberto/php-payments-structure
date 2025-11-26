<?php

namespace Luisalbertomurciasolivella\Payments\Services\Payments;

use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentResponse;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentResult;

interface PaymentGateway
{
    /**
     * Iniciar un nuevo pago
     */
    public function initiate(PaymentRequest $request): PaymentResponse;
    
    /**
     * Capturar/confirmar un pago
     */
    public function capture(string $paymentId): PaymentResult;
    
    /**
     * Reembolsar un pago
     */
    public function refund(string $paymentId, ?float $amount = null): PaymentResult;
    
    /**
     * Obtener el estado de un pago
     */
    public function getStatus(string $paymentId): PaymentResult;
}

