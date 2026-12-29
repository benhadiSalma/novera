
@extends('layouts.app')

@section('title', 'Bestellingen')

@section('content')

<section class="page-header">
    <div>
        <h1>Bestellingen.</h1>
        <p>Alle gevalideerde en opgeslagen bestellingen.</p>
    </div>

    <a href="{{ route('submissions.create') }}"
       class="btn btn-primary">
        + Nieuwe bestelling
    </a>
</section>

<section class="panel">

    <div class="section-heading">
        <h2 class="section-title">Orderregister.</h2>

        <span class="record-count">
            {{ $orders->total() }} bestellingen
        </span>
    </div>

    <div class="table-wrapper">

        <table>

            <thead>
                <tr>
                    <th>Order</th>
                    <th>Leverancier</th>
                    <th>Leverdatum</th>
                    <th>Producten</th>
                    <th>Opmerkingen</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                @forelse($orders as $order)

                    <tr>
                        <td>#{{ $order->id }}</td>

                        <td class="table-main">
                            {{ $order->supplier }}
                        </td>

                        <td>
                            {{ $order->delivery_date->format('d/m/Y') }}
                        </td>

                        <td>
                            <div class="product-list">

                                @foreach($order->items as $item)

                                    <span class="product-tag">
                                        {{ $item->product }}
                                        ·
                                        {{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}
                                        {{ $item->unit }}
                                    </span>

                                @endforeach

                            </div>
                        </td>

                        <td>
                            {{ $order->notes ?? '—' }}
                        </td>

                        <td>
                            <span class="status status-saved">
                                Opgeslagen
                            </span>
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="empty-state">
                            Er zijn nog geen bestellingen opgeslagen.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @include('partials.pagination', ['paginator' => $orders])

</section>

@endsection
