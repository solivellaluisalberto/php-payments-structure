<?php

namespace Luisalbertomurciasolivella\Payments\Services\Payments;

use Luisalbertomurciasolivella\Payments\Enums\PaymentProvider;

class PaymentManager
{
    private array $gateways = [];
    private array $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * Obtener el gateway de pago para el proveedor especificado
     */
    public function driver(PaymentProvider $provider): PaymentGateway
    {
        // Usar caché para no crear múltiples instancias
        if (isset($this->gateways[$provider->value])) {
            return $this->gateways[$provider->value];
        }

        $gateway = match($provider) {
            PaymentProvider::STRIPE => $this->createStripeGateway(),
            PaymentProvider::REDSYS => $this->createRedsysGateway(),
            PaymentProvider::PAYPAL => $this->createPayPalGateway(),
            PaymentProvider::CASH => throw new \Exception('Cash payment does not require online processing'),
        };

        $this->gateways[$provider->value] = $gateway;
        
        return $gateway;
    }

    private function createStripeGateway(): StripePaymentService
    {
        return new StripePaymentService(
            apiKey: $this->config['stripe']['api_key'] ?? null
        );
    }

    private function createRedsysGateway(): RedsysPaymentService
    {
        return new RedsysPaymentService(
            merchantCode: $this->config['redsys']['merchant_code'] ?? null,
            secretKey: $this->config['redsys']['secret_key'] ?? null,
            terminal: $this->config['redsys']['terminal'] ?? null,
            environment: $this->config['redsys']['environment'] ?? null
        );
    }

    private function createPayPalGateway(): PayPalPaymentService
    {
        return new PayPalPaymentService(
            clientId: $this->config['paypal']['client_id'] ?? null,
            clientSecret: $this->config['paypal']['client_secret'] ?? null,
            environment: $this->config['paypal']['environment'] ?? null
        );
    }
}
