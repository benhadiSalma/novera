# Novera
### Meertalige AI-gestuurde bestelverwerking

Novera is een Laravel-webapplicatie die meertalige tekstberichten
en spraakopnames omzet naar gestructureerde bestellingen.

Het project onderzoekt hoe verschillende AI-agentconfiguraties
de nauwkeurigheid, verwerkingstijd en betrouwbaarheid van
automatische bestelverwerking beïnvloeden.

## Functionaliteiten

- Verwerking van meertalige tekstberichten.
- Transcriptie van audiobestanden.
- Automatische extractie van bestelgegevens.
- Validatie van leveranciers, producten, hoeveelheden en eenheden.
- Detectie van ontbrekende en dubbelzinnige gegevens.
- Menselijke controle en goedkeuring.
- Opslag van gevalideerde bestellingen.
- Historiek van AI-verwerkingen.
- Benchmarkdashboard met vergelijkende statistieken.

## AI-agenten

### Novera Light

Voert één AI-analyse uit, gevolgd door automatische validatie.
Deze agent richt zich voornamelijk op snelheid en efficiëntie.

### Novera Advanced

Voert een initiële analyse en een aanvullende AI-controle uit.
Deze agent richt zich op foutdetectie en correctie.

Beide agenten gebruiken hetzelfde Gemini-model om de
agentconfiguraties zo vergelijkbaar mogelijk te houden.

## Technologieën

| Technologie | Toepassing |
|---|---|
| Laravel 13 | Backend en applicatiestructuur |
| PHP 8.4 | Programmeertaal |
| Blade | Gebruikersinterface |
| CSS | Eigen visueel ontwerp |
| JavaScript | Interactie |
| SQLite | Database |
| Gemini API | AI-extractie en transcriptie |
| PHPUnit | Geautomatiseerde tests |
| FFmpeg | Conversie van audiobestanden |
| Git en GitHub | Versiebeheer |

## Installatie

Clone de repository:

```bash
git clone https://github.com/benhadiSalma/novera.git
cd novera
composer install
npm install
npm run build
```

Maak een lokaal `.env`-bestand aan op basis van `.env.example`.

Voor Windows:

```cmd
if not exist .env copy .env.example .env
php artisan key:generate
if not exist database\database.sqlite type nul > database\database.sqlite
php artisan migrate
```

Voeg een geldige Gemini API-sleutel toe aan het persoonlijke
`.env`-bestand.

API-sleutels mogen nooit in GitHub worden gepubliceerd.

Start de applicatie:

```bash
php artisan serve
```

De applicatie is beschikbaar op:

http://127.0.0.1:8000

## Projectstructuur

- `app/Models` — Databasemodellen.
- `app/Services` — AI-integratie, validatie en verwerking.
- `app/Http/Controllers` — Applicatielogica en HTTP-verzoeken.
- `app/Console/Commands` — Benchmarkcommando.
- `resources/views` — Blade-templates.
- `public/css` — Eigen CSS-stijlen.
- `dataset` — Onderzoeksdataset.
- `schemas` — JSON-schema voor bestelgegevens.
- `tests` — Geautomatiseerde tests.
- `benchmark/results` — Onderzoeksresultaten.
- `docs` — Projectdocumentatie.

## Geautomatiseerde tests

```bash
php artisan test
```

Resultaten van de testuitvoering:

- 21 geslaagde tests.
- 90 assertions.
- Geen gefaalde tests.

De tests controleren onder andere validatie, AI-verwerking,
menselijke goedkeuring, technische fouten en benchmarkberekeningen.

## Benchmark

De geplande evaluatie omvat 30 testgevallen,
2 AI-agenten en 3 herhalingen.

Dit resulteert in 180 geplande uitvoeringen.

```bash
php artisan novera:benchmark --group=text
php artisan novera:benchmark --group=audio
```

Voor audiotests moeten de vereiste audiobestanden aanwezig zijn.

De benchmarkresultaten worden opgeslagen in JSONL-formaat
en weergegeven op het benchmarkdashboard.

## Voorlopige onderzoeksresultaten

De eerste volledige herhaling van de twintig tekstgevallen
leverde de volgende resultaten op:

| Meetcriterium | Light | Advanced |
|---|---:|---:|
| Nauwkeurigheid standaardteksten | 98,48% | 96,97% |
| Nauwkeurigheid meertalige teksten | 95,45% | 95,45% |
| Algemene tekstnauwkeurigheid | 96,97% | 96,21% |
| Mediane verwerkingstijd | 1,41 s | 5,25 s |
| P90-verwerkingstijd | 2,04 s | 68,39 s |
| Correcte beslissingen | 19/20 | 19/20 |
| Geblokkeerde risicobestellingen | 4/4 | 4/4 |

De resultaten zijn voorlopig. De aanvullende herhalingen
en audio-evaluatie zijn nog niet volledig afgerond.

De gemelde manuele verwerkingstijden worden gebruikt als
vergelijkingsbasis. De kwaliteit van de manuele invoer en de duur
van de menselijke AI-nacontrole werden nog niet afzonderlijk
gevalideerd.

## Beperkingen

- Afhankelijkheid van externe AI-diensten.
- API-limieten en wisselende responstijden.
- Beperkte onderzoeksdataset.
- Mogelijke interpretatieverschillen bij meertalige berichten.
- Menselijke controle blijft noodzakelijk bij onzekere gegevens.

## Bronnen en hulpmiddelen

- Laravel: https://laravel.com/docs
- PHP: https://www.php.net/docs.php
- Gemini API: https://ai.google.dev/gemini-api/docs
- SQLite: https://www.sqlite.org/docs.html
- PHPUnit: https://phpunit.de/documentation.html
- FFmpeg: https://ffmpeg.org/documentation.html
- Git: https://git-scm.com/doc
- ChatGPT: ondersteuning bij ontwikkeling, debugging,
  testimplementatie en documentatie.

## Auteur

Salma Benhadi

Graduaat Programmeren

Erasmushogeschool Brussel

Academiejaar 2026–2027