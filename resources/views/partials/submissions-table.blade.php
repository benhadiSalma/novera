
@php
    $labels = [
        'saved' => 'Opgeslagen',
        'approved' => 'Goedgekeurd',
        'review' => 'In controle',
        'clarify' => 'Verduidelijking nodig',
        'error' => 'Technische fout',
        'rejected' => 'Afgewezen',
        'processing' => 'In verwerking',
    ];
@endphp

<div class="table-wrapper">

    <table>

        <thead>
            <tr>
                <th>Bestelling</th>
                <th>Agent</th>
                <th>Status</th>
                <th>Datum</th>
                <th>Verwerking</th>
                <th></th>
            </tr>
        </thead>

        <tbody>

            @forelse($submissions as $submission)

                <tr>
                    <td>
                        <div class="table-main">
                            {{ data_get($submission->result, 'order.supplier') ?? 'Bestelling #' . $submission->id }}
                        </div>

                        <div class="table-subtitle">
                            {{ \Illuminate\Support\Str::limit($submission->source_text ?? 'Geen bericht', 55) }}
                        </div>
                    </td>

                    <td>
                        {{ ucfirst($submission->agent) }}
                    </td>

                    <td>
                        <span class="status status-{{ $submission->status }}">
                            {{ $labels[$submission->status] ?? $submission->status }}
                        </span>
                    </td>

                    <td>
                        {{ $submission->created_at->format('d/m/Y') }}
                    </td>

                    <td>
                        {{ $submission->processing_time_ms !== null
                            ? number_format($submission->processing_time_ms / 1000, 2, ',', '.') . ' s'
                            : '—' }}
                    </td>

                    <td>
                        <a href="{{ route('submissions.show', $submission) }}"
                           class="table-link">

                            {{ in_array($submission->status, ['review', 'clarify'])
                                ? 'Beoordelen'
                                : 'Details' }} →

                        </a>
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="6" class="empty-state">
                        Geen bestellingen gevonden.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

</div>

@include('partials.pagination', ['paginator' => $submissions])
