# Changelog

Formát podle [Keep a Changelog](https://keepachangelog.com/cs/), verze podle [SemVer](https://semver.org/lang/cs/).

## [1.2.0] - 2026-12-07

### Přidáno
- Styl katalogu **Vintage**: papírové pozadí na každé straně, produkty střídavě vlevo a vpravo (3 na stranu), název v pruhu (značka, název velkým písmem, podtitul), popis, parametry z viditelných atributů (Region, Odrůda …), objem a karton, cenový štítek „CZK | cena“ (bez DPH) a cena s DPH.
- Razítko „Made in Georgia“ (volitelné) – jen u produktů z Gruzie (atribut země původu, jinak zmínka o Gruzii v názvu/popisu; arménské a jiné produkty ho nedostanou).
- Fotky na bílém pozadí se pro styl Vintage automaticky ořežou do průhledna (jen bílá plocha spojená s okrajem fotky).
- V parametrech se nikdy nezobrazí obsah alkoholu ani ročník.

## [1.1.0] - 2026-12-07

### Přidáno
- Objem / hmotnost ve zvláštním sloupci (katalog: u parametrů) místo v názvu – volba při exportu (výchozí zapnuto). Zdroj: atribut Objem/Hmotnost, jinak konec názvu („… – 0,75 l“); volba zdroje v *Data a ceny*.
- Pruh s informací o dopravě pod kontakty a na titulní straně katalogu (CS/EN text v *Firma a vzhled*). Výchozí: doprava zdarma po Praze od 5 000 Kč bez DPH, po celé ČR od 10 000 Kč bez DPH.

### Změněno
- Výchozí kontakty: Aleksandre Chačaturov, tel. +420 773 00 47 48, web GeoGastro.eu.
- Katalog Mřížka: štítek „Není skladem“ u značky, aby karty v řadě zůstaly zarovnané.

## [1.0.0] - 2026-12-07

### Přidáno
- Export produktů do PDF v *Bombora → Ceník PDF* (bez Bombora Manageru v *WooCommerce → Ceník PDF*).
- **Ceník – tabulka**: značka, název / popis, počet v kartonu, cena bez DPH a s DPH; volitelně EAN, kód (SKU), sazba DPH, cena za karton. Seskupení podle kategorií, opakovaná hlavička tabulky na každé straně.
- **Katalog s fotkami** ve třech stylech: *Mřížka* (3 vedle sebe, 9 na stranu), *Řádky* (1 na řádek, delší popis), *Prezentace* (2 vedle sebe, velké foto, cenový pruh). Volitelně titulní strana a každá kategorie na nové straně.
- Volby exportu: jen skladem / všechny (nedostupné označené „Není skladem“), jazyk (WPML – CS/EN, texty PDF i překlady produktů a kategorií), měna CZK / EUR (pevné EUR ceny z WCML, jinak přepočet kurzem nebo vynechání), kategorie, řazení, datum platnosti. Formulář si pamatuje poslední volby.
- Hlavička s logem, kontakty firmy a webem pro velkoobchodní nákup; zápatí s kontakty a číslem strany; poznámka pod ceníkem (CS/EN).
- Počet v kartonu: meta pole z nastavení → krok množství (jako v košíku) → známá pole pluginů → výchozí počet podle kategorie. Pravidlo „méně než karton skladem = není skladem“.
- Kontrola dat (zdroje počtu v kartonu, produkty bez kartonu, bez značky, s pevnou EUR cenou).
- HTML náhled exportu; zmenšené JPEG kopie fotek v `uploads/bombora-pricelist` (rychlejší export, menší PDF).
- Přibalený dompdf 3.1.6 (bez Composeru), písmo DejaVu Sans (čeština).
