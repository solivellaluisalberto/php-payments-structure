<?php
/**
 * EJEMPLO COMPLETO: Pago con Stripe usando la nueva arquitectura con DTOs
 * 
 * Este ejemplo muestra cómo usar el PaymentManager con la nueva arquitectura.
 */

require_once 'bootstrap.php';

use Luisalbertomurciasolivella\Payments\Services\Payments\PaymentManager;
use Luisalbertomurciasolivella\Payments\Enums\PaymentProvider;
use Luisalbertomurciasolivella\Payments\DTOs\PaymentRequest;

// Configuración desde .env
$config = getPaymentConfig();
$manager = new PaymentManager($config);

try {
    // Obtener el gateway de Stripe
    $stripeGateway = $manager->driver(PaymentProvider::STRIPE);
    
    // Crear una solicitud de pago
    $paymentRequest = new PaymentRequest(
        amount: 50.00,
        currency: 'EUR',
        orderId: 'ORDER-' . time(),
        metadata: [
            'customer_email' => 'cliente@example.com',
            'product_name' => 'Producto de ejemplo',
        ]
    );
    
    // Iniciar el pago
    $response = $stripeGateway->initiate($paymentRequest);
    
    // Verificar el tipo de respuesta
    if ($response->isApi()) {
        $clientSecret = $response->clientSecret;
        $paymentData = $response->data;
        
        // En este punto, pasarías el clientSecret al frontend
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Pago con Stripe</title>
            <script src="https://js.stripe.com/v3/"></script>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    max-width: 600px;
                    margin: 50px auto;
                    padding: 20px;
                }
                .payment-info {
                    background: #f0f8ff;
                    padding: 20px;
                    border-radius: 8px;
                    margin-bottom: 20px;
                }
                #payment-form {
                    background: white;
                    padding: 30px;
                    border-radius: 8px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                }
                #card-element {
                    padding: 12px;
                    border: 1px solid #ccc;
                    border-radius: 4px;
                    margin-bottom: 20px;
                }
                button {
                    background: #5469d4;
                    color: white;
                    padding: 12px 24px;
                    border: none;
                    border-radius: 4px;
                    font-size: 16px;
                    cursor: pointer;
                    width: 100%;
                }
                button:hover {
                    background: #4451b8;
                }
                button:disabled {
                    opacity: 0.6;
                    cursor: not-allowed;
                }
                #error-message {
                    color: #dc3545;
                    margin-top: 10px;
                }
                #success-message {
                    color: #28a745;
                    margin-top: 10px;
                    display: none;
                }
                .loading {
                    display: none;
                    text-align: center;
                    margin-top: 10px;
                }
            </style>
        </head>
        <body>
            <h1>🔐 Pago Seguro con Stripe</h1>
            
            <div class="payment-info">
                <h3>Información del Pago</h3>
                <p><strong>Importe:</strong> <?php echo $paymentRequest->amount; ?> €</p>
                <p><strong>Pedido:</strong> <?php echo $paymentRequest->orderId; ?></p>
                <p><strong>Estado:</strong> <?php echo $paymentData['status']; ?></p>
            </div>
            
            <form id="payment-form">
                <h3>Datos de la Tarjeta</h3>
                <div id="card-element"></div>
                <button type="submit" id="submit-button">
                    Pagar <?php echo $paymentRequest->amount; ?> €
                </button>
                <div class="loading" id="loading">
                    ⏳ Procesando pago...
                </div>
                <div id="error-message"></div>
                <div id="success-message">
                    ✅ ¡Pago completado con éxito!
                </div>
            </form>

            <script>
                // Clave pública desde variables de entorno
                const stripe = Stripe('<?php echo getStripePublicKey(); ?>');
                const elements = stripe.elements();
                const cardElement = elements.create('card', {
                    style: {
                        base: {
                            fontSize: '16px',
                            color: '#32325d',
                        }
                    }
                });
                cardElement.mount('#card-element');

                const form = document.getElementById('payment-form');
                const submitButton = document.getElementById('submit-button');
                const errorMessage = document.getElementById('error-message');
                const successMessage = document.getElementById('success-message');
                const loading = document.getElementById('loading');

                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    
                    submitButton.disabled = true;
                    loading.style.display = 'block';
                    errorMessage.textContent = '';

                    const {error, paymentIntent} = await stripe.confirmCardPayment(
                        '<?php echo $clientSecret; ?>',
                        {
                            payment_method: {
                                card: cardElement,
                                billing_details: {
                                    email: '<?php echo $paymentRequest->metadata['customer_email']; ?>'
                                }
                            }
                        }
                    );

                    loading.style.display = 'none';

                    if (error) {
                        errorMessage.textContent = error.message;
                        submitButton.disabled = false;
                    } else if (paymentIntent.status === 'succeeded') {
                        form.style.display = 'none';
                        successMessage.style.display = 'block';
                        
                        // Aquí harías una llamada a tu backend para confirmar el pedido
                        console.log('Payment Intent:', paymentIntent);
                        
                        setTimeout(() => {
                            window.location.href = 'pago-ok.php?payment_id=' + paymentIntent.id;
                        }, 2000);
                    }
                });
            </script>
        </body>
        </html>
        <?php
    }
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage();
}

