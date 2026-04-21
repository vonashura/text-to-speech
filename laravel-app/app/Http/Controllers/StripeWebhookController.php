<?php

namespace App\Http\Controllers;

use Laravel\Cashier\Http\Controllers\WebhookController as CashierController;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controlador de Webhooks de Stripe.
 * Hereda de CashierController que maneja automáticamente los eventos de suscripción.
 *
 * Registrar en Stripe Dashboard: POST https://tudominio.com/stripe/webhook
 * Eventos recomendados:
 *   - customer.subscription.created / updated / deleted
 *   - invoice.payment_succeeded / invoice.payment_failed
 */
class StripeWebhookController extends CashierController
{
    /**
     * Manejador de webhook (punto de entrada unificado de Cashier).
     * Este método hereda toda la lógica de Cashier y añade nuestros handlers.
     */
    protected function handleInvoicePaymentSucceeded(array $payload): Response
    {
        $customerId = $payload['data']['object']['customer'] ?? null;

        if ($customerId) {
            $user = User::where('stripe_id', $customerId)->first();
            if ($user) {
                Log::info("Stripe: Pago exitoso para user #{$user->id} ({$user->email})");
                // TODO: Enviar email de bienvenida Pro
            }
        }

        return $this->successMethod();
    }

    protected function handleInvoicePaymentFailed(array $payload): Response
    {
        $customerId = $payload['data']['object']['customer'] ?? null;

        if ($customerId) {
            $user = User::where('stripe_id', $customerId)->first();
            if ($user) {
                Log::warning("Stripe: Pago fallido para user #{$user->id}");
                // TODO: Enviar email de aviso al usuario
            }
        }

        return $this->successMethod();
    }
}
