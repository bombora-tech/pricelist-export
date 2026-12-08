<?php
/**
 * Jazyky (WPML), texty PDF v CS/EN a formátování cen a dat.
 *
 * @package Bombora\PricelistExport
 */

namespace Bombora\PricelistExport;

defined( 'ABSPATH' ) || exit;

final class I18n {

	/**
	 * Aktivní jazyky webu: kód => název. Bez WPML jen jazyk webu.
	 *
	 * @return array<string,string>
	 */
	public static function languages(): array {
		$out   = array();
		$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
		if ( is_array( $langs ) && $langs ) {
			foreach ( $langs as $code => $l ) {
				$out[ (string) $code ] = isset( $l['translated_name'] ) ? (string) $l['translated_name'] : (string) $code;
			}
			return $out;
		}
		$code         = self::site_lang();
		$out[ $code ] = 'cs' === $code ? 'Čeština' : strtoupper( $code );
		return $out;
	}

	public static function default_lang(): string {
		$d = apply_filters( 'wpml_default_language', null );
		return $d ? (string) $d : self::site_lang();
	}

	public static function current_lang(): string {
		$c = apply_filters( 'wpml_current_language', null );
		return $c ? (string) $c : self::site_lang();
	}

	public static function has_wpml(): bool {
		return (bool) apply_filters( 'wpml_default_language', null );
	}

	private static function site_lang(): string {
		return strtolower( substr( get_locale(), 0, 2 ) );
	}

	/**
	 * Jazyk textů PDF: čeština pro „cs“, jinak angličtina.
	 */
	public static function text_lang( string $lang ): string {
		return 'cs' === $lang ? 'cs' : 'en';
	}

	/**
	 * @return array<string,string>
	 */
	public static function strings( string $lang ): array {
		$t = array(
			'cs' => array(
				'title_table'   => 'Velkoobchodní ceník',
				'title_catalog' => 'Velkoobchodní katalog',
				'valid_from'    => 'Platný od',
				'prices_in'     => 'Ceny v %s bez DPH',
				'brand'         => 'Značka',
				'name'          => 'Název / popis',
				'carton'        => 'Karton',
				'carton_long'   => 'V kartonu',
				'pcs'           => 'ks',
				'excl'          => 'Cena bez DPH',
				'incl'          => 'Cena s DPH',
				'excl_s'        => 'bez DPH',
				'incl_s'        => 's DPH',
				'per_carton'    => 'Karton bez DPH',
				'vat'           => 'DPH',
				'sku'           => 'Kód',
				'size'          => 'Objem / hm.',
				'volume'        => 'Objem',
				'carton_unit'   => 'karton',
				'georgia'       => 'Gruzie',
				'wine_red'      => 'červené víno',
				'wine_white'    => 'bílé víno',
				'wine_rose'     => 'růžové víno',
				'wine_orange'   => 'jantarové víno',
				'qvevri'        => 'víno z Qvevri',
				'weight'        => 'Hmotnost',
				'ean'           => 'EAN',
				'out_of_stock'  => 'Není skladem',
				'ico'           => 'IČO',
				'dic'           => 'DIČ',
				'phone'         => 'Tel.',
				'phone_wa'      => 'Tel. / WhatsApp',
				'email'         => 'E-mail',
				'web'           => 'Web',
				'bank'          => 'Bankovní spojení',
				'contact'       => 'Kontakt',
				'order_online'  => 'Objednávky online',
				'page'          => 'Strana {PAGE_NUM} z {PAGE_COUNT}',
				'per_piece'     => 'Ceny za 1 ks',
				'other'         => 'Ostatní',
				'products'      => 'produktů: %d',
				'empty'         => 'Výběru neodpovídají žádné produkty.',
			),
			'en' => array(
				'title_table'   => 'Wholesale Price List',
				'title_catalog' => 'Wholesale Catalogue',
				'valid_from'    => 'Valid from',
				'prices_in'     => 'Prices in %s excl. VAT',
				'brand'         => 'Brand',
				'name'          => 'Product / description',
				'carton'        => 'Carton',
				'carton_long'   => 'Per carton',
				'pcs'           => 'pcs',
				'excl'          => 'Price excl. VAT',
				'incl'          => 'Price incl. VAT',
				'excl_s'        => 'excl. VAT',
				'incl_s'        => 'incl. VAT',
				'per_carton'    => 'Carton excl. VAT',
				'vat'           => 'VAT',
				'sku'           => 'Code',
				'size'          => 'Size',
				'volume'        => 'Volume',
				'carton_unit'   => 'carton',
				'georgia'       => 'Georgia',
				'wine_red'      => 'red wine',
				'wine_white'    => 'white wine',
				'wine_rose'     => 'rosé wine',
				'wine_orange'   => 'amber wine',
				'qvevri'        => 'Qvevri wine',
				'weight'        => 'Weight',
				'ean'           => 'EAN',
				'out_of_stock'  => 'Out of stock',
				'ico'           => 'Company ID',
				'dic'           => 'VAT ID',
				'phone'         => 'Phone',
				'phone_wa'      => 'Phone / WhatsApp',
				'email'         => 'E-mail',
				'web'           => 'Web',
				'bank'          => 'Bank account',
				'contact'       => 'Contact',
				'order_online'  => 'Order online',
				'page'          => 'Page {PAGE_NUM} of {PAGE_COUNT}',
				'per_piece'     => 'Prices per piece',
				'other'         => 'Other',
				'products'      => 'products: %d',
				'empty'         => 'No products match the selection.',
			),
		);
		$l = self::text_lang( $lang );
		return (array) apply_filters( 'bombora_ple_strings', $t[ $l ], $l );
	}

	/**
	 * Cena: „1 234,00 Kč“, „12,50 €“ (CS); „CZK 1,234.00“, „€12.50“ (EN).
	 */
	public static function money( float $v, string $currency, string $lang ): string {
		$cs  = 'cs' === self::text_lang( $lang );
		$num = $cs ? number_format( $v, 2, ',', "\u{00A0}" ) : number_format( $v, 2, '.', ',' );
		if ( 'EUR' === $currency ) {
			return $cs ? $num . "\u{00A0}€" : '€' . $num;
		}
		return $cs ? $num . "\u{00A0}Kč" : 'CZK' . "\u{00A0}" . $num;
	}

	/** Číslo bez měny: „1 234,00“ (CS) / „1,234.00“ (EN). */
	public static function number( float $v, string $lang ): string {
		return 'cs' === self::text_lang( $lang ) ? number_format( $v, 2, ',', "\u{00A0}" ) : number_format( $v, 2, '.', ',' );
	}

	public static function date( string $ymd, string $lang ): string {
		$ts = strtotime( $ymd . ' 12:00:00' );
		if ( ! $ts ) {
			return $ymd;
		}
		return 'cs' === self::text_lang( $lang ) ? gmdate( 'j. n. Y', $ts ) : gmdate( 'j F Y', $ts );
	}

	public static function percent( float $rate, string $lang ): string {
		$s = rtrim( rtrim( number_format( $rate, 2, '.', '' ), '0' ), '.' );
		return ( 'cs' === self::text_lang( $lang ) ? str_replace( '.', ',', $s ) . "\u{00A0}%" : $s . '%' );
	}
}
