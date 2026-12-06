@extends('layouts.checkout')

@php
    use App\Enums\PaymentStatus;
    $masked = substr($payment->phone, 0, 4).'****'.substr($payment->phone, -4);
    $amount = 'KSh '.number_format($payment->amount);
@endphp

@section('title', match ($payment->status) {
    PaymentStatus::Pending => 'Waiting for payment',
    PaymentStatus::Succeeded => 'Payment received',
    default => 'Payment not completed',
})

@section('content')
<div class="grid">
    <section class="card status" aria-live="polite">
        @switch($payment->status)
            @case(PaymentStatus::Pending)
                <div class="phone-wait" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/></svg>
                </div>
                <h1>Check your phone</h1>
                <p>We sent a request for <strong>{{ $amount }}</strong> to <strong>{{ $masked }}</strong>. Enter your M-Pesa PIN to pay.</p>

                @if (session('notice'))
                    <div class="notice">{{ session('notice') }}</div>
                @endif

                <div class="actions" id="late-actions" hidden>
                    <form method="POST" action="{{ route('checkout.refresh', $payment) }}">
                        @csrf
                        <button class="btn btn-ghost" type="submit">I've paid, check again</button>
                    </form>
                    <a class="btn btn-ghost" href="{{ route('checkout.index') }}">Didn't get a prompt? Start over</a>
                </div>
                @break

            @case(PaymentStatus::Succeeded)
                <div class="icon icon-ok" aria-hidden="true">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                </div>
                <h1>Payment received</h1>
                <p>Asante! Show this screen at the counter to collect your order.</p>

                <dl class="receipt">
                    <div><dt>M-Pesa receipt</dt><dd class="mono">{{ $payment->mpesa_receipt_number ?? 'Pending' }}</dd></div>
                    <div><dt>Amount</dt><dd>{{ $amount }}</dd></div>
                    <div><dt>Paid from</dt><dd>{{ $masked }}</dd></div>
                    <div><dt>Order</dt><dd class="mono">{{ $payment->account_reference }}</dd></div>
                    <div><dt>Time</dt><dd>{{ $payment->paid_at?->timezone('Africa/Nairobi')->format('j M Y, H:i') }}</dd></div>
                </dl>

                <div class="actions">
                    <a class="btn" href="{{ route('checkout.index') }}">Place another order</a>
                </div>
                @break

            @default
                <div class="icon icon-bad" aria-hidden="true">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M7 7l10 10M17 7L7 17"/></svg>
                </div>
                <h1>{{ $payment->status === PaymentStatus::Cancelled ? 'Payment cancelled' : 'Payment didn\'t go through' }}</h1>
                <p>{{ $payment->result_desc ?: 'No money was taken from your account.' }}</p>

                <div class="actions">
                    <a class="btn" href="{{ route('checkout.index') }}">Try again</a>
                </div>
        @endswitch
    </section>

    <aside>
        <div class="card">
            <h2>Order {{ $payment->account_reference }}</h2>
            <p class="sub">Pick up at the counter</p>
            <ul class="lines">
                @foreach ($lines as $line)
                    <li><span>{{ $line['qty'] }} × {{ $line['name'] }}</span><span>KSh {{ number_format($line['subtotal']) }}</span></li>
                @endforeach
                <li class="sum"><span>Total</span><span>{{ $amount }}</span></li>
            </ul>
        </div>

        @if ($simulate && $payment->status === PaymentStatus::Pending)
            <div class="demo">
                <strong>Demo controls</strong>
                <p>No real prompt is sent in demo mode. Respond as the customer would:</p>
                <div class="row">
                    @foreach (['paid' => 'Enter PIN & pay', 'cancelled' => 'Cancel prompt', 'insufficient' => 'Not enough funds'] as $outcome => $label)
                        <form method="POST" action="{{ route('checkout.simulate', $payment) }}">
                            @csrf
                            <input type="hidden" name="outcome" value="{{ $outcome }}">
                            <button type="submit">{{ $label }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
    </aside>
</div>
@endsection

@if ($payment->status === PaymentStatus::Pending)
    @push('scripts')
    <script>
    (() => {
        const url = @json(route('checkout.status', $payment));
        const started = Date.now();

        // Offer manual options if the callback is slow.
        setTimeout(() => document.getElementById('late-actions').hidden = false, 45000);

        const poll = async () => {
            if (Date.now() - started > 180000) return; // give up after 3 minutes
            try {
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (res.ok && (await res.json()).status !== 'pending') {
                    return location.reload();
                }
            } catch (_) { /* network blip; try again */ }
            setTimeout(poll, 2500);
        };
        setTimeout(poll, 2500);
    })();
    </script>
    @endpush
@endif
