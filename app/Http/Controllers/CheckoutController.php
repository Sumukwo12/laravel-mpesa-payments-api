<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Rules\KenyanPhone;
use App\Services\Mpesa\MpesaException;
use App\Services\PaymentService;
use App\Support\DemoMenu;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Browser demo of the payment flow. Runs server-side so the API key and
 * Daraja credentials never reach the browser.
 */
class CheckoutController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(): View
    {
        return view('checkout.index', [
            'items' => DemoMenu::ITEMS,
            'simulate' => config('mpesa.simulate'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', new KenyanPhone],
            'qty' => ['required', 'array'],
            'qty.*' => ['integer', 'min:0', 'max:10'],
        ]);

        $order = DemoMenu::price($data['qty']);

        if ($order['total'] < 1) {
            return back()->withInput()->withErrors(['qty' => 'Add at least one item.']);
        }

        try {
            $payment = $this->payments->initiate(
                phone: PhoneNumber::normalize($data['phone']),
                amount: $order['total'],
                accountReference: 'ORD-'.Str::upper(Str::random(6)),
                description: 'Demo order',
            );
        } catch (MpesaException $e) {
            return back()->withInput()->withErrors(['phone' => 'M-Pesa could not send the prompt: '.$e->getMessage()]);
        }

        session()->put("orders.{$payment->id}", $order['lines']);

        return redirect()->route('checkout.show', $payment);
    }

    public function show(Payment $payment): View
    {
        return view('checkout.show', [
            'payment' => $payment,
            'lines' => session("orders.{$payment->id}", []),
            'simulate' => config('mpesa.simulate'),
        ]);
    }

    public function status(Payment $payment): JsonResponse
    {
        return response()->json(['status' => $payment->status->value]);
    }

    public function refresh(Payment $payment): RedirectResponse
    {
        try {
            $this->payments->refresh($payment);
        } catch (MpesaException) {
            return back()->with('notice', 'M-Pesa is still waiting for the customer.');
        }

        return back();
    }

    /**
     * Demo only: play the part of Safaricom and send the callback.
     */
    public function simulate(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless(config('mpesa.simulate'), 404);

        $outcome = $request->validate(['outcome' => ['required', 'in:paid,cancelled,insufficient']])['outcome'];

        [$code, $desc] = match ($outcome) {
            'paid' => [0, 'The service request is processed successfully.'],
            'cancelled' => [1032, 'Request cancelled by user'],
            'insufficient' => [1, 'The balance is insufficient for the transaction'],
        };

        $callback = [
            'MerchantRequestID' => $payment->merchant_request_id,
            'CheckoutRequestID' => $payment->checkout_request_id,
            'ResultCode' => $code,
            'ResultDesc' => $desc,
        ];

        if ($code === 0) {
            $callback['CallbackMetadata'] = ['Item' => [
                ['Name' => 'Amount', 'Value' => $payment->amount],
                ['Name' => 'MpesaReceiptNumber', 'Value' => 'S'.Str::upper(Str::random(9))],
                ['Name' => 'TransactionDate', 'Value' => (int) now('Africa/Nairobi')->format('YmdHis')],
                ['Name' => 'PhoneNumber', 'Value' => (int) $payment->phone],
            ]];
        }

        $this->payments->handleCallback(['Body' => ['stkCallback' => $callback]]);

        return redirect()->route('checkout.show', $payment);
    }
}
