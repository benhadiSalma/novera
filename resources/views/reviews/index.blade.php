
@extends('layouts.app')

@section('title', 'Menselijke controle')

@section('content')

<section class="page-header">
    <div>
        <h1>Menselijke controle.</h1>
        <p>Controleer onvolledige of dubbelzinnige bestellingen.</p>
    </div>
</section>

@if($submissions->total() > 0)

    <section class="panel review-panel">

        <div>
            <h2 class="section-title">
                {{ $submissions->total() }} in afwachting.
            </h2>

            <p>
                Deze bestellingen worden niet automatisch opgeslagen.
            </p>
        </div>

        <span class="status status-review">
            Actie vereist
        </span>

    </section>

@endif

<section class="panel">

    <div class="section-heading">
        <h2 class="section-title">Te beoordelen.</h2>
    </div>

    @include('partials.submissions-table')

</section>

@endsection
