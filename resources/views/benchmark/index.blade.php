@extends('layouts.app')

@section('title', 'Benchmark')

@section('content')

@inject('humanComparisonService', 'App\Services\HumanComparisonService')
    @php

    $comparison = $humanComparisonService->summary();
    
        $groups = [
            'text' => ['Alle tekstberichten', 20, null],
            'standard' => ['Standaard tekstberichten', 10, 95],
            'mixed' => ['Meertalige tekstberichten', 10, 85],
            'audio' => ['Spraakopnames', 9, null],
        ];
        $eligibleTests = 29 * 2 * 3;

        $progress = round(
            $benchmark['total'] / $eligibleTests * 100,
            1
        );

        $format = fn($value, $suffix = '') => $value === null
            ? '—'
            : number_format($value, 2, ',', '.') . $suffix;
    @endphp

    <section class="page-header">
        <div>
            <h1>Benchmark.</h1>
            <p>Vergelijk de nauwkeurigheid en prestaties van beide AI-agenten.</p>
        </div>

        <a href="{{ route('benchmark') }}" class="btn btn-secondary">
            Vernieuwen
        </a>
    </section>

    <section class="benchmark-summary">

        <article class="panel benchmark-stat">
            <span>Uitgevoerde tests</span>
            <strong>{{ $benchmark['total'] }} / {{ $eligibleTests }}</strong>
        </article>

        <article class="panel benchmark-stat">
            <span>Voltooide tests</span>
            <strong>{{ $benchmark['completed'] }}</strong>
        </article>

        <article class="panel benchmark-stat">
            <span>Technische fouten</span>
            <strong>{{ $benchmark['errors'] }}</strong>
        </article>

        <article class="panel benchmark-stat">
            <span>Voortgang</span>
            <strong>{{ $progress }}%</strong>
        </article>

    </section>

    <section class="panel">

        <div class="section-heading">
            <h2 class="section-title">Onderzoeksvoortgang.</h2>

            <span class="benchmark-label">
                {{ $benchmark['completed'] < $eligibleTests
        ? 'Voorlopige resultaten'
        : 'Alle tests voltooid' }}
            </span>
        </div>

        <div class="benchmark-track">
            <div class="benchmark-fill" style="width: {{ min(100, $progress) }}%">
            </div>
        </div>

        <p class="benchmark-muted">
            Het oorspronkelijke onderzoeksplan omvatte 30 testcases
            en 180 uitvoeringen. Testcase C24 werd uitgesloten wegens
            een ontbrekende audio-opname. Hierdoor blijven 29 testcases
            en 174 geplande uitvoeringen over.
        </p>

        <p class="benchmark-muted">
            De onderstaande resultaten zijn gebaseerd op de succesvol
            voltooide uitvoeringen van de eerste testherhaling.
            Bij spraakopnames is de transcriptietijd inbegrepen.
            Technische fouten en API-limieten worden afzonderlijk
            geregistreerd.
        </p>

    </section>

    @foreach ($groups as $key => $group)

        @php
            $data = $benchmark['groups'][$key];
            $light = $data['light'];
            $advanced = $data['advanced'];
        @endphp

        <section class="panel benchmark-group">

            <div class="section-heading">
                <h2 class="section-title">{{ $group[0] }}.</h2>

                @if ($group[2] !== null)
                    <span class="benchmark-label">
                        Doelstelling: {{ $group[2] }}%
                    </span>
                @endif
            </div>

            <div class="benchmark-agent-grid">

                @foreach (['light', 'advanced'] as $agent)

                    @php
                        $stats = $data[$agent];
                    @endphp

                    <article class="benchmark-agent">

                        <div class="benchmark-agent-header">
                            <h3>Novera {{ ucfirst($agent) }}</h3>

                            <span class="benchmark-muted">
                                {{ $stats['count'] }}/{{ $group[1] }} tests
                            </span>
                        </div>

                        <span class="benchmark-muted">
                            Nauwkeurigheid
                        </span>

                        <div class="benchmark-percentage">
                            {{ $format($stats['accuracy'], '%') }}
                        </div>

                        <div class="benchmark-track">
                            <div class="benchmark-fill {{ $agent }}" style="width: {{ $stats['accuracy'] ?? 0 }}%">
                            </div>
                        </div>

                        <p class="benchmark-muted">
                            {{ $stats['correct_fields'] }}
                            van {{ $stats['total_fields'] }}
                            velden correct
                        </p>

                    </article>

                @endforeach

            </div>

            <div class="benchmark-table-wrapper">

                <table class="benchmark-table">

                    <thead>
                        <tr>
                            <th>Meetcriterium</th>
                            <th>Light</th>
                            <th>Advanced</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td>Mediane verwerkingstijd</td>
                            <td>{{ $format($light['median'], ' s') }}</td>
                            <td>{{ $format($advanced['median'], ' s') }}</td>
                        </tr>

                        <tr>
                            <td>P90-verwerkingstijd</td>
                            <td>{{ $format($light['p90'], ' s') }}</td>
                            <td>{{ $format($advanced['p90'], ' s') }}</td>
                        </tr>

                        <tr>
                            <td>Correcte beslissingen</td>
                            <td>
                                {{ $light['correct_decisions'] }}/{{ $light['count'] }}
                            </td>
                            <td>
                                {{ $advanced['correct_decisions'] }}/{{ $advanced['count'] }}
                            </td>
                        </tr>

                        <tr>
                            <td>Geblokkeerde risicobestellingen</td>
                            <td>
                                {{ $light['blocked_risks'] }}/{{ $light['risk_cases'] }}
                            </td>
                            <td>
                                {{ $advanced['blocked_risks'] }}/{{ $advanced['risk_cases'] }}
                            </td>
                        </tr>

                        <tr>
                            <td>Onnodige controles</td>
                            <td>{{ $light['unnecessary_reviews'] }}</td>
                            <td>{{ $advanced['unnecessary_reviews'] }}</td>
                        </tr>
                    </tbody>

                </table>

            </div>

        </section>

    @endforeach

    <section class="panel benchmark-group">

    <div class="section-heading">
        <h2 class="section-title">Mens versus AI.</h2>

        <span class="benchmark-label">
            Doelstelling: 30% tijdswinst
        </span>
    </div>

    <p class="benchmark-muted">
        Vergelijking op basis van {{ $comparison['count'] }}
        gemeenschappelijke testcases, inclusief gemeten
        menselijke controle van gesignaleerde bestellingen.
    </p>

    @if ($comparison['count'] > 0)

        <div class="benchmark-agent-grid">

            @foreach (['light', 'advanced'] as $agent)

                <article class="benchmark-agent">

                    <h3>Novera {{ ucfirst($agent) }}</h3>

                    <span class="benchmark-muted">
                        Tijdswinst
                    </span>

                    <div class="benchmark-percentage">
                        {{ $format(
                            $comparison[$agent]['time_saved_percent'],
                            '%'
                        ) }}
                    </div>

                    <div class="benchmark-track">
                        <div class="benchmark-fill {{ $agent }}"
                             style="width: {{ max(0, min(100, $comparison[$agent]['time_saved_percent'])) }}%">
                        </div>
                    </div>

                    <p class="benchmark-muted">
                        {{ $comparison[$agent]['time_saved_percent'] >= 30
                            ? 'Doelstelling behaald'
                            : 'Doelstelling niet behaald' }}
                    </p>

                </article>

            @endforeach

        </div>

        <div class="benchmark-table-wrapper">

            <table class="benchmark-table">

                <thead>
                    <tr>
                        <th>Meetcriterium</th>
                        <th>Manueel</th>
                        <th>Light</th>
                        <th>Advanced</th>
                    </tr>
                </thead>

                <tbody>

                    <tr>
                        <td>Verwerkingstijd</td>
                        <td>{{ $format($comparison['manual_seconds'], ' s') }}</td>
                        <td>{{ $format($comparison['light']['ai_seconds'], ' s') }}</td>
                        <td>{{ $format($comparison['advanced']['ai_seconds'], ' s') }}</td>
                    </tr>

                    <tr>
                        <td>Menselijke controle</td>
                        <td>—</td>
                        <td>{{ $format($comparison['light']['review_seconds'], ' s') }}</td>
                        <td>{{ $format($comparison['advanced']['review_seconds'], ' s') }}</td>
                    </tr>

                    <tr>
                        <td><strong>Totale tijd</strong></td>
                        <td>{{ $format($comparison['manual_seconds'], ' s') }}</td>
                        <td>{{ $format($comparison['light']['total_seconds'], ' s') }}</td>
                        <td>{{ $format($comparison['advanced']['total_seconds'], ' s') }}</td>
                    </tr>

                    <tr>
                        <td>Tijdswinst</td>
                        <td>—</td>
                        <td>{{ $format($comparison['light']['time_saved_percent'], '%') }}</td>
                        <td>{{ $format($comparison['advanced']['time_saved_percent'], '%') }}</td>
                    </tr>

                </tbody>

            </table>

        </div>

        <p class="benchmark-muted">
            De resultaten zijn gebaseerd op een simulatie met
            één tester. Wachttijden voor leveranciers en controle
            van automatisch opgeslagen bestellingen zijn niet
            inbegrepen.
        </p>

    @else

        <p class="benchmark-muted">
            Nog onvoldoende vergelijkbare onderzoeksgegevens.
        </p>

    @endif

</section>

@endsection