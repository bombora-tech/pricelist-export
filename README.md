# Bombora Pricelist Export

Modul **Bombora Manageru** (složka `bombora-pricelist-export`, repo `bombora-tech/pricelist-export`). Export produktů WooCommerce do PDF – velkoobchodní ceník (tabulka) a katalog s fotkami.

## Použití
*Bombora → Ceník PDF → Export*: typ (ceník / katalog + styl), jazyk, měna, jen skladem / vše, kategorie → **Stáhnout PDF** (nebo *Náhled (HTML)*).

| Záložka | Obsah |
|---|---|
| Export | volby exportu, stažení PDF |
| Firma a vzhled | logo, firma, adresa, IČO/DIČ, kontakty, web pro VO nákup, bankovní účty CZK/EUR, poznámka CS/EN, barvy |
| Data a ceny | zdroj počtu v kartonu, výchozí počty podle kategorií, zdroj značky, EUR bez pevné ceny (přepočet/vynechat), kurz, kontrola dat |

## Data
- **Ceny**: cena za 1 ks; DPH podle daňové třídy produktu a sazeb pro adresu obchodu (správně pro ceny zadané bez i s DPH). EUR = `_price_EUR` z WCML (pevné ceny), jinak přepočet kurzem (WCML nebo ruční) nebo vynechání.
- **Karton**: meta klíč z nastavení → filtr `woocommerce_quantity_input_args` (krok) → známá pole (`_carton_qty`, `_alg_wc_pq_step`, `group_of_quantity` …) → výchozí počet kategorie.
- **Značka**: Značky WooCommerce (`product_brand`), Perfect Brands, atribut Značka/Výrobce – nebo ruční volba. Ze začátku názvu se značka odstraní („Khareba Saperavi – …“ → „Saperavi – …“).
- **Jazyk**: produkty se berou ve výchozím jazyce WPML a texty z překladu (bez překladu z originálu).

## Filtry
`bombora_ple_items`, `bombora_ple_carton_qty`, `bombora_ple_brand`, `bombora_ple_eur_price`, `bombora_ple_product_types`, `bombora_ple_strings`.

## Vydání
Zvýšit verzi v hlavičce + `BOMBORA_PLE_VERSION`, doplnit `CHANGELOG.md`, push do `main` → GitHub Action vytvoří release s `bombora-pricelist-export.zip` + `.sha256`.

## Knihovny
`vendor/` – dompdf 3.1.6, php-font-lib 1.0.2, php-svg-lib 1.0.2, masterminds/html5 2.12.0, sabberworm/php-css-parser 8.9.0 (LGPL/MIT), vlastní autoloader. Fonty jen DejaVu Sans + základní PDF.
