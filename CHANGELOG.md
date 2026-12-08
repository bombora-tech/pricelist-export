# Changelog

Formát podle [Keep a Changelog](https://keepachangelog.com/cs/), verze podle [SemVer](https://semver.org/lang/cs/).

## [1.9.1] - 2026-12-08

### Opraveno
- Atributy a údaje u produktu („Odrůda hroznů: Alexandrouli, Mujuretuli“, „Objem: 0,75 l“ …) se už nerozdělí na dva řádky – když se nevejdou, přesune se na další řádek celá dvojice název + hodnota.

## [1.9.0] - 2026-12-08

### Přidáno
- Telefon v PDF je klikací odkaz na WhatsApp (https://wa.me/…): v kontaktech („Tel. / WhatsApp“), na titulní straně i v zápatí každé strany. Lze vypnout v *Firma a vzhled → WhatsApp*.

### Změněno
- Záhlaví: „Ceny v Kč bez DPH“ (anglicky „Prices in CZK excl. VAT“); datum platnosti a měna už nejsou tučně.

## [1.8.3] - 2026-12-08

### Opraveno
- Při výběru kategorií se v PDF zobrazí jen vybrané kategorie jako skupiny. Produkt z nevybrané podkategorie (např. Qvevri vína › Oranžová vína) se zařadí do nejbližší vybrané nadřazené kategorie (Qvevri vína) – nadpis „Oranžová vína“ se už neobjeví.

## [1.8.2] - 2026-12-08

### Změněno
- Řazení „Cena od nejnižší, značky pohromadě“: značky se řadí podle svého nejlevnějšího produktu (ne abecedně), uvnitř značky od nejlevnějšího. Např. pivo Kazbegi 30,50 Kč před Kayaki 34 Kč.

## [1.8.1] - 2026-12-08

### Přidáno
- Řazení „Značka, pak cena od nejnižší“: produkty stejné značky pohromadě (značky abecedně), uvnitř značky od nejlevnějšího.

## [1.8.0] - 2026-12-08

### Přidáno
- Řazení produktů podle ceny (od nejnižší / od nejvyšší, podle ceny bez DPH).
- Přednostní skupiny (★ v seznamu kategorií): produkt ve více kategoriích se zařadí do kategorie s ★. Výchozí ★ mají kategorie Qvevri/Kvevri, takže Qvevri vína jsou pohromadě a ne mezi červenými/bílými. Uloží se i do výchozího nastavení a šablon.

### Opraveno
- Každý produkt je v PDF jen jednou: překlady WPML se převádějí na originál a duplicity se odstraní. Při výběru kategorií se produkt zařadí jen do vybrané kategorie.

## [1.7.1] - 2026-12-08

### Změněno
- U objemu / hmotnosti v katalogu je popisek: „Objem: 0,75 l“, „Hmotnost: 545 g“ (anglicky Volume / Weight), i ve štítcích stylu Vintage.

## [1.7.0] - 2026-12-08

### Přidáno
- Export → **Uložit nastavení**: „Uložit jako výchozí“ uloží celý formulář (typ, styl, jazyk, měnu, sklad, vybrané kategorie a jejich pořadí, volby) bez exportu; příště se předvyplní.
- **Šablony exportu**: uložení pod názvem (např. „Ceník vína CZK“, „Katalog EN EUR“), načtení jedním klikem, smazání.

## [1.6.0] - 2026-12-07

### Přidáno
- Řazení kategorií při exportu: seznam kategorií v *Export → 3. Kategorie a jejich pořadí* jde přeskládat tažením (pořadí se pamatuje), tlačítko „Výchozí pořadí“.
- Výchozí pořadí: vína (červená, bílá, růžová, jantarová, Qvevri, dárková, ovocná), šumivá vína, pivo, čača, brandy, limonády, ostatní nealko, čaje, koření, omáčky a nakládané, sladkosti a med, dárky, ostatní (filtr `bombora_ple_category_rank_patterns`).
- Atributy produktu (Původ, Vinařská oblast, Odrůda hroznů, Zrání) v katalogu (s názvy, v Mřížce jen hodnoty) a v tabulce pod názvem. Volba „Atributy“ při exportu.

## [1.5.2] - 2026-12-07

### Změněno
- Štítek „Nejprodávanější“ už nepřekrývá fotku: je to malý štítek vedle značky (světle zlatý s hvězdičkou), stejně v katalogu, ve stylu Vintage i v tabulce.

## [1.5.1] - 2026-12-07

### Opraveno
- Export → Kategorie: zobrazovaly se jen kategorie s uloženým pořadím (často jen „Uncategorized“). Teď se zobrazí všechny, seřazené podle pořadí z WooCommerce a názvu.

## [1.5.0] - 2026-12-07

### Přidáno
- Štítek **Nejprodávanější** (text CS/EN nastavitelný): u fotky v katalogu, v tabulce u názvu. Výběr v *Data a ceny → Nejprodávanější produkty*: automaticky TOP N podle prodejů (total_sales), ručně vybrané, obojí, nebo vypnuto. Volba při exportu.
- *Firma a vzhled → Další řádky kontaktů* (CS/EN): libovolné řádky pod telefonem a e-mailem (např. výdej zboží, uzávěrka objednávek).

### Změněno
- Ikona Qvevri hned vedle barevné tečky (před názvem).

## [1.4.0] - 2026-12-07

### Přidáno
- Barevná tečka podle barvy vína (červené, bílé, růžové, jantarové) a ikona Qvevri u názvu ve všech stylech, s vysvětlivkami nahoře (jen pro barvy, které v exportu jsou). Zdroj: atribut „Barva vína“ / „Typ vína“, název, kategorie. Volba při exportu.
- *Data a ceny → Nezobrazovat v PDF*: vyloučení kategorií (vč. podkategorií) a jednotlivých produktů (vyhledávání WooCommerce) pro všechny exporty.
- Volba „Popis produktu“ při exportu katalogu (výchozí vypnuto).

### Změněno
- Styl Vintage přepracován do vlastní podoby: fotka v oblouku (motiv gruzínské architektury), odznak „Gruzie“ s vlajkou místo razítka, nadpis kategorie s ornamentem, parametry s tečkovanými linkami, štítky objemu a kartonu, **cena bez DPH a s DPH stejně velké vedle sebe** (s DPH zvýrazněná tmavě).
- Ve stylu Vintage se nezobrazuje parametr „Původ: Gruzie“, když je u fotky odznak Gruzie.

## [1.3.0] - 2026-12-07

### Změněno
- Vzhled podle webu GeoGastro.eu: písmo Manrope, tyrkysová / červená / tmavě modrá, zaoblené panely, karty, štítky a cenové boxy; „GeoGastro.eu“ dvoubarevně jako logo webu (i bez nahraného loga). Barvy lze změnit v *Firma a vzhled* (hlavní, doplňková, text).
- Česky exportovaný ceník je celý česky: měna „Kč“ (ve štítku i v záhlaví), razítko „Vyrobeno v Gruzii“ (v angličtině „Made in Georgia“).
- Parametry ve stylu Vintage: Vinařská oblast, Odrůda hroznů, Zrání, Původ (v tomto pořadí; filtr `bombora_ple_param_patterns`).

### Přidáno
- Počet v kartonu z atributu „Množství v balení“ (např. „6 lahví“ → 6 ks).

### Opraveno
- Objem s desetinnou čárkou z atributu („0,75 l“) se už nezkracuje na „0“.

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
