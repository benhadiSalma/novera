# Novera

Meertalige leveranciersbestellingen verwerken met AI.

**Student:** Salma Benhadi  
**Opleiding:** Graduaat Programmeren  
**Onderwijsinstelling:** Erasmushogeschool Brussel  
**Academiejaar:** 2026–2027  
**Projecttype:** Hybride onderzoek

## Onderzoeksvraag

In welke mate kan een multimodale AI-agent meertalige
leveranciersbestellingen (tekst en spraak) betrouwbaar
omzetten naar gestructureerde databasegegevens, en hoe
verschillen een lichte configuratie en een configuratie
met uitgebreide validatie in nauwkeurigheid,
verwerkingstijd en tijdswinst?

## Over het project

Novera is een Laravel-webapplicatie die ongestructureerde
leveranciersbestellingen omzet naar gestructureerde gegevens.

De toepassing ondersteunt:

- Meertalige tekstberichten.
- Spraakopnames via de microfoon.
- Automatische transcriptie.
- Extractie van leveranciers, leverdatums en producten.
- Validatie van bestelgegevens.
- Detectie van ontbrekende en dubbelzinnige informatie.
- Menselijke goedkeuring of afwijzing.
- Opslag van bestellingen in een SQLite-database.
- Historiek en onderzoeksdashboard.
- Vergelijking tussen beide AI-agenten en manuele verwerking.

Alle onderzoeksbestellingen zijn fictief.

## AI-agenten

### Novera Light

Voert één AI-analyse uit, gevolgd door
deterministische validatie van de bestelgegevens.

### Novera Advanced

Voert een aanvullende AI-analyse uit om mogelijke
extractiefouten en onduidelijkheden te detecteren
en waar mogelijk te corrigeren.

Beide configuraties gebruiken hetzelfde AI-model:

`gemini-3.1-flash-lite`

## Technologieën

| Technologie | Toepassing |
|---|---|
| PHP 8.4 | Backend |
| Laravel 13 | Applicatieframework |
| SQLite | Database |
| Eloquent ORM | Databasemodellen |
| Blade | Templates |
| CSS | Gebruikersinterface |
| JavaScript | Interactie en audio-opname |
| MediaRecorder API | Microfoonopname |
| Web Audio API | Audioverwerking |
| Gemini API | Transcriptie en extractie |
| PHPUnit | Geautomatiseerde tests |
| Composer | PHP-pakketbeheer |
| npm en Vite | Frontend-tooling |
| Git en GitHub | Versiebeheer |

De exacte projectafhankelijkheden zijn terug te vinden
in de bijbehorende package- en lockbestanden.

## Installatie

Kloon de repository:

```bash
git clone https://github.com/benhadiSalma/novera.git
cd novera
```

Installeer de afhankelijkheden:

```bash
composer install
npm ci
npm run build
```

Maak op Windows een lokaal configuratiebestand:

```cmd
copy .env.example .env
php artisan key:generate
```

Configureer de Gemini API-sleutel volgens `.env.example`.

Gebruik voor de database SQLite.

```cmd
if not exist database\database.sqlite type nul > database\database.sqlite
php artisan migrate
```

Start de applicatie:

```bash
php artisan serve --port=8001
```

Open:

http://127.0.0.1:8001

Geef de browser toestemming om de microfoon te gebruiken
wanneer je een spraakbestelling wilt opnemen.

Publiceer nooit het `.env`-bestand of persoonlijke
API-sleutels.

## Architectuur

Het project gebruikt de MVC-architectuur van Laravel,
aangevuld met afzonderlijke services voor de bedrijfslogica.

| Component | Verantwoordelijkheid |
|---|---|
| GeminiService | Communicatie met de Gemini API |
| TranscriptionService | Audio omzetten naar tekst |
| OrderExtractionService | Gestructureerde gegevensextractie |
| OrderValidationService | Valideren van bestelgegevens |
| OrderProcessingService | Coördineren van de verwerking |
| OrderStorageService | Opslaan van bestellingen |
| BenchmarkAnalysisService | Berekenen van onderzoeksmetrics |
| HumanComparisonService | Vergelijken van manuele en AI-verwerking |
| NoveraController | HTTP-verzoeken en gebruikersinterface |
| Order, OrderItem, OrderSubmission | Databasemodellen |

## Projectstructuur

```text
app/
    Console/
    Http/Controllers/
    Models/
    Services/

benchmark/
    results/

dataset/
    audio/

docs/
schemas/
public/
    css/
    js/

resources/
    views/

tests/
    Feature/
    Unit/
```

## Verwerkingsproces

1. De gebruiker voert een tekstbericht in of neemt
   een spraakbericht op.
2. Bij audio wordt eerst een transcriptie uitgevoerd.
3. De geselecteerde AI-agent extraheert de bestelgegevens.
4. De gegevens worden gevalideerd.
5. Een geldige bestelling kan worden opgeslagen.
6. Onvolledige of dubbelzinnige bestellingen worden
   ter menselijke controle aangeboden.
7. Het resultaat en de verwerkingstijd worden geregistreerd.

## Onderzoeksmethode

Het oorspronkelijke onderzoeksplan bevatte 30 testcases:

- 10 standaard tekstberichten.
- 10 meertalige tekstberichten.
- 10 spraakbestellingen.

Testcase C24 werd uitgesloten wegens een ontbrekende
audio-opname.

Hierdoor bleven 29 beschikbare testcases over.

Er waren drie herhalingen per testcase en per AI-agent
gepland, maar door API-limieten konden niet alle
uitvoeringen worden voltooid.

## Benchmark uitvoeren

Tekstbenchmark:

```bash
php artisan novera:benchmark --group=text
```

Gecorrigeerde audiobenchmark:

```bash
php artisan novera:benchmark-audio --run=study-v1-audio-corrected --limit=18
```

De onderzoeksgegevens bevinden zich in `benchmark/results/`.

| Bestand | Betekenis |
|---|---|
| study-v1.jsonl | Tekstbenchmark |
| study-v1-audio-corrected.jsonl | Gecorrigeerde audiobenchmark |
| study-v1-audio.jsonl | Uitgesloten eerste audio-experiment |
| human-manual-v1.csv | Manuele verwerkingstijden |
| human-review-v1.csv | Tijden van menselijke controle |
| *.manifest.json | Metadata en reproduceerbaarheid |

Het eerste audio-experiment wordt bewaard voor
traceerbaarheid, maar is uitgesloten van de uiteindelijke
analyse wegens verkeerd genummerde audiobestanden.

## Onderzoeksresultaten

Meetmoment: 30 december 2026.

- 60 uitgevoerde testpogingen.
- 58 succesvol voltooide uitvoeringen.
- 2 technische fouten door API-limieten.
- 28 volledig vergelijkbare testcases in de eerste herhaling.

### Nauwkeurigheid

| Categorie | Light | Advanced |
|---|---:|---:|
| Standaardtekst | 98,48% | 96,97% |
| Meertalige tekst | 95,45% | 95,45% |
| Alle tekstberichten | 96,97% | 96,21% |
| Audio | 78,43% | 76,47% |

### Verwerkingstijd

| Meetcriterium | Light | Advanced |
|---|---:|---:|
| Mediaan tekst | 1,41 s | 5,25 s |
| P90 tekst | 2,04 s | 68,39 s |
| Mediaan audio | 4,24 s | 6,86 s |
| P90 audio | 6,98 s | 128,69 s |

### Risicodetectie

Beide agenten blokkeerden alle vijf beoordeelbare
risicobestellingen tijdens de eerste herhaling.

Voor de zesde risicobestelling was nog geen volledige
vergelijking beschikbaar.

### Manuele verwerking versus AI

De vergelijking omvat 28 gemeenschappelijke testcases.

| Meetcriterium | Manueel | Light | Advanced |
|---|---:|---:|---:|
| Verwerkingstijd | 1648 s | 151,12 s | 651,10 s |
| Menselijke controle | - | 90 s | 87 s |
| Totale tijd | 1648 s | 241,12 s | 738,10 s |
| Tijdswinst | - | 85,37% | 55,21% |

Beide agenten behalen binnen deze simulatie de
vooropgestelde doelstelling van minimaal 30% tijdswinst.

## Geautomatiseerde tests

Voer de tests uit met:

```bash
php artisan test
```

Resultaat op 30 december 2026:

- 23 geslaagde tests.
- 99 assertions.
- 0 mislukte tests.

De tests controleren onder andere:

- Geldige en ongeldige bestellingen.
- Ontbrekende leveranciers.
- Ongeldige datums, hoeveelheden en eenheden.
- Automatische opslag.
- Menselijke goedkeuring en afwijzing.
- Technische API-fouten.
- Audioverwerking.
- Berekening van benchmarkstatistieken.
- Berekening van tijdswinst inclusief menselijke controle.

De tests van AI-workflows gebruiken gesimuleerde
API-antwoorden. De benchmark gebruikt echte API-aanroepen.

## Conclusie

Novera toont aan dat AI kan worden ingezet om meertalige
leveranciersbestellingen om te zetten naar gestructureerde
databasegegevens.

Binnen de beschikbare resultaten is Novera Light sneller
en minstens even nauwkeurig als Novera Advanced.

De aanvullende AI-analyse leidt dus niet automatisch
tot betere resultaten.

Spraakherkenning blijft een belangrijk verbeterpunt,
vooral bij leveranciersnamen, accenten en meertalige
berichten.

## Beperkingen

- Niet alle geplande herhalingen konden worden uitgevoerd.
- De steekproef is beperkt en bestaat uit fictieve gegevens.
- De manuele vergelijking werd uitgevoerd met één tester.
- Herhaalde testcases kunnen een leereffect veroorzaken.
- Sommige aanvullende controles gebeurden via de interface,
  waardoor AI-resultaten konden afwijken van de benchmark.
- Wachttijden voor antwoorden van leveranciers zijn niet
  inbegrepen.
- Automatisch opgeslagen bestellingen werden niet allemaal
  opnieuw manueel gecontroleerd.
- De resultaten van het taalmodel kunnen variëren.
- Er is geen garantie dat iedere automatisch opgeslagen
  bestelling inhoudelijk correct is.

De gemeten tijdswinst moet daarom worden beschouwd als
een indicatie binnen deze onderzoekssituatie.

## Mogelijke uitbreidingen

- Leveranciers- en productcatalogus.
- Verbeterde herkenning van leveranciersnamen.
- Aanvullende validatie van leverdatums.
- Achtergrondverwerking via Laravel Queues.
- Uitgebreidere benchmarks met meerdere testers.
- Authenticatie en rollen voor productiegebruik.

## Bronnen

- [Laravel – Validation](https://laravel.com/php/docs/validation)
- [Laravel – Database Testing](https://laravel.com/php/docs/database-testing)
- [Google – Structured Outputs](https://ai.google.dev/gemini-api/docs/structured-output)
- [Google – Audio Understanding](https://ai.google.dev/gemini-api/docs/audio)
- [Google – Rate Limits](https://ai.google.dev/gemini-api/docs/rate-limits)
- [MDN – MediaRecorder](https://developer.mozilla.org/en-US/docs/Web/API/MediaRecorder)
- [MDN – Web Audio API](https://developer.mozilla.org/en-US/docs/Web/API/Web_Audio_API)
- [FFmpeg – Documentation](https://ffmpeg.org/ffmpeg.html)
- [PHPUnit – Documentation](https://docs.phpunit.de/)

## Gebruik van generatieve AI

ChatGPT werd gebruikt als hulpmiddel bij de ontwikkeling,
debugging, testvoorbereiding, documentatie en interpretatie
van de onderzoeksresultaten.

De applicatie werd lokaal uitgevoerd en getest.
De onderzoeksresultaten zijn gebaseerd op de daadwerkelijk
geregistreerde benchmarkgegevens en de opgenomen
chronometrages.

Geselecteerde gespreksfragmenten: [AI-logboek](docs/ai-logboek.md).
## Auteur

Salma Benhadi  
Erasmushogeschool Brussel  
Graduaat Programmeren – 2026–2027