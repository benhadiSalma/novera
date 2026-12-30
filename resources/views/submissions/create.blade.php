@extends('layouts.app')

@section('title', 'Nieuwe bestelling')

@section('content')

    <section class="page-header">
        <div>
            <h1>Nieuwe bestelling.</h1>
            <p>Verwerk een meertalige tekst of spraakopname.</p>
        </div>
    </section>

    <form action="{{ route('submissions.store') }}" method="POST" enctype="multipart/form-data" id="order-form">

        @csrf

        <section class="panel">

            <h2 class="section-title">Kies uw AI-agent.</h2>

            <div class="agent-grid">

                <label class="agent-card">
                    <input type="radio" name="agent" value="light" @checked(old('agent', 'light') === 'light')>

                    <div>
                        <h3>Novera Light</h3>
                        <p>Snelle extractie en automatische validatie.</p>
                        <span class="agent-tag">1 AI-analyse</span>
                    </div>
                </label>

                <label class="agent-card">
                    <input type="radio" name="agent" value="advanced" @checked(old('agent') === 'advanced')>

                    <div>
                        <h3>Novera Advanced</h3>
                        <p>Extra controle, foutdetectie en correctie.</p>
                        <span class="agent-tag">2 AI-analyses</span>
                    </div>
                </label>

            </div>

        </section>

        <section class="panel">

            <div class="section-heading">
                <h2 class="section-title">Bestelling invoeren.</h2>
            </div>

            <div class="source-tabs">
                <button type="button" class="source-tab active" data-source="text" aria-pressed="true">
                    Tekstbericht
                </button>

                <button type="button" class="source-tab" data-source="audio" aria-pressed="false">
                    Spraakopname
                </button>
            </div>

            <div id="text-section" class="form-group">
                <label for="message">Bericht</label>

                <textarea name="message" id="message"
                    placeholder="Bijvoorbeeld: Bonjour, chez Atlas Food, 5 kg de tomates pour demain..." rows="7"
                    maxlength="10000">{{ old('message') }}</textarea>

                <span class="field-help">
                    Nederlands, Frans, Engels, Darija, Spaans en Roemeens.
                </span>
            </div>

            <div id="audio-section" class="form-group" hidden>

                <input type="file" id="audio" name="audio" accept=".wav" hidden disabled>

                <div class="microphone-zone">

                    <h3>Spreek uw bestelling in.</h3>

                    <p>
                        Spreek in uw eigen taal of combineer meerdere talen.
                        <span class="field-help">
                            Nederlands, Frans, Engels, Darija, Spaans en Roemeens.
                        </span>
                    </p>

                    <div class="microphone-controls">

                        <button type="button" id="record-start" class="btn btn-primary">
                            Opname starten
                        </button>

                        <button type="button" id="record-stop" class="btn btn-secondary" disabled>
                            Opname stoppen
                        </button>

                        <button type="button" id="record-clear" class="btn btn-secondary" disabled>
                            Verwijderen
                        </button>

                    </div>

                    <p id="record-status" aria-live="polite">
                        Maximaal 15 seconden per opname.
                    </p>

                    <audio id="record-preview" controls hidden></audio>

                </div>
            </div>

            </div>

            <div class="form-actions">
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                    Annuleren
                </a>

                <button type="submit" id="submit-button" class="btn btn-primary">
                    Bestelling verwerken →
                </button>
            </div>

            <div id="loading-message" class="loading-message" hidden>
                <span class="spinner"></span>
                Novera analyseert uw bestelling. Dit kan even duren.
            </div>

        </section>

    </form>

@endsection

@push('scripts')
    <script>
        const tabs = document.querySelectorAll('.source-tab');
        const textSection = document.getElementById('text-section');
        const audioSection = document.getElementById('audio-section');
        const message = document.getElementById('message');
        const audio = document.getElementById('audio');

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {

                const isText = tab.dataset.source === 'text';

                tabs.forEach(item => {
                    item.classList.toggle('active', item === tab);
                    item.setAttribute('aria-pressed', item === tab);
                });

                textSection.hidden = !isText;
                audioSection.hidden = isText;

                message.disabled = !isText;
                message.required = isText;

                audio.disabled = isText;
                audio.required = !isText;
            });
        });

        message.required = true;

        document.getElementById('order-form')
            .addEventListener('submit', () => {
                const button = document.getElementById('submit-button');

                button.disabled = true;
                button.textContent = 'Verwerking bezig...';

                document.getElementById('loading-message').hidden = false;
            });
    </script>
    <script src="{{ asset('js/novera-recorder.js') }}" defer></script>
@endpush