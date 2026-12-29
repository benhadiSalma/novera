
@extends('layouts.app')

@section('title', 'Bestelling details')

@section('content')

@php
    $result = $submission->result ?? [];
    $extracted = $result['order'] ?? [];

    $labels = [
        'saved' => 'Opgeslagen',
        'approved' => 'Goedgekeurd',
        'review' => 'In controle',
        'clarify' => 'Verduidelijking nodig',
        'error' => 'Technische fout',
        'rejected' => 'Afgewezen',
        'processing' => 'In verwerking',
    ];

    $needsReview = in_array($submission->status, ['review', 'clarify']);

    $units = [
        'kg', 'g', 'l', 'ml',
        'piece', 'box', 'bottle', 'bag'
    ];

    $editItems = old('items', $extracted['items'] ?? []);

    if (empty($editItems)) {
        $editItems = [
            ['product' => '', 'quantity' => '', 'unit' => '']
        ];
    }
@endphp

<section class="page-header">

    <div>
        <h1>Bestelling #{{ $submission->id }}.</h1>

        <p>
            Novera {{ ucfirst($submission->agent) }}
            · {{ $submission->created_at->format('d/m/Y H:i') }}
        </p>
    </div>

    <span class="status status-{{ $submission->status }}">
        {{ $labels[$submission->status] ?? $submission->status }}
    </span>

</section>

<div class="details-grid">

    <section class="panel">
        <h2 class="section-title">Origineel bericht.</h2>

        <div class="message-box">
            {{ $submission->source_text ?? 'Geen transcriptie beschikbaar.' }}
        </div>
    </section>

    <section class="panel">
        <h2 class="section-title">Verwerking.</h2>

        <dl class="detail-list">

            <dt>Agent</dt>
            <dd>{{ ucfirst($submission->agent) }}</dd>

            <dt>Invoertype</dt>
            <dd>{{ $submission->source_type === 'audio' ? 'Audio' : 'Tekst' }}</dd>

            <dt>Totale verwerkingstijd</dt>
            <dd>
                {{ $submission->processing_time_ms !== null
                    ? number_format($submission->processing_time_ms / 1000, 2, ',', '.') . ' s'
                    : '—' }}
            </dd>

            @if(isset($result['transcription_time_ms']))
                <dt>Transcriptietijd</dt>
                <dd>
                    {{ number_format($result['transcription_time_ms'] / 1000, 2, ',', '.') }} s
                </dd>
            @endif

        </dl>

    </section>

</div>

@if($submission->status === 'error')

    <section class="panel">
        <h2 class="section-title">Verwerkingsfout.</h2>
        <div class="alert alert-error">
            {{ $submission->error_message }}
        </div>

        <a href="{{ route('submissions.create') }}" class="btn btn-primary">
            Opnieuw proberen
        </a>
    </section>

@endif

@if(!empty($extracted))

    <section class="panel">

        <div class="section-heading">
            <h2 class="section-title">AI-extractie.</h2>
        </div>

        <dl class="detail-list">
            <dt>Leverancier</dt>
            <dd>{{ $extracted['supplier'] ?? 'Onbekend' }}</dd>

            <dt>Leverdatum</dt>
            <dd>{{ $extracted['delivery_date'] ?? 'Onbekend' }}</dd>

            <dt>Opmerkingen</dt>
            <dd>{{ $extracted['notes'] ?? 'Geen' }}</dd>
        </dl>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Hoeveelheid</th>
                        <th>Eenheid</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($extracted['items'] ?? [] as $item)
                        <tr>
                            <td>{{ $item['product'] ?? 'Onbekend' }}</td>
                            <td>{{ $item['quantity'] ?? 'Onbekend' }}</td>
                            <td>{{ $item['unit'] ?? 'Onbekend' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        </div>

        @if(!empty($result['risk_reason']))

            <div class="risk-box">
                <strong>Reden voor controle</strong>
                <p>{{ $result['risk_reason'] }}</p>
            </div>

        @endif

    </section>

@endif

@if($needsReview)

    <section class="panel">

        <h2 class="section-title">Menselijke controle.</h2>

        <div class="risk-box">
            Controleer het oorspronkelijke bericht.
            Bevestig ontbrekende of onduidelijke gegevens voordat
            u de bestelling goedkeurt.
        </div>

        <form action="{{ route('submissions.approve', $submission) }}"
              method="POST">

            @csrf

            <div class="form-grid">

                <div class="form-group">
                    <label for="supplier">Leverancier</label>
                    <input id="supplier" name="supplier" required
                           value="{{ old('supplier', $extracted['supplier'] ?? '') }}">
                </div>

                <div class="form-group">
                    <label for="delivery_date">Leverdatum</label>
                    <input type="date" id="delivery_date"
                           name="delivery_date" required
                           value="{{ old('delivery_date', $extracted['delivery_date'] ?? '') }}">
                </div>

            </div>

            <div class="form-group">
                <label for="notes">Opmerkingen</label>
                <input id="notes" name="notes"
                       value="{{ old('notes', $extracted['notes'] ?? '') }}">
            </div>

            <div class="section-heading">
                <h2 class="section-title">Producten.</h2>

                <button type="button" id="add-item" class="btn btn-secondary">
                    + Product
                </button>
            </div>

            <div id="item-list">

                @foreach(array_values($editItems) as $index => $item)

                    <div class="item-row">

                        <input name="items[{{ $index }}][product]"
                               aria-label="Product"
                               placeholder="Product" required
                               value="{{ $item['product'] ?? '' }}">

                        <input type="number" step="0.001" min="0.001"
                               name="items[{{ $index }}][quantity]"
                               aria-label="Hoeveelheid" placeholder="Hoeveelheid"
                               value="{{ $item['quantity'] ?? '' }}" required>

                        <select name="items[{{ $index }}][unit]"
                                aria-label="Eenheid" required>

                            <option value="">Eenheid</option>

                            @foreach($units as $unit)
                                <option value="{{ $unit }}"
                                    @selected(($item['unit'] ?? '') === $unit)>
                                    {{ $unit }}
                                </option>
                            @endforeach

                        </select>

                        <button type="button" class="remove-item">
                            ×
                        </button>

                    </div>

                @endforeach

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Bestelling goedkeuren
                </button>
            </div>

        </form>

        <form action="{{ route('submissions.reject', $submission) }}"
              method="POST"
              onsubmit="return confirm('Wilt u deze bestelling afwijzen?')">

            @csrf

            <button type="submit" class="btn btn-danger">
                Bestelling afwijzen
            </button>

        </form>

    </section>

@endif

@if($submission->order)

    <section class="panel">

        <h2 class="section-title">Opgeslagen bestelling.</h2>

        <p>
            {{ $submission->order->supplier }}
            · {{ $submission->order->delivery_date->format('d/m/Y') }}
        </p>

        @if($submission->order->notes)
            <p>{{ $submission->order->notes }}</p>
        @endif

        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Hoeveelheid</th>
                    <th>Eenheid</th>
                </tr>
            </thead>
            <tbody>
                @foreach($submission->order->items as $item)
                    <tr>
                        <td>{{ $item->product }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $item->unit }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    </section>

@endif

<a href="{{ route('dashboard') }}" class="btn btn-secondary">
    ← Terug naar overzicht
</a>

@endsection

@if($needsReview)
@push('scripts')
<script>
    let nextIndex = {{ count($editItems) }};

    const list = document.getElementById('item-list');

    document.getElementById('add-item')
        .addEventListener('click', () => {

            const row = document.createElement('div');
            row.className = 'item-row';

            row.innerHTML = `
                <input name="items[${nextIndex}][product]"
                       aria-label="Product"
                       placeholder="Product" required>

                <input type="number" step="0.001" min="0.001"
                       name="items[${nextIndex}][quantity]"
                       aria-label="Hoeveelheid"
                       placeholder="Hoeveelheid" required>

                <select name="items[${nextIndex}][unit]"
                        aria-label="Eenheid" required>
                    <option value="">Eenheid</option>
                    @foreach($units as $unit)
                        <option value="{{ $unit }}">{{ $unit }}</option>
                    @endforeach
                </select>

                <button type="button" class="remove-item">×</button>
            `;

            list.appendChild(row);
            nextIndex++;
        });

    list.addEventListener('click', event => {
        if (event.target.classList.contains('remove-item')) {
            if (list.querySelectorAll('.item-row').length > 1) {
                event.target.closest('.item-row').remove();
            }
        }
    });
</script>
@endpush
@endif
