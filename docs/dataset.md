# Novera — Testdataset en ground truth

## Doel

Deze fictieve dataset ondersteunt de vergelijking tussen de lichte agentconfiguratie en de configuratie met uitgebreide validatie. Er worden geen echte klant- of persoonsgegevens gebruikt.

## Samenstelling

| Testgroep | Cases | Aantal | Risicocases |
| --- | --- | ---: | --- |
| Standaardtekst (NL, FR, EN) | C01–C10 | 10 | C09, C10 |
| Gemengde tekst (incl. Darija, ES, RO) | C11–C20 | 10 | C19, C20 |
| Spraakmemo | C21–C30 | 10 | C29, C30 |

Er zijn 24 volledige bestellingen, 3 gevallen waarvoor verduidelijking wordt verwacht en 3 dubbelzinnige gevallen waarvoor menselijke controle wordt verwacht.

## Bestanden

- `schemas/order.schema.json`: JSON Schema (Draft 2020-12) voor de extractie, inclusief onvolledige records.
- `dataset/orders.json`: testinputs, taalmetadata, referentiedatum en voor audio de opnamescripts en opnameomstandigheden.
- `dataset/ground_truth.json`: verwachte velden, beslissingen en redenen per case. Dit bestand is uitsluitend bestemd voor evaluatie en mag niet aan de agent worden meegegeven.
- `dataset/audio/`: hier komen de tien echte WAV-opnames (C21.wav tot en met C30.wav). De scripts zijn voorbereid; de opnames moeten nog gemaakt en gecontroleerd worden.

## Normalisatie en beslisregels

- Leveranciersnamen blijven ongewijzigd.
- Productnamen worden in het Engels genormaliseerd (synoniemen moeten volgens vooraf vastgelegde regels worden behandeld).
- Datums volgen ISO 8601 (`YYYY-MM-DD`). Voor relatieve datums geldt bij alle cases 5 december 2026 als vaste referentiedatum, onafhankelijk van de datum van uitvoering.
- Hoeveelheden zijn numeriek en positief, met maximaal drie decimalen. De eenheden zijn `kg`, `g`, `l`, `ml`, `piece`, `box`, `bottle` en `bag`. Verpakkingsgroottes worden niet verzonnen of omgerekend zonder informatie.
- Opmerkingen worden kort in het Engels weergegeven. Ontbrekende opmerkingen zijn `null`.
- Ontbrekende of niet eenduidig bepaalbare essentiële velden zijn `null`. Een ontbrekende productlijst wordt als `[]` weergegeven.
- `save`: alle essentiële gegevens zijn aanwezig en eenduidig; pas na succesvolle toepassingsvalidatie mag een order worden opgeslagen.
- `clarify`: essentiële informatie ontbreekt; vraag verduidelijking, sla niet automatisch op.
- `review`: essentiële informatie is tegenstrijdig of dubbelzinnig; stuur naar menselijke controle, sla niet automatisch op.

Het extractieschema laat onvolledige gegevens toe. Een afzonderlijke toepassingsvalidatie moet afdwingen dat alleen volledige, geldige bestellingen met minstens één product worden opgeslagen. Technische fouten worden afzonderlijk afgehandeld en mogen niet tot automatische opslag leiden.

## Audio

Neem C21–C30 op volgens de scripts en opnameomstandigheden. Elke opname duurt maximaal 15 seconden. Gebruik hetzelfde audiobestand bij beide configuraties. Controleer de inhoud, duur en verstaanbaarheid, en documenteer de werkelijke opnameomstandigheden. De agent krijgt het audiobestand, niet het script. Gebruik geen echte gesprekken als achtergrondgeluid. Leg eventuele wijzigingen aan scripts of referentieantwoorden vast vóór de benchmark.

## Benchmark

Verwerk dezelfde 30 cases met beide configuraties; herhaal elke case drie keer per configuratie voor de tijdsmeting (180 uitvoeringen). Gebruik dezelfde referentiedatum en testomstandigheden. Meet veldnauwkeurigheid per testgroep, mediaan en P90 van de verwerkingstijden (tekst en audio afzonderlijk), foutieve opslag, onnodige escalaties en tijdsbesparing inclusief nacontrole. Meet manuele invoer op dezelfde cases. Bewaar alle meetresultaten; kies vóór de benchmark een vaste methode voor veldvergelijking, herhalingen en productmatching.

## Status en herkomst

Eerste concept opgesteld met ondersteuning van ChatGPT op basis van het onderzoeksvoorstel. Alle 30 referentieobjecten zijn programmatisch gecontroleerd tegen het JSON Schema; aantallen, case-ID's en verwachte beslissingen zijn gecontroleerd. De taalkundige en inhoudelijke ground truth moet nog handmatig worden nagekeken en bevroren. Er zijn nog geen audio-opnames, agentresultaten of prestatiemetingen uitgevoerd.
