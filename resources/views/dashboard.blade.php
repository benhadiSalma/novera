
@extends('layouts.app')

@section('title', 'Overzicht')

@section('content')

    <section class="page-header">
        <div>
            <h1>Overview.</h1>
            <p>Uw bestellingen en AI-verwerkingen op één plek.</p>
        </div>

        <a href="{{ route('submissions.create') }}" class="btn btn-primary">
            + Nieuwe bestelling
        </a>
    </section>

    <section class="stats-grid">

        <article class="stat-card">
            <div class="stat-label">Bestellingen</div>
            <div class="stat-value">{{ $totalOrders }}</div>
            <div class="stat-description">Opgeslagen in de database</div>
        </article>

        <article class="stat-card">
            <div class="stat-label">AI-verwerkingen</div>
            <div class="stat-value">{{ $totalSubmissions }}</div>
            <div class="stat-description">Totaal ontvangen aanvragen</div>
        </article>

        <article class="stat-card">
            <div class="stat-label">In controle</div>
            <div class="stat-value">{{ $pendingReviews }}</div>
            <div class="stat-description">Menselijke actie vereist</div>
        </article>

        <article class="stat-card">
            <div class="stat-label">Gemiddelde verwerking</div>

            <div class="stat-value">
                {{ $averageTime !== null
                    ? number_format($averageTime / 1000, 2, ',', '.') . ' s'
                    : '—' }}
            </div>

            <div class="stat-description">Voltooide AI-verwerkingen</div>
        </article>

    </section>

    @if($pendingReviews > 0)

        <section class="panel review-panel">
            <div>
                <h2 class="section-title">Menselijke controle.</h2>

                <p>
                    {{ $pendingReviews }} bestelling(en) wachten
                    op verduidelijking of goedkeuring.
                </p>
            </div>

            <a href="{{ route('reviews.index') }}" class="btn btn-primary">
                Bestellingen beoordelen
            </a>
        </section>

    @endif

    <section class="panel">

        <div class="section-heading">
            <h2 class="section-title">Recente activiteit.</h2>

            <a href="{{ route('submissions.index') }}" class="table-link">
                Bekijk historiek
            </a>
        </div>

        @php
            $statusLabels = [
                'saved' => 'Opgeslagen',
                'approved' => 'Goedgekeurd',
                'clarify' => 'Verduidelijking',
                'review' => 'In controle',
                'error' => 'Technische fout',
                'rejected' => 'Afgewezen',
                'processing' => 'In verwerking',
            ];
        @endphp

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Leverancier</th>
                        <th>Agent</th>
                        <th>Status</th>
                        <th>Verwerkingstijd</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($recentSubmissions as $submission)

                        <tr>
                            <td>
                                {{ data_get($submission->result, 'order.supplier') ?? '—' }}
                            </td>

                            <td>
                                {{ ucfirst($submission->agent) }}
                            </td>

                            <td>
                                <span class="status status-{{ $submission->status }}">
                                    {{ $statusLabels[$submission->status] ?? $submission->status }}
                                </span>
                            </td>

                            <td>
                                {{ $submission->processing_time_ms !== null
                                    ? number_format($submission->processing_time_ms / 1000, 2, ',', '.') . ' s'
                                    : '—' }}
                            </td>

                            <td>
                                <a class="table-link"
                                   href="{{ route('submissions.show', $submission) }}">
                                    Details →
                                </a>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="empty-state">
                                Er zijn nog geen bestellingen verwerkt.
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>

        </div>

    </section>

@endsection
