# Changelog

Formát podle [Keep a Changelog](https://keepachangelog.com/cs/), verze podle [SemVer](https://semver.org/lang/cs/).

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
