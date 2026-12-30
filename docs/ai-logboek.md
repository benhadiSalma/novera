# Novera – AI-logboek

**Student:** Salma Benhadi  
**Academiejaar:** 2026–2027  
**AI-tool:** OpenAI ChatGPT

## 1. Doel van het AI-gebruik

ChatGPT werd ingezet als ondersteunend hulpmiddel tijdens
de ontwikkeling van Novera.

De ondersteuning bestond uit:

- Het structureren van het Laravel-project.
- Implementatie van AI-services en databaseverwerking.
- Integratie van de Gemini API.
- Probleemoplossing en debugging.
- Ontwikkeling van de gebruikersinterface.
- Implementatie van microfoonopnames.
- Voorbereiding van geautomatiseerde tests.
- Analyse van benchmarkgegevens.
- Ondersteuning bij onderzoeksdocumentatie.

## 2. Ontwikkelingslogboek

Onderstaande tabel geeft een samenvatting van de
ondersteuningsmomenten tijdens het project.

| Onderdeel | AI-ondersteuning | Resultaat |
|---|---|---|
| Projectopzet | Laravel-architectuur en services | Gestructureerde applicatie |
| API-integratie | Configuratie en foutoplossing | Werkende Gemini-integratie |
| Validatie | Validatieregels en testcases | Controle van bestelgegevens |
| Gebruikersinterface | Blade, CSS en JavaScript | Novera-dashboard |
| Audio | Microfoonopname en WAV-verwerking | Werkende spraakinvoer |
| Benchmark | Statistische verwerking | Vergelijking Light en Advanced |
| Tijdswinst | Berekening inclusief menselijke controle | HumanComparisonService |
| Documentatie | README en onderzoeksverslag | Ondersteuning bij de eindoplevering |

## 3. Geselecteerde gespreksfragmenten

De volgende fragmenten zijn afkomstig uit de gesprekken
over het project. Het betreft een selectie, geen volledige
export van de conversatie.

### Fragment 1 – Keuze van het framework

**Student:**

> laravel php jaime bcppp

**Resultaat:**

De applicatie werd ontwikkeld met PHP en Laravel, in plaats
van Python.

### Fragment 2 – Problemen met de Gemini API

**Student:**

```text
RuntimeException Gemini API error: HTTP 503 -
This model is currently experiencing high demand.
Spikes in demand are usually temporary.
Please try again later.
```

**Uitwerking:**

Tijdelijke API-fouten werden afzonderlijk afgehandeld.
Technische fouten leiden niet tot automatische opslag
van een onbetrouwbare bestelling.

### Fragment 3 – Aanpassing van de audio-interface

**Student:**

> on efface les audio a upload et on garde que le micro actif sur le site

**Resultaat:**

De zichtbare bestandsupload werd vervangen door
rechtstreekse microfoonopnames.

De WAV-bestanden bleven beschikbaar voor het onderzoek.

### Fragment 4 – Analyse van de audiobenchmark

**Student:**

```text
light:
accuracy: 78.43
median: 4.24
p90: 6.98

advanced:
accuracy: 76.47
median: 6.86
p90: 128.69
```

Dit is een verkort fragment van de werkelijke
Tinker-uitvoer.

**ChatGPT:**

> la configuration Advanced ne garantit pas une
> meilleure précision, malgré son temps de traitement
> supérieur. L'audio reste le principal point faible.

**Resultaat:**

De onderzoekshypothese werd kritisch beoordeeld.
Een complexere configuratie bleek niet automatisch
betere prestaties te leveren.

### Fragment 5 – Vergelijking tussen mens en AI

**ChatGPT:**

```cmd
php artisan make:class Services/HumanComparisonService
```

**Resultaat:**

Een afzonderlijke service werd geïmplementeerd om
de verwerkingstijden en menselijke controletijden
uit CSV-bestanden te vergelijken met de AI-benchmark.

### Fragment 6 – Fout in een geautomatiseerde test

**Student:**

```text
Fatal error: Cannot override final method
PHPUnit\Framework\TestCase::result()
```

**ChatGPT:**

> C'est une erreur de nommage dans mon code :
> PHPUnit possède déjà une méthode `result()`.

Voorgestelde correctie:

```php
private function makeBenchmarkRow(
```

**Resultaat na de correctie:**

```text
Tests: 23 passed (99 assertions)
Duration: 6.46s
```

## 4. Controle van AI-gegenereerde code

De voorgestelde code werd lokaal geïntegreerd,
uitgevoerd en getest.

Tijdens de ontwikkeling kwamen verschillende problemen
aan bod, waaronder:

- Tijdelijke API-fouten.
- Problemen met audio-invoer.
- Ontbrekende bestanden.
- Onjuiste extractieresultaten.
- PHP- en PHPUnit-fouten.
- Beperkingen van API-quota.

De oplossingen werden gecontroleerd via de applicatie,
terminaluitvoer en geautomatiseerde tests.

## 5. Transparantie

AI-gegenereerde suggesties werden niet beschouwd als
automatisch correcte oplossingen.

De onderzoeksresultaten zijn afkomstig uit de
geregistreerde benchmarkuitvoeringen en aangeleverde
chronometrages. Onvolledige experimenten en technische
fouten worden vermeld in het onderzoeksverslag.

Gevoelige gegevens, API-sleutels en sessie-informatie
zijn niet opgenomen in dit logboek.

## 6. Bronvermelding

OpenAI. (2026). ChatGPT [Groot taalmodel].
https://chatgpt.com/