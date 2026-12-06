@extends('layouts.checkout')

@section('title', 'Order')

@section('content')
<form method="POST" action="{{ route('checkout.store') }}" class="grid" id="order-form">
    @csrf

    <section class="card">
        <h2>Morning menu</h2>
        <p class="sub">Order here, pay with M-Pesa, pick up at the counter.</p>

        @foreach ($items as $key => $item)
            @php($qty = (int) old("qty.$key", $loop->first ? 1 : 0))
            <div class="item">
                <div class="item-thumb" style="background: {{ $item['tint'] }}">
                    @include('checkout.partials.food', ['item' => $key])
                </div>
                <div class="item-body">
                    <div class="item-name">{{ $item['name'] }}</div>
                    <div class="item-note">{{ $item['note'] }}</div>
                    <div class="item-price">KSh {{ number_format($item['price']) }}</div>
                </div>
                <div class="stepper" data-price="{{ $item['price'] }}">
                    <button type="button" data-step="-1" aria-label="Remove one {{ $item['name'] }}">−</button>
                    <input type="number" name="qty[{{ $key }}]" value="{{ $qty }}" min="0" max="10" aria-label="{{ $item['name'] }} quantity">
                    <button type="button" data-step="1" aria-label="Add one {{ $item['name'] }}">+</button>
                </div>
            </div>
        @endforeach

        @error('qty') <p class="error">{{ $message }}</p> @enderror
    </section>

    <aside class="card pay">
        <div class="total-row">
            <span>Total</span>
            <strong>KSh <span id="total">0</span></strong>
        </div>

        <label for="phone">M-Pesa phone number</label>
        <input id="phone" name="phone" class="field" type="tel" inputmode="tel" autocomplete="tel"
               placeholder="07XX XXX XXX" value="{{ old('phone') }}" required>
        @error('phone') <p class="error">{{ $message }}</p> @enderror
        <p class="hint">A prompt will pop up on this phone. Enter your M-Pesa PIN there and you're done.</p>

        <button class="btn" type="submit" id="pay-btn">Pay with M-Pesa</button>

        <div class="secure">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            We never see or ask for your PIN
        </div>
    </aside>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('order-form');
    const totalEl = document.getElementById('total');
    const payBtn = document.getElementById('pay-btn');

    const recalc = () => {
        let total = 0;
        form.querySelectorAll('.stepper').forEach(s => {
            const input = s.querySelector('input');
            const qty = Math.max(0, Math.min(10, parseInt(input.value, 10) || 0));
            input.value = qty;
            total += qty * Number(s.dataset.price);
        });
        totalEl.textContent = total.toLocaleString('en-KE');
        payBtn.disabled = total < 1;
        payBtn.textContent = total < 1 ? 'Add an item to pay' : `Pay KSh ${total.toLocaleString('en-KE')} with M-Pesa`;
    };

    form.addEventListener('click', e => {
        const btn = e.target.closest('[data-step]');
        if (!btn) return;
        const input = btn.parentElement.querySelector('input');
        input.value = (parseInt(input.value, 10) || 0) + Number(btn.dataset.step);
        recalc();
    });
    form.addEventListener('input', recalc);
    form.addEventListener('submit', () => {
        payBtn.disabled = true;
        payBtn.textContent = 'Sending request…';
    });

    recalc();
})();
</script>
@endpush
