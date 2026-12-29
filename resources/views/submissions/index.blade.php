
@extends('layouts.app')

@section('title', 'Historiek')

@section('content')

<section class="page-header">
    <div>
        <h1>Historiek.</h1>
        <p>Alle ontvangen berichten en AI-verwerkingen.</p>
    </div>

    <a href="{{ route('submissions.create') }}"
       class="btn btn-primary">
        + Nieuwe bestelling
    </a>
</section>

<section class="panel">

    <div class="section-heading">
        <h2 class="section-title">Verwerkingen.</h2>

        <span class="record-count">
            {{ $submissions->total() }} resultaten
        </span>
    </div>

    @include('partials.submissions-table')

</section>

@endsection
