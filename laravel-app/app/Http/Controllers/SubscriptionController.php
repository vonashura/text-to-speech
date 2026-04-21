<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

/**
 * Controlador de Suscripciones (Stripe Cashier).
 */
class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('subscription.plans', [
            'isPro' => $user->isPro(),
            'onGracePeriod' => $user->subscribed('default') && $user->subscription('default')?->onGracePeriod(),
        ]);
    }

    public function checkout(Request $request)
    {
        $user = $request->user();
        $priceId = config('cashier.monthly_price_id');

        if ($user->isPro()) {
            return redirect()->route('dashboard')->with('info', 'Ya tienes el plan Pro activo.');
        }

        return $user->newSubscription('default', $priceId)
            ->checkout([
                'success_url' => route('subscription.success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('subscription.plans'),
            ]);
    }

    public function success(Request $request)
    {
        return view('subscription.success');
    }

    public function billingPortal(Request $request): RedirectResponse
    {
        return $request->user()->redirectToBillingPortal(route('dashboard'));
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->user()->subscription('default')?->cancel();

        return redirect()->route('subscription.plans')
            ->with('success', 'Suscripción cancelada. Seguirás con acceso Pro hasta el final del período.');
    }
}
