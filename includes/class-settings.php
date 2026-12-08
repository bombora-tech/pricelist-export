<?php
/**
 * Nastavení pluginu (firma, data, vzhled) a výchozí volby exportu.
 *
 * @package Bombora\PricelistExport
 */

namespace Bombora\PricelistExport;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPT       = 'bombora_ple_settings';
	public const USER_META = 'bombora_ple_last_export';
	public const SAVED_OPT = 'bombora_ple_export_saved';
	public const PRESETS   = 'bombora_ple_presets';

	/**
	 * Pojmenované šablony exportu: slug => [name, opt].
	 *
	 * @return array<string,array{name:string,opt:array<string,mixed>}>
	 */
	public static function presets(): array {
		$p = get_option( self::PRESETS, array() );
		return is_array( $p ) ? $p : array();
	}

	/**
	 * @param array<string,mixed> $opt Volby exportu.
	 */
	public static function save_preset( string $name, array $opt ): string {
		$all          = self::presets();
		$slug         = sanitize_title( $name );
		$slug         = '' !== $slug ? $slug : 'sablona-' . time();
		$all[ $slug ] = array(
			'name' => $name,
			'opt'  => $opt,
		);
		update_option( self::PRESETS, $all, false );
		return $slug;
	}

	public static function delete_preset( string $slug ): void {
		$all = self::presets();
		unset( $all[ $slug ] );
		update_option( self::PRESETS, $all, false );
	}

	/**
	 * Volby pro formulář: šablona z URL → poslední volby uživatele → uložené výchozí webu → výchozí.
	 *
	 * @return array<string,mixed>
	 */
	public static function form_options( string $preset = '' ): array {
		$o = null;
		if ( '' !== $preset ) {
			$all = self::presets();
			$o   = $all[ $preset ]['opt'] ?? null;
		}
		if ( ! is_array( $o ) ) {
			$o = get_user_meta( get_current_user_id(), self::USER_META, true );
		}
		if ( ! is_array( $o ) || ! $o ) {
			$o = get_option( self::SAVED_OPT, array() );
		}
		return wp_parse_args( is_array( $o ) ? $o : array(), self::export_defaults() );
	}

	/**
	 * Výchozí hodnoty. Adresa a e-mail se předvyplní z nastavení WooCommerce, web z adresy webu.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$addr = array_filter(
			array(
				trim( get_option( 'woocommerce_store_address', '' ) . ' ' . get_option( 'woocommerce_store_address_2', '' ) ),
				trim( get_option( 'woocommerce_store_postcode', '' ) . ' ' . get_option( 'woocommerce_store_city', '' ) ),
			)
		);
		return array(
			// Firma.
			'logo_id'        => 0,
			'company'        => 'Bombora group s.r.o.',
			'address'        => implode( "\n", $addr ),
			'ico'            => '',
			'dic'            => '',
			'phone'          => '+420 773 00 47 48',
			'phone_wa'       => 1,       // Telefon v PDF jako odkaz na WhatsApp.
			'email'          => (string) get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ),
			'web'            => 'GeoGastro.eu',
			'contact_person' => 'Aleksandre Chačaturov',
			'bank_czk'       => '',
			'bank_eur'       => '',
			'extra_cs'       => '',      // Další řádky kontaktů (každý řádek zvlášť).
			'extra_en'       => '',
			'best_mode'      => 'auto',  // none | auto | manual | both.
			'best_count'     => 10,
			'best_prods'     => array(),
			'best_cs'        => 'Nejprodávanější',
			'best_en'        => 'Bestseller',
			'note_cs'        => 'Ceny jsou uvedeny za 1 ks. Objednávky v násobcích kartonu na webu %web%. Změna cen a dostupnosti vyhrazena.',
			'ship_cs'        => 'Doprava zdarma: po Praze od 5 000 Kč bez DPH, po celé ČR od 10 000 Kč bez DPH.',
			'ship_en'        => 'Free delivery: within Prague from CZK 5,000 excl. VAT, within the Czech Republic from CZK 10,000 excl. VAT.',
			'note_en'        => 'Prices are per piece. Order in multiples of a carton at %web%. Prices and availability subject to change.',
			// Vzhled.
			'accent'         => '#0b6e66', // Tyrkysová jako web GeoGastro.eu.
			'accent_text'    => '#ffffff',
			'accent2'        => '#c8102e', // Červená (koncovka webu, štítky).
			'ink'            => '#13232f', // Text a nadpisy.
			// Data.
			'carton_meta'    => '',
			'carton_cats'    => array(), // term_id => počet ks.
			'carton_rule'    => 1,       // Méně než celý karton skladem = není skladem.
			'brand_source'   => 'auto',
			'size_source'    => 'auto',  // auto | name | attr:<pa_…>.  // auto | tax:<taxonomie> | attr:<pa_…>.
			'strip_brand'    => 1,       // Odstranit značku ze začátku názvu.
			'eur_missing'    => 'convert', // convert | skip.
			'eur_rate'       => '',      // Ruční kurz CZK za 1 EUR (prázdné = z WCML).
			'hide_hidden'    => 1,       // Vynechat produkty se skrytou viditelností v katalogu.
			'exclude_cats'   => array(), // Kategorie, které se do PDF nikdy nedostanou (vč. podkategorií).
			'exclude_prods'  => array(), // Produkty, které se do PDF nikdy nedostanou.
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function get(): array {
		$s = get_option( self::OPT, array() );
		return wp_parse_args( is_array( $s ) ? $s : array(), self::defaults() );
	}

	/**
	 * @param mixed $in Vstup z formuláře.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $in ): array {
		$d   = self::defaults();
		$old = self::get();
		$in  = is_array( $in ) ? wp_unslash( $in ) : array();
		$out = $old;

		$tab = isset( $in['_tab'] ) ? sanitize_key( $in['_tab'] ) : 'company';

		if ( 'company' === $tab ) {
			$out['logo_id'] = isset( $in['logo_id'] ) ? absint( $in['logo_id'] ) : 0;
			foreach ( array( 'company', 'ico', 'dic', 'phone', 'web', 'contact_person', 'bank_czk', 'bank_eur' ) as $k ) {
				$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
			}
			$out['email']   = isset( $in['email'] ) ? sanitize_email( $in['email'] ) : '';
			$out['phone_wa'] = empty( $in['phone_wa'] ) ? 0 : 1;
			$out['address'] = isset( $in['address'] ) ? sanitize_textarea_field( $in['address'] ) : '';
			$out['note_cs'] = isset( $in['note_cs'] ) ? sanitize_textarea_field( $in['note_cs'] ) : '';
			$out['note_en'] = isset( $in['note_en'] ) ? sanitize_textarea_field( $in['note_en'] ) : '';
			$out['ship_cs'] = isset( $in['ship_cs'] ) ? sanitize_textarea_field( $in['ship_cs'] ) : '';
			$out['extra_cs'] = isset( $in['extra_cs'] ) ? sanitize_textarea_field( $in['extra_cs'] ) : '';
			$out['extra_en'] = isset( $in['extra_en'] ) ? sanitize_textarea_field( $in['extra_en'] ) : '';
			$out['ship_en'] = isset( $in['ship_en'] ) ? sanitize_textarea_field( $in['ship_en'] ) : '';
			foreach ( array( 'accent', 'accent_text', 'accent2', 'ink' ) as $k ) {
				$v         = isset( $in[ $k ] ) ? sanitize_hex_color( $in[ $k ] ) : '';
				$out[ $k ] = $v ? $v : $d[ $k ];
			}
		}

		if ( 'data' === $tab ) {
			$out['carton_meta'] = isset( $in['carton_meta'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $in['carton_meta'] ) : '';
			$cats               = array();
			if ( ! empty( $in['carton_cats'] ) && is_array( $in['carton_cats'] ) ) {
				foreach ( $in['carton_cats'] as $tid => $n ) {
					$n = absint( $n );
					if ( $n > 0 ) {
						$cats[ absint( $tid ) ] = $n;
					}
				}
			}
			$out['carton_cats']  = $cats;
			$out['carton_rule']  = empty( $in['carton_rule'] ) ? 0 : 1;
			$out['strip_brand']  = empty( $in['strip_brand'] ) ? 0 : 1;
			$out['hide_hidden']  = empty( $in['hide_hidden'] ) ? 0 : 1;
			$out['exclude_cats']  = ( isset( $in['exclude_cats'] ) && is_array( $in['exclude_cats'] ) ) ? array_values( array_filter( array_map( 'absint', $in['exclude_cats'] ) ) ) : array();
			$out['best_mode']  = ( isset( $in['best_mode'] ) && in_array( $in['best_mode'], array( 'none', 'auto', 'manual', 'both' ), true ) ) ? $in['best_mode'] : 'auto';
			$out['best_count'] = isset( $in['best_count'] ) ? min( 100, absint( $in['best_count'] ) ) : 10;
			$out['best_prods'] = ( isset( $in['best_prods'] ) && is_array( $in['best_prods'] ) ) ? array_values( array_filter( array_map( 'absint', $in['best_prods'] ) ) ) : array();
			$out['best_cs']    = isset( $in['best_cs'] ) ? sanitize_text_field( $in['best_cs'] ) : $d['best_cs'];
			$out['best_en']    = isset( $in['best_en'] ) ? sanitize_text_field( $in['best_en'] ) : $d['best_en'];
			$out['exclude_prods'] = ( isset( $in['exclude_prods'] ) && is_array( $in['exclude_prods'] ) ) ? array_values( array_filter( array_map( 'absint', $in['exclude_prods'] ) ) ) : array();
			$bs                  = isset( $in['brand_source'] ) ? (string) $in['brand_source'] : 'auto';
			$out['brand_source'] = preg_match( '/^(auto|none|tax:[a-z0-9_\-]+|attr:[a-z0-9_\-]+)$/', $bs ) ? $bs : 'auto';
			$ss                  = isset( $in['size_source'] ) ? (string) $in['size_source'] : 'auto';
			$out['size_source']  = preg_match( '/^(auto|name|attr:[a-z0-9_\-]+)$/', $ss ) ? $ss : 'auto';
			$out['eur_missing']  = ( isset( $in['eur_missing'] ) && 'skip' === $in['eur_missing'] ) ? 'skip' : 'convert';
			$rate                = isset( $in['eur_rate'] ) ? str_replace( ',', '.', trim( (string) $in['eur_rate'] ) ) : '';
			$out['eur_rate']     = ( is_numeric( $rate ) && (float) $rate > 0 ) ? (string) (float) $rate : '';
		}

		return $out;
	}

	/**
	 * Výchozí volby exportu (formulář si pamatuje poslední volbu uživatele).
	 *
	 * @return array<string,mixed>
	 */
	public static function export_defaults(): array {
		return array(
			'type'       => 'table',   // table | catalog.
			'style'      => 'grid',    // grid | list | showcase.
			'lang'       => I18n::default_lang(),
			'currency'   => 'CZK',
			'stock'      => 'instock', // instock | all.
			'cats'       => array(),   // Prázdné = všechny.
			'group'      => 1,
			'sort'       => 'brand',   // brand | name | menu | price_asc | price_desc.
			'cat_prio'   => null,      // Kategorie s předností (null = výchozí Qvevri).
			'col_sku'    => 0,
			'col_size'   => 1,
			'col_ean'    => 0,
			'col_vat'    => 0,
			'col_carton' => 0,
			'cover'      => 1,
			'cat_break'  => 0,
			'stamp'      => 1,
			'show_desc'  => 0,
			'wine_marks' => 1,
			'bestseller' => 1,
			'show_params'=> 1,
			'cat_order'  => array(),
			'valid_from' => wp_date( 'Y-m-d' ),
		);
	}

	/**
	 * Očištění voleb exportu z požadavku.
	 *
	 * @param array<string,mixed> $in Vstup.
	 * @return array<string,mixed>
	 */
	public static function sanitize_export( array $in ): array {
		$d   = self::export_defaults();
		$out = array();

		$out['type']     = ( isset( $in['type'] ) && 'catalog' === $in['type'] ) ? 'catalog' : 'table';
		$out['style']    = ( isset( $in['style'] ) && in_array( $in['style'], array( 'grid', 'list', 'showcase', 'vintage' ), true ) ) ? $in['style'] : $d['style'];
		$langs           = array_keys( I18n::languages() );
		$out['lang']     = ( isset( $in['lang'] ) && in_array( $in['lang'], $langs, true ) ) ? $in['lang'] : $d['lang'];
		$out['currency'] = ( isset( $in['currency'] ) && 'EUR' === $in['currency'] ) ? 'EUR' : 'CZK';
		$out['stock']    = ( isset( $in['stock'] ) && 'all' === $in['stock'] ) ? 'all' : 'instock';
		$out['cats']     = ( isset( $in['cats'] ) && is_array( $in['cats'] ) ) ? array_values( array_filter( array_map( 'absint', $in['cats'] ) ) ) : array();
		$out['cat_prio']  = ! empty( $in['cat_prio_set'] ) ? array_values( array_filter( array_map( 'absint', (array) ( $in['cat_prio'] ?? array() ) ) ) ) : null;
		$out['cat_order'] = ( isset( $in['cat_order'] ) && is_array( $in['cat_order'] ) ) ? array_values( array_filter( array_map( 'absint', $in['cat_order'] ) ) ) : array();
		$out['sort']     = ( isset( $in['sort'] ) && in_array( $in['sort'], array( 'brand', 'brand_price', 'name', 'menu', 'price_asc', 'price_desc' ), true ) ) ? $in['sort'] : $d['sort'];
		foreach ( array( 'group', 'col_size', 'col_sku', 'col_ean', 'col_vat', 'col_carton', 'cover', 'cat_break', 'stamp', 'show_desc', 'wine_marks', 'bestseller', 'show_params' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		$date              = isset( $in['valid_from'] ) ? (string) $in['valid_from'] : '';
		$out['valid_from'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : $d['valid_from'];
		return $out;
	}
}
