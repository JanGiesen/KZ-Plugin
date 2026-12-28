# Huisstijl van de Kraonige Zwaone: gids voor AI en ontwerpers

Dit bestand is bedoeld om aan een AI-assistent te geven (of zelf te lezen) voordat je iets ontwerpt of schrijft voor **Stichting Huissens Carnavalsgezelschap de Kraonige Zwaone** (KZH), een carnavalsgezelschap uit Huissen. De uitroep is "Huusse' Helau!". De mooie versie van deze gids staat op https://kraonigezwaone.nl/design/.

Rood en wit zijn de hoofdkleuren; zwart en grijs spelen een bijrol. Houd je aan alles hieronder. Bij twijfel: kies de strengste lezing, of vraag het de vereniging. Verzin geen eigen variant.

## 1. Kleuren

| Naam | Hex | Gebruik |
|---|---|---|
| Rood | `#E83F35` | Hoofdkleur, de belangrijkste. Tekst, elementen, achtergrond. |
| Wit | `#FFFFFF` | Hoofdkleur, de belangrijkste. Tekst, elementen, achtergrond. |
| Zwart | `#111111` | Secundair. Alleen incidenteel voor lopende tekst op wit. Nooit als vlak. |
| Grijs | `#767676` | Ingetogen gevallen. Bij een In memoriam ook de volledige achtergrond ter vervanging van rood, met witte tekst. Niet als algemene neutrale kleur. |

Rode schaal: voor hover, actieve status en subtiele achtergronden waar je echt niet uitkomt met twee of drie kleuren. Niet voor posts, brieven, posters etc. `#B82A22` (donker), `#8F1F19` (donkerder), `#F4A19C` (licht), `#FCECEB` (tint).

Regels:

- Alle vlakken zijn solid. Geen verlopen, geen gloed, geen schaduw op tekst, logo's, knoppen of kaarten. (Een lichte schaduw mag alleen op een foto, om die af te bakenen van de grafische onderdelen.)
- Voeg geen andere kleuren toe. Zwart of grijs is nooit een vlak, behalve de grijze achtergrond van een In memoriam.
- Wit op rood haalt 4,04:1 contrast, rood op wit ook. Dat is genoeg voor koppen vanaf 24 px, randen en iconen, maar te weinig voor kleine tekst. Lopende tekst zet je dus in zwart op wit (18,88:1), of in wit op rood als het een grote tekst is.
- Op een plattegrond mogen functionele iconen een eigen kleurenpalet hebben (bordeaux, blauw, mintgroen, geel, paars). Dat geldt nooit op posts of in een interface.

## 2. Lettertypen

Er zijn er precies twee, allebei gratis bij Google Fonts:

- **Roboto Condensed** (bold, 700) voor koppen en alles wat als kop werkt.
- **Work Sans** voor lopende tekst: regular (400) voor tekst, medium (500) of semibold (600) voor nadruk. Op een post vaak medium.

```html
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@700&family=Work+Sans:wght@400;500;600&display=swap">
```

```css
--font-display: "Roboto Condensed", Impact, "Arial Narrow", sans-serif;
--font-body: "Work Sans", -apple-system, BlinkMacSystemFont, sans-serif;
```

### Een kop is pas een Zwaone-kop als deze vier dingen kloppen

1. Roboto Condensed, bold.
2. Altijd HOOFDLETTERS. Accenten en apostrof van een woord blijven staan (DÜH', FRÜHSJOPPE').
3. Letter-spacing `-0.04em`.
4. **Horizontaal versmald naar 80% breedte.** De hoogte blijft gelijk: een kop van 100 px hoog blijft 100 px hoog en wordt een vijfde smaller. In CSS: `transform: scaleX(0.8); transform-origin: left center;`. In een ontwerpprogramma: horizontale schaal van de tekst 80%, verticale schaal 100%.

De 80% geldt overal waar Roboto Condensed staat: koppen, kopblokken, posts, knoppen, badges, tabs, labels boven formuliervelden, tabelkoppen, data en tijden. Work Sans wordt nooit versmald. Maak een kop ook niet smaller met een kleinere letter of een krappere letterafstand. Kan een programma letters niet versmallen, meld dat dan in plaats van de kop op volle breedte te zetten.

### Ons eigen KZH-lettertype (de 80% is al ingebakken)

Programma's die letters niet kunnen versmallen gebruiken `KZH_RobotoCondensed_H80_Bold.ttf` (family `KZH_RobConBold_H80`, versie 2): Roboto Condensed Bold, door ons zelf op 80% breedte gemaakt, met de letterafstand van -0.04em en de kerning erin.

- **Versmal hem NIET nog eens.** De 80% zit al in het bestand. Met `scaleX(0.8)` of een horizontale schaal van 80% kom je op 64% en is de kop te smal.
- **Geef hem geen extra letterafstand**: de -0.04em zit al in het bestand (zet tracking op 0). Een kop in dit bestand is zonder instellingen even breed als een website-kop.
- Hoofdletters en de overige regels (kleur, contrastkop, maten) gelden gewoon.
- Op een website gebruik je gewoon Roboto Condensed met `scaleX(0.8)`, zoals hierboven; het KZH-bestand is er voor ontwerpprogramma's.
- Licentie: Roboto Condensed is van Google (Apache 2.0); de bewerking mag gebruikt en gedeeld worden, met de licentietekst erbij. Die zit in elke download.

```css
@font-face {
  font-family: "KZH Roboto Condensed H80";
  src: url("KZH_RobotoCondensed_H80_Bold.ttf") format("truetype");
  font-weight: 700;
}
.kop-h80 {
  font-family: "KZH Roboto Condensed H80", Impact, "Arial Narrow", sans-serif;
  text-transform: uppercase;
  letter-spacing: 0;          /* geen scaleX en geen letter-spacing: allebei zitten in het lettertype */
}
```

Downloads: de zip `https://kraonigezwaone.nl/design/kzh-designgids.zip` bevat map `lettertypen/` met dit bestand, Roboto Condensed Bold, Work Sans (400, 500, 600) en de licenties. Losse zips: `/design/kzh-robotocondensed-h80.zip`, `/design/roboto-condensed.zip` en `/design/work-sans.zip`.

```css
.kop {
  font-family: var(--font-display);
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: -0.04em;
  line-height: 0.95;
  width: 125%;                 /* 100% / 0,8: de regel breekt af waar de versmalde tekst echt vol is */
  transform: scaleX(0.8);
  transform-origin: left center;
}
```

### Maten voor een scherm

| Stijl | Maat / regelhoogte | Lettertype |
|---|---|---|
| Kop groot | 64 px / 0,95 | Roboto Condensed 700 |
| Kop | 48 px / 0,95 | Roboto Condensed 700 |
| Sectiekop | 36 px / 0,95 | Roboto Condensed 700 |
| Titel | 28 px / 0,95 | Roboto Condensed 700 |
| Kop in kaart | 22 px / 0,95 | Roboto Condensed 700 |
| Body | 18 px / 1,35 | Work Sans 400 |
| Body nadruk | 18 px / 1,35 | Work Sans 600 |
| Klein | 14 px / 1,35 | Work Sans 400 |

## 3. Contrastkoppen

Een contrastkop is een kop in een solid vlak, in de tegengestelde kleur: een witte kop op een rood vlak, of een rode kop op een wit vlak. Er is ook een outline-variant: alleen een rand van 2 px in de kleur van de tekst, zonder vulling. Vier varianten dus:

1. **Rood**: witte tekst op een rood vlak (op een witte achtergrond).
2. **Wit**: rode tekst op een wit vlak (op een rode achtergrond).
3. **Rood outline**: rode tekst met een rode rand van 2 px, zonder vlak (op wit).
4. **Wit outline**: witte tekst met een witte rand van 2 px, zonder vlak (op rood).

Opbouw: de tekst is een Zwaone-kop (zie hierboven). Het vlak sluit strak om de versmalde letters met ruimte (padding) van `0.14em` boven, `0.35em` links en rechts en `0.08em` onder. Geen verloop, geen schaduw, geen afgeronde hoeken.

```css
.contrastkop {
  display: inline-block;
  padding: 0.14em 0.35em 0.08em;
  background: #E83F35;
  color: #FFFFFF;
  font: 700 32px/1 "Roboto Condensed", Impact, "Arial Narrow", sans-serif;
  letter-spacing: -0.04em;
  text-transform: uppercase;
  white-space: nowrap;
  transform: scaleX(0.8);
  transform-origin: left center;
}
.contrastkop--wit { background: #FFFFFF; color: #E83F35; }
.contrastkop--outline { background: transparent; color: #E83F35; border: 2px solid #E83F35; }
```

Op een post staan de contrastkoppen als witte balken met rode tekst: de categorie-kop, de verwijs-footer en de doorscrol-footer. Zie de postopbouw hieronder.

## 4. Logo en balkmotief

- Hoofdlogo: de rode versie op wit, de witte versie op rood. Dit is de standaardweergave. Rek het logo nooit uit en kleur het niet om.
- Kleine formaten, waar de lijnen van het hoofdlogo dichtlopen: de gevulde variant (filled), ook in rood op wit en wit op rood. In de download staan ze als `logo/KZH_LOGO_FILLED.svg` (rood) en `logo/KZH_LOGO_WHITE.svg` (wit); het hoofdlogo is `logo/KZH_LOGO_ROOD.svg` en `logo/KZH_LOGO_WIT.svg`.
- Het merk heeft een terugkerend **balkmotief**: een rode diagonale balk onder precies 45 graden, als achtergrond, kader of hoekaccent. **De balk heeft nooit een zichtbaar begin of einde**: hij loopt aan beide kanten voorbij de rand van het vlak door, dus laat hem altijd buiten het ontwerp beginnen en eindigen. Niet in een andere hoek, niet in een andere kleur, en niet als versiering zonder functie.
- Er zijn drie vaste begrippen die je niet door elkaar haalt: het **motto** wisselt elk seizoen (dit seizoen "Kraonig! Korter kan nie'!"), de **uitroep** is altijd "Huusse' Helau!" (zonder apostrof achter Helau) en de **slagzin** is de Latijnse spreuk "Hussiae stultorum infinitus est numerus".

## 5. Posts voor social media

- Post (Instagram): 1080 bij 1350 px. Story en thumbnail van een reel: 1080 bij 1920 px; houd bij een story 187 px bovenaan en 180 px onderaan vrij van tekst (de knoppen van Instagram).
- Een post is een rood vlak met een witte hoek linksboven (met het logo) en een beeldhoek rechtsonder, beide 566 px aan de zijkant en onder 45 graden. Witte balken zijn 83 px hoog, met 74 px marge opzij en 40 px boven en onder.
- Kop standaard 120 px (Roboto Condensed, wit op rood), met de schuine stap: elke regel begint een regelhoogte verder naar links dan de regel erboven. Bodytekst in Work Sans, wit op rood.
- Past tekst niet, maak dan een extra slide in plaats van een kleinere letter.
- Gebruik geen emoji. Ontbreekt er een symbool, neem er een uit Apple's SF Symbols.

## 6. Taal en toon

- Nederlands, met plaatselijk Huissens dialect waar dat bij het merk past ("Huusse'" in plaats van "Huissen"). Formele mededelingen mogen in standaard Nederlands.
- Gemeenschappelijk, feestelijk en informeel: een vrijwilligersvereniging die tegen haar eigen leden en stad praat. Spreek aan met "je", niet met "u".
- Dialectwoorden zoals *Huusse'* en *DÜH'* eindigen op een apostrof. Die hoort bij het woord en blijft altijd staan.
- Gebruik alleen echte evenementen, data en locaties. Verzin geen bal, zaal of datum. Weet je een datum niet, laat hem dan weg. De agenda staat op https://dekraonigezwaone.nl/evenementen/.
- De juiste spelling van namen, evenementen, locaties, geledingen en dialectwoorden staat in de woordenlijst van de vereniging: https://grmynufrzcuaqanbarbq.supabase.co/functions/v1/woordenlijst (JSON, ook als CSV of tekst op te halen). Open die lijst voordat je tekst schrijft of nakijkt, en gok niet. Is hij niet bereikbaar, meld dat dan.

## 7. Samenvatting in één oogopslag

Wel: rood `#E83F35` en wit; Roboto Condensed bold, hoofdletters, -0.04em, 80% breed voor koppen (maar nooit dubbel: het KZH-H80-lettertype is al 80%); Work Sans voor tekst; contrastkoppen als solid vlak; het balkmotief onder 45 graden; solid vlakken; Nederlands met een vleugje Huusse'.

Niet: andere kleuren, verlopen, schaduwen of gloed; zwart of grijs als vlak; koppen op 100% breedte of in kleine letters; andere lettertypen; afgeronde kaarten; emoji; verzonnen data of spellingen.
