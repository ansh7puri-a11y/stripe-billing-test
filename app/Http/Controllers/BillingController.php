<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\PaymentIntent;
use Stripe\BillingPortal\Session as BillingPortalSession;

class BillingController extends Controller
{
    /**
     * Open Stripe Billing Portal for this customer (manage payment methods, invoices, etc.).
     *
     * In a real app, you would get $customerId from the authenticated user, e.g.:
     * $customerId = $request->user()->stripe_customer_id;
     */
    public function openBillingPortal(Request $request)
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));

        // For now, accept the customer ID from the query string in test mode
        $customerId = $request->query('customer_id');

        if (!$customerId) {
            return response()->json([
                'error' => 'Missing customer_id. Provide a real Stripe customer ID or wire this to your user model.',
            ], 422);
        }

        $session = BillingPortalSession::create([
            'customer'   => $customerId,
            'return_url' => url('/billing-portal-return'),
        ]);

        return redirect($session->url);
    }

    /**
     * Example of charging later using a dynamic amount from your portal.
     *
     * Expects JSON body:
     * {
     *   "customer_id": "cus_...",
     *   "payment_method_id": "pm_...",
     *   "amount": 150.00
     * }
     */
    public function chargeExample(Request $request)
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));

        $customerId      = $request->input('customer_id');
        $paymentMethodId = $request->input('payment_method_id');
        $amountInDollars = $request->input('amount'); // e.g. 150.00

        if (!$customerId || !$paymentMethodId || !$amountInDollars) {
            return response()->json(['error' => 'Missing parameters'], 422);
        }

        if (!is_numeric($amountInDollars) || $amountInDollars <= 0) {
            return response()->json(['error' => 'Amount must be a positive number'], 422);
        }

        $amountInCents = (int) round($amountInDollars * 100);

        $paymentIntent = PaymentIntent::create([
            'amount'        => $amountInCents,
            'currency'      => 'aud',
            'customer'      => $customerId,
            'payment_method'=> $paymentMethodId,
            'off_session'   => true,
            'confirm'       => true,
        ]);

        return response()->json([
            'message'        => 'Charge created',
            'payment_intent' => $paymentIntent->id,
            'status'         => $paymentIntent->status,
        ]);
    }
}