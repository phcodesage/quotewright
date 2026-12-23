@php
    $money = fn (int $cents) => '$'.number_format($cents / 100, 2);
    $status = $quote->displayStatus();
    $open = $status === 'sent';
@endphp
<!DOCTYPE html>
<html lang="en-AU">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <title>Quote {{ $quote->number }} from {{ $quote->business->name }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/customer-quote.js'])
</head>
<body class="customer">
<main class="customer-page">
    <p class="customer-hello">
        @if ($open)
            Hi {{ $quote->customer->name }}, here's your quote. It's good until {{ $quote->valid_until->format('j F Y') }}.
        @elseif ($status === 'accepted')
            Thanks, {{ $quote->decided_by }}. You accepted this quote on {{ $quote->decided_at->setTimezone($quote->business->timezone)->format('j F Y') }}. {{ $quote->business->name }} will be in touch with a day.
        @elseif ($status === 'declined')
            {{ $quote->decided_by }} turned this quote down on {{ $quote->decided_at->setTimezone($quote->business->timezone)->format('j F Y') }}.
        @else
            This quote ran out on {{ $quote->valid_until->format('j F Y') }}. Call {{ $quote->business->name }} for a new one.
        @endif
    </p>
    @if (session('message'))
        <p class="notice" role="status">{{ session('message') }}</p>
    @endif

    <form id="answer" method="post" action="{{ route('customer-quote', $quote->public_token) }}" data-gst="{{ $quote->business->gst_basis_points }}">
        @csrf
        <article class="docket copy-{{ $status }}">
            <header>
                <div>
                    <p class="docket-from">{{ $quote->business->name }}, <span>{{ $quote->business->phone }}</span></p>
                    <h1>{{ $quote->title }}</h1>
                </div>
                <span class="stamp"><span class="sr">Quote </span>{{ $quote->number }}</span>
            </header>
            <table class="lines">
                <thead><tr><th>Work</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Amount</th></tr></thead>
                <tbody>
                @foreach ($quote->lines as $line)
                    <tr data-line data-quantity="{{ $line->quantity_hundredths }}" data-price="{{ $line->unit_price_cents }}" data-selected="{{ (int) $line->is_selected }}" @class(['is-off' => ! $line->is_selected])>
                        <td>
                            @if ($line->is_optional && $open)
                                <label class="tick"><input type="checkbox" name="extras[]" value="{{ $line->id }}" @checked(in_array($line->id, old('extras', [])))> Add {{ $line->description }}</label>
                            @else
                                {{ $line->description }}
                                @if ($line->is_optional)<span class="tag">{{ $line->is_selected ? 'Extra, added' : 'Extra, not added' }}</span>@endif
                            @endif
                        </td>
                        <td class="num">{{ $line->quantity_hundredths / 100 }} {{ $line->unit }}</td>
                        <td class="num">{{ $money($line->unit_price_cents) }}</td>
                        <td class="num">{{ $money($line->totalCents()) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                    <tr><th colspan="3">Subtotal</th><td class="num" id="subtotal">{{ $money($quote->subtotal_cents) }}</td></tr>
                    <tr><th colspan="3">GST</th><td class="num" id="gst">{{ $money($quote->gst_cents) }}</td></tr>
                    <tr class="total"><th colspan="3">Total</th><td class="num" id="total">{{ $money($quote->total_cents) }}</td></tr>
                </tfoot>
            </table>
            @if ($quote->notes)<p class="docket-notes">{{ $quote->notes }}</p>@endif
        </article>

        @if ($open)
            <div class="answer">
                <label @class(['field', 'has-error' => $errors->has('name')])>
                    <span class="field-label">Your name</span>
                    <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <div class="actions">
                    <button class="btn primary big" name="answer" value="accept">Accept, <span id="accept-total">{{ $money($quote->total_cents) }}</span></button>
                    <button class="btn" name="answer" value="decline">No thanks</button>
                </div>
            </div>
        @endif
    </form>
    <p class="fine">This is a demo. The business, the customer and the prices are made up.</p>
</main>
@include('parts.built-with')
</body>
</html>
