<?php
/**
 * Sběr produktů pro export: výběr (sklad, kategorie, viditelnost), překlady (WPML),
 * ceny v CZK/EUR bez a s DPH (WCML pevné ceny), počet v kartonu, značka, EAN, obrázek.
 *
 * @package Bombora\PricelistExport
 */

namespace Bombora\PricelistExport;

defined( 'ABSPATH' ) || exit;

final class Data {

	/** Známé meta klíče s počtem kusů v kartonu / krokem množství (pořadí = priorita). */
	private const CARTON_KEYS = array(
		'_bombora_carton',
		'_zg_carton',
		'_zgb_carton',
		'_carton_qty',
		'carton_qty',
		'_pocet_v_kartonu',
		'pocet_v_kartonu',
		'ks_v_kartonu',
		'karton',
		'_alg_wc_pq_step',
		'_wpify_quantity_step',
		'woopq_step',
		'_woopq_step',
		'group_of_quantity',
		'_wc_min_max_group_of',
		'_qty_step',
		'_quantity_step',
		'product_step',
		'_step',
	);

	/** Známé meta klíče EAN. */
	private const EAN_KEYS = array( '_global_unique_id', '_ean', 'ean', '_wpify_ean', '_alg_ean', '_wpm_gtin_code', 'hwp_product_gtin', '_gtin' );

	/** @var array<string,mixed> */
	private $opt;

	/** @var array<string,mixed> */
	private $s;

	/** @var array<int,int> */
	private $carton_cache = array();

	/** @var array<string,int> Diagnostika: odkud se vzal počet v kartonu. */
	public $carton_sources = array();

	/**
	 * @param array<string,mixed> $opt Volby exportu (Settings::sanitize_export).
	 */
	public function __construct( array $opt ) {
		$this->opt = $opt;
		$this->s   = Settings::get();
	}

	/**
	 * Skupiny produktů pro šablonu.
	 *
	 * @return array<int,array{name:string,items:array<int,array<string,mixed>>}>
	 */
	public function groups(): array {
		$items = $this->mark_best( $this->items() );

		if ( empty( $this->opt['group'] ) ) {
			$this->sort( $items );
			return $items ? array( array( 'name' => '', 'items' => $items ) ) : array();
		}

		$groups = array();
		foreach ( $items as $it ) {
			$k = $it['cat_order'] . '|' . $it['cat_name'];
			if ( ! isset( $groups[ $k ] ) ) {
				$groups[ $k ] = array(
					'name'  => $it['cat_name'],
					'order' => $it['cat_order'],
					'items' => array(),
				);
			}
			$groups[ $k ]['items'][] = $it;
		}
		uasort(
			$groups,
			static function ( $a, $b ) {
				return array( $a['order'], self::collate( $a['name'] ) ) <=> array( $b['order'], self::collate( $b['name'] ) );
			}
		);
		$out = array();
		foreach ( $groups as $g ) {
			$this->sort( $g['items'] );
			$out[] = array(
				'name'  => $g['name'],
				'items' => $g['items'],
			);
		}
		return $out;
	}

	/**
	 * Označení nejprodávanějších: ručně vybrané a/nebo TOP N podle prodejů (total_sales).
	 *
	 * @param array<int,array<string,mixed>> $items Položky.
	 * @return array<int,array<string,mixed>>
	 */
	private function mark_best( array $items ): array {
		$mode   = (string) $this->s['best_mode'];
		$manual = array_map( 'intval', (array) $this->s['best_prods'] );
		$best   = array();
		if ( in_array( $mode, array( 'manual', 'both' ), true ) ) {
			$best = array_flip( $manual );
		}
		if ( in_array( $mode, array( 'auto', 'both' ), true ) && (int) $this->s['best_count'] > 0 ) {
			$sales = array();
			foreach ( $items as $it ) {
				$n = (int) $it['sales'];
				if ( $n > 0 ) {
					$sales[ $it['id'] ] = $n;
				}
			}
			arsort( $sales );
			foreach ( array_slice( array_keys( $sales ), 0, (int) $this->s['best_count'] ) as $id ) {
				$best[ $id ] = true;
			}
		}
		foreach ( $items as &$it ) {
			$it['best'] = isset( $best[ $it['id'] ] ) || isset( $best[ $it['parent'] ] );
		}
		unset( $it );
		return $items;
	}

	/**
	 * @param array<int,array<string,mixed>> $items Položky (odkazem).
	 */
	private function sort( array &$items ): void {
		$mode = $this->opt['sort'];
		// Nejnižší cena každé značky (pro řazení „značka, pak cena“).
		$min = array();
		foreach ( $items as $it ) {
			$k         = self::collate( '' !== $it['brand'] ? $it['brand'] : $it['title'] );
			$min[ $k ] = isset( $min[ $k ] ) ? min( $min[ $k ], (float) $it['excl'] ) : (float) $it['excl'];
		}
		usort(
			$items,
			static function ( $a, $b ) use ( $mode, $min ) {
				if ( 'brand_price' === $mode ) {
					// Značky podle svého nejlevnějšího produktu, produkty značky pohromadě.
					$ka = self::collate( '' !== $a['brand'] ? $a['brand'] : $a['title'] );
					$kb = self::collate( '' !== $b['brand'] ? $b['brand'] : $b['title'] );
					if ( $ka !== $kb ) {
						$c = $min[ $ka ] <=> $min[ $kb ];
						return 0 !== $c ? $c : strnatcmp( $ka, $kb );
					}
					$c = $a['excl'] <=> $b['excl'];
					return 0 !== $c ? $c : strnatcmp( self::collate( $a['name'] ), self::collate( $b['name'] ) );
				}
				if ( 'price_asc' === $mode || 'price_desc' === $mode ) {
					$c = $a['excl'] <=> $b['excl'];
					if ( 0 !== $c ) {
						return 'price_desc' === $mode ? -$c : $c;
					}
					return strnatcmp( self::collate( $a['title'] ), self::collate( $b['title'] ) );
				}
				if ( 'menu' === $mode && $a['menu_order'] !== $b['menu_order'] ) {
					return $a['menu_order'] <=> $b['menu_order'];
				}
				if ( 'brand' === $mode ) {
					$ea = '' === $a['brand'];
					$eb = '' === $b['brand'];
					if ( $ea !== $eb ) {
						return $ea ? 1 : -1;
					}
					$c = strnatcmp( self::collate( $a['brand'] ), self::collate( $b['brand'] ) );
					if ( 0 !== $c ) {
						return $c;
					}
					return strnatcmp( self::collate( $a['name'] ), self::collate( $b['name'] ) );
				}
				return strnatcmp( self::collate( $a['title'] ), self::collate( $b['title'] ) );
			}
		);
	}

	/** Řazení bez ohledu na diakritiku a velikost písmen. */
	private static function collate( string $s ): string {
		return strtolower( remove_accents( $s ) );
	}

	/**
	 * Všechny exportované položky (jednoduché produkty a varianty).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function items(): array {
		$ids   = $this->query_ids();
		$items = array();
		$seen  = array();
		foreach ( $ids as $id ) {
			// Každý produkt jen jednou: překlady (WPML) se převedou na originál ve výchozím jazyce.
			if ( I18n::has_wpml() ) {
				$orig = (int) apply_filters( 'wpml_object_id', $id, 'product', true, I18n::default_lang() );
				$id   = $orig ? $orig : $id;
			}
			if ( isset( $seen[ $id ] ) ) {
				continue;
			}
			$seen[ $id ] = true;
			$product     = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			if ( ! empty( $this->s['hide_hidden'] ) && 'hidden' === $product->get_catalog_visibility() ) {
				continue;
			}
			if ( $this->excluded( $product ) ) {
				continue;
			}
			if ( $product->is_type( 'variable' ) ) {
				foreach ( $product->get_children() as $cid ) {
					$v = wc_get_product( $cid );
					if ( $v && $v->exists() && 'publish' === $v->get_status() ) {
						$row = $this->row( $v, $product );
						if ( $row ) {
							$items[] = $row;
						}
					}
				}
				continue;
			}
			if ( ! in_array( $product->get_type(), (array) apply_filters( 'bombora_ple_product_types', array( 'simple', 'woosb', 'bundle' ) ), true ) ) {
				continue;
			}
			$row = $this->row( $product, null );
			if ( $row ) {
				$items[] = $row;
			}
		}
		$uniq = array();
		foreach ( $items as $row ) {
			$uniq[ (int) $row['id'] ] = $row;
		}
		return (array) apply_filters( 'bombora_ple_items', array_values( $uniq ), $this->opt );
	}

	/** @var int[]|null Vyloučené kategorie včetně podkategorií. */
	private $ex_cats = null;

	/**
	 * Vyloučený produkt (nastavení „Nezobrazovat v PDF“): přímo, nebo kvůli kategorii.
	 */
	private function excluded( \WC_Product $p ): bool {
		$id = $p->get_id();
		if ( in_array( $id, array_map( 'intval', (array) $this->s['exclude_prods'] ), true ) ) {
			return true;
		}
		if ( null === $this->ex_cats ) {
			$this->ex_cats = array();
			foreach ( (array) $this->s['exclude_cats'] as $tid ) {
				$tid             = (int) $tid;
				$this->ex_cats[] = $tid;
				$children        = get_term_children( $tid, 'product_cat' );
				if ( is_array( $children ) ) {
					$this->ex_cats = array_merge( $this->ex_cats, array_map( 'intval', $children ) );
				}
			}
		}
		if ( ! $this->ex_cats ) {
			return false;
		}
		return (bool) array_intersect( $this->ex_cats, array_map( 'intval', wc_get_product_term_ids( $id, 'product_cat' ) ) );
	}

	/**
	 * ID produktů ve výchozím jazyce (WPML).
	 *
	 * @return int[]
	 */
	private function query_ids(): array {
		$switched = false;
		if ( I18n::has_wpml() ) {
			$prev = I18n::current_lang();
			do_action( 'wpml_switch_language', I18n::default_lang() );
			$switched = true;
		}

		$args = array(
			'post_type'        => 'product',
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'orderby'          => 'menu_order title',
			'order'            => 'ASC',
			'suppress_filters' => false,
			'no_found_rows'    => true,
		);
		if ( ! empty( $this->opt['cats'] ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy'         => 'product_cat',
					'field'            => 'term_id',
					'terms'            => $this->opt['cats'],
					'include_children' => true,
				),
			);
		}
		$ids = get_posts( $args );

		if ( $switched ) {
			do_action( 'wpml_switch_language', $prev );
		}
		return array_map( 'intval', $ids );
	}

	/**
	 * Jedna položka exportu, nebo null (mimo výběr).
	 *
	 * @param \WC_Product      $p      Produkt nebo varianta (výchozí jazyk).
	 * @param \WC_Product|null $parent Rodič varianty.
	 * @return array<string,mixed>|null
	 */
	private function row( \WC_Product $p, ?\WC_Product $parent ): ?array {
		$base   = $parent ? $parent : $p;
		$carton = $this->carton( $p, $base );

		$in_stock = $p->is_in_stock();
		if ( $in_stock && ! empty( $this->s['carton_rule'] ) && $carton > 1 && $p->managing_stock() && ! $p->backorders_allowed() ) {
			$in_stock = (int) $p->get_stock_quantity() >= $carton;
		}
		if ( 'instock' === $this->opt['stock'] && ! $in_stock ) {
			return null;
		}

		$price = $this->prices( $p );
		if ( null === $price ) {
			return null;
		}

		$lang  = $this->opt['lang'];
		$tr_id = $this->translated_id( $p->get_id(), $p->is_type( 'variation' ) ? 'product_variation' : 'product', $lang );
		$trp   = ( $tr_id && $tr_id !== $p->get_id() ) ? wc_get_product( $tr_id ) : $p;
		if ( ! $trp ) {
			$trp = $p;
		}
		$tr_base = $parent ? ( wc_get_product( $this->translated_id( $parent->get_id(), 'product', $lang ) ) ?: $parent ) : $trp;

		$title = wp_strip_all_tags( $trp->get_name() );
		list( $short, $size ) = self::split_size( $title );
		$attr_size            = $this->size_attr( $trp );
		if ( '' !== $attr_size ) {
			$size = $attr_size; // Atribut má přednost před údajem v názvu.
		}
		if ( ! empty( $this->opt['col_size'] ) && '' !== $size ) {
			$title = $short;
		}
		$brand = $this->brand( $base, $lang );
		// „MARANI“ z atributu → „Marani“, když tak značka začíná název produktu.
		if ( '' !== $brand && 0 === mb_stripos( $title, $brand ) ) {
			$brand = mb_substr( $title, 0, mb_strlen( $brand ) );
		}
		$name  = $title;
		if ( ! empty( $this->s['strip_brand'] ) && '' !== $brand ) {
			$name = self::strip_prefix( $title, $brand );
		}

		$desc = $trp->get_short_description();
		if ( '' === trim( wp_strip_all_tags( (string) $desc ) ) ) {
			$desc = $tr_base->get_short_description();
		}
		if ( '' === trim( wp_strip_all_tags( (string) $desc ) ) ) {
			$desc = $tr_base->get_description();
		}
		$desc = self::plain( (string) $desc );

		list( $cat_name, $cat_order, $cat_id ) = $this->category( $base, $lang );

		$img_id = (int) $p->get_image_id();
		if ( ! $img_id && $parent ) {
			$img_id = (int) $parent->get_image_id();
		}

		return array(
			'id'         => $p->get_id(),
			'parent'     => $parent ? $parent->get_id() : 0,
			'sales'      => (int) $base->get_total_sales( 'edit' ),
			'best'       => false,
			'title'      => $title,
			'name'       => $name,
			'brand'      => $brand,
			'desc'       => $desc,
			'size'       => $size,
			'params'     => $this->params( $trp, $parent ? $tr_base : null ),
			'georgia'    => $this->is_georgian( $trp, $desc ),
			'wine'       => $this->wine_color( $base, $p->get_name() ),
			'qvevri'     => $this->is_qvevri( $base, $p->get_name() ),
			'sku'        => (string) $p->get_sku(),
			'ean'        => $this->ean( $p, $base ),
			'carton'     => $carton,
			'excl'       => $price['excl'],
			'incl'       => $price['incl'],
			'vat'        => $price['vat'],
			'in_stock'   => $in_stock,
			'image_id'   => $img_id,
			'cat_name'   => $cat_name,
			'cat_order'  => $cat_order,
			'cat_id'     => $cat_id,
			'menu_order' => (int) $base->get_menu_order(),
		);
	}

	/**
	 * ID překladu (nebo originálu, když překlad chybí).
	 */
	private function translated_id( int $id, string $type, string $lang ): int {
		if ( ! I18n::has_wpml() ) {
			return $id;
		}
		$t = apply_filters( 'wpml_object_id', $id, $type, true, $lang );
		return $t ? (int) $t : $id;
	}

	/**
	 * Ceny za 1 ks v měně exportu: bez DPH, s DPH a sazba DPH (%).
	 *
	 * @return array{excl:float,incl:float,vat:float}|null
	 */
	private function prices( \WC_Product $p ): ?array {
		$raw = (string) $p->get_price( 'edit' );
		if ( 'EUR' === $this->opt['currency'] ) {
			$raw = $this->eur_price( $p, $raw );
		}
		if ( '' === $raw || ! is_numeric( $raw ) ) {
			return null;
		}
		$price = (float) $raw;

		$rate = 0.0;
		if ( wc_tax_enabled() && $p->is_taxable() ) {
			$rates = \WC_Tax::get_base_tax_rates( $p->get_tax_class( 'unfiltered' ) );
			foreach ( $rates as $r ) {
				$rate += (float) $r['rate'];
			}
			if ( wc_prices_include_tax() ) {
				$tax  = array_sum( \WC_Tax::calc_tax( $price, $rates, true ) );
				$incl = $price;
				$excl = $price - $tax;
			} else {
				$tax  = array_sum( \WC_Tax::calc_tax( $price, $rates, false ) );
				$excl = $price;
				$incl = $price + $tax;
			}
		} else {
			$excl = $price;
			$incl = $price;
		}
		$dec = 'EUR' === $this->opt['currency'] ? 2 : max( 0, wc_get_price_decimals() );
		return array(
			'excl' => round( $excl, $dec ),
			'incl' => round( $incl, $dec ),
			'vat'  => $rate,
		);
	}

	/**
	 * Cena v EUR: pevná cena WCML (_price_EUR), jinak přepočet kurzem (nebo vynechat).
	 */
	private function eur_price( \WC_Product $p, string $czk ): string {
		$id     = $p->get_id();
		$custom = (string) get_post_meta( $id, '_wcml_custom_prices_status', true );
		if ( '1' === $custom ) {
			$v = (string) get_post_meta( $id, '_price_EUR', true );
			if ( '' !== $v && is_numeric( $v ) ) {
				return $v;
			}
			// _price_EUR chybí: platná akční cena má přednost před běžnou.
			$sale = (string) get_post_meta( $id, '_sale_price_EUR', true );
			$reg  = (string) get_post_meta( $id, '_regular_price_EUR', true );
			if ( '' !== $sale && is_numeric( $sale ) && $p->is_on_sale( 'edit' ) ) {
				return $sale;
			}
			if ( '' !== $reg && is_numeric( $reg ) ) {
				return $reg;
			}
		}
		$v = apply_filters( 'bombora_ple_eur_price', null, $p, $czk );
		if ( null !== $v ) {
			return (string) $v;
		}
		if ( 'skip' === $this->s['eur_missing'] || '' === $czk || ! is_numeric( $czk ) ) {
			return '';
		}
		$rate = self::eur_rate();
		return $rate > 0 ? (string) ( (float) $czk / $rate ) : '';
	}

	/**
	 * Kurz CZK za 1 EUR: ruční z nastavení, jinak z WCML (rate = EUR za 1 CZK).
	 */
	public static function eur_rate(): float {
		$s = Settings::get();
		if ( '' !== (string) $s['eur_rate'] ) {
			return (float) $s['eur_rate'];
		}
		$w = get_option( '_wcml_settings' );
		if ( is_array( $w ) && ! empty( $w['currency_options']['EUR']['rate'] ) ) {
			$r = (float) $w['currency_options']['EUR']['rate'];
			return $r > 0 ? 1 / $r : 0.0;
		}
		return 0.0;
	}

	/**
	 * Počet kusů v kartonu: meta z nastavení → krok množství (filtr WooCommerce) →
	 * známé meta klíče → výchozí počet podle kategorie → 0 (neznámo).
	 */
	public function carton( \WC_Product $p, \WC_Product $base ): int {
		$id = $p->get_id();
		if ( isset( $this->carton_cache[ $id ] ) ) {
			return $this->carton_cache[ $id ];
		}
		$n   = 0;
		$src = '';
		$ids = array_unique( array( $id, $base->get_id() ) );

		$custom = (string) $this->s['carton_meta'];
		if ( '' !== $custom ) {
			foreach ( $ids as $pid ) {
				$n = absint( get_post_meta( $pid, $custom, true ) );
				if ( $n > 0 ) {
					$src = 'meta:' . $custom;
					break;
				}
			}
		}

		if ( $n < 1 ) {
			$args = apply_filters(
				'woocommerce_quantity_input_args',
				array(
					'input_value' => 1,
					'min_value'   => 1,
					'max_value'   => -1,
					'step'        => 1,
				),
				$p
			);
			$step = isset( $args['step'] ) ? absint( $args['step'] ) : 1;
			if ( $step > 1 ) {
				$n   = $step;
				$src = 'quantity_step';
			}
		}

		// Atribut „Množství v balení: 6 lahví“ (počet kusů v kartonu).
		if ( $n < 1 ) {
			foreach ( array( $p, $base ) as $prod ) {
				foreach ( $prod->get_attributes() as $key => $attr ) {
					$label = $attr instanceof \WC_Product_Attribute && $attr->is_taxonomy() ? wc_attribute_label( $attr->get_name() ) : (string) $key;
					if ( preg_match( '/mnozstvi.?v.?baleni|v.?kartonu|karton|carton|pack.?size|units.?per/i', remove_accents( $key . ' ' . $label ) ) ) {
						if ( preg_match( '/(\d+)/', (string) $prod->get_attribute( $key ), $m ) && (int) $m[1] > 0 ) {
							$n   = (int) $m[1];
							$src = 'attr:' . $key;
							break 2;
						}
					}
				}
			}
		}

		if ( $n < 1 ) {
			foreach ( self::CARTON_KEYS as $k ) {
				foreach ( $ids as $pid ) {
					$v = absint( get_post_meta( $pid, $k, true ) );
					if ( $v > 1 ) {
						$n   = $v;
						$src = 'meta:' . $k;
						break 2;
					}
				}
			}
		}

		if ( $n < 1 && ! empty( $this->s['carton_cats'] ) ) {
			$terms = wc_get_product_term_ids( $base->get_id(), 'product_cat' );
			// Nejhlubší kategorie má přednost.
			$best = 0;
			$dep  = -1;
			foreach ( $terms as $tid ) {
				$d = count( get_ancestors( $tid, 'product_cat', 'taxonomy' ) );
				foreach ( array_merge( array( $tid ), get_ancestors( $tid, 'product_cat', 'taxonomy' ) ) as $i => $t ) {
					if ( ! empty( $this->s['carton_cats'][ $t ] ) && ( $d - $i ) > $dep ) {
						$best = (int) $this->s['carton_cats'][ $t ];
						$dep  = $d - $i;
					}
				}
			}
			if ( $best > 0 ) {
				$n   = $best;
				$src = 'category';
			}
		}

		$n = (int) apply_filters( 'bombora_ple_carton_qty', $n, $p );
		if ( $n < 1 ) {
			$src = 'unknown';
		}
		$this->carton_sources[ $src ] = ( $this->carton_sources[ $src ] ?? 0 ) + 1;
		$this->carton_cache[ $id ]    = max( 0, $n );
		return $this->carton_cache[ $id ];
	}

	/**
	 * Značka: taxonomie značek WooCommerce (product_brand) / Perfect Brands / atribut „Značka/Výrobce“.
	 */
	private function brand( \WC_Product $p, string $lang ): string {
		$src = (string) $this->s['brand_source'];
		if ( 'none' === $src ) {
			return '';
		}
		$taxes = array();
		$attrs = array();
		if ( 0 === strpos( $src, 'tax:' ) ) {
			$taxes[] = substr( $src, 4 );
		} elseif ( 0 === strpos( $src, 'attr:' ) ) {
			$attrs[] = substr( $src, 5 );
		} else {
			$taxes = array( 'product_brand', 'pwb-brand', 'yith_product_brand', 'brand' );
			$attrs = array( 'pa_znacka', 'pa_brand', 'pa_vyrobce', 'pa_producer', 'pa_vinarstvi', 'znacka', 'brand', 'vyrobce' );
		}

		foreach ( $taxes as $tax ) {
			if ( ! taxonomy_exists( $tax ) ) {
				continue;
			}
			$name = $this->term_name( $p->get_id(), $tax, $lang );
			if ( '' !== $name ) {
				return $name;
			}
		}
		foreach ( $attrs as $a ) {
			if ( taxonomy_exists( $a ) ) {
				$name = $this->term_name( $p->get_id(), $a, $lang );
				if ( '' !== $name ) {
					return $name;
				}
			}
			$v = trim( (string) $p->get_attribute( $a ) );
			if ( '' !== $v ) {
				return html_entity_decode( trim( explode( ', ', $v )[0] ), ENT_QUOTES, 'UTF-8' );
			}
		}
		return (string) apply_filters( 'bombora_ple_brand', '', $p );
	}

	/** Název prvního termínu taxonomie v jazyce exportu. */
	private function term_name( int $pid, string $tax, string $lang ): string {
		$terms = get_the_terms( $pid, $tax );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		$t = $terms[0];
		if ( I18n::has_wpml() ) {
			$tid = apply_filters( 'wpml_object_id', $t->term_id, $tax, true, $lang );
			if ( $tid && (int) $tid !== (int) $t->term_id ) {
				$tt = get_term( (int) $tid, $tax );
				if ( $tt && ! is_wp_error( $tt ) ) {
					$t = $tt;
				}
			}
		}
		return html_entity_decode( (string) $t->name, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Kategorie pro seskupení: primární (Rank Math / Yoast), jinak nejhlubší přiřazená.
	 *
	 * @return array{0:string,1:int}
	 */
	private function category( \WC_Product $p, string $lang ): array {
		$primary = $this->pick_category( $p );
		if ( ! $primary ) {
			return array( I18n::strings( $lang )['other'], PHP_INT_MAX, 0 );
		}
		$order = $this->cat_rank( $primary );
		$name  = '';
		if ( I18n::has_wpml() ) {
			$tid = apply_filters( 'wpml_object_id', $primary, 'product_cat', true, $lang );
			$t   = $tid ? get_term( (int) $tid, 'product_cat' ) : null;
			if ( $t && ! is_wp_error( $t ) ) {
				$name = $t->name;
			}
		}
		if ( '' === $name ) {
			$t    = get_term( $primary, 'product_cat' );
			$name = ( $t && ! is_wp_error( $t ) ) ? $t->name : '';
		}
		return array( html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' ), $order, $primary );
	}

	/** @var array<int,bool>|null Vybrané kategorie exportu včetně podkategorií. */
	private $allowed = null;

	/** @var int[]|null Kategorie s předností při seskupení. */
	private $prio = null;

	/**
	 * Do které skupiny produkt patří (každý produkt jen jednou):
	 * 1) jen z kategorií vybraných pro export (pokud nějaké jsou),
	 * 2) kategorie s předností (★, např. Qvevri vína) – nejdřív podle pořadí v seznamu,
	 * 3) hlavní kategorie z Rank Math / Yoast,
	 * 4) nejpodrobnější kategorie.
	 */
	private function pick_category( \WC_Product $p ): int {
		$pid     = $p->get_id();
		$default = (int) get_option( 'default_product_cat' );
		$ids     = array();
		foreach ( wc_get_product_term_ids( $pid, 'product_cat' ) as $tid ) {
			$t = get_term( $tid, 'product_cat' );
			if ( $t && ! is_wp_error( $t ) && 'uncategorized' !== $t->slug && $default !== (int) $tid ) {
				$ids[] = (int) $tid;
			}
		}
		if ( ! empty( $this->opt['cats'] ) ) {
			// Jen vybrané kategorie: produkt z nevybrané podkategorie (např. Qvevri › Oranžová vína)
			// se zařadí do nejbližší vybrané nadřazené kategorie (Qvevri vína).
			if ( null === $this->allowed ) {
				$this->allowed = array_fill_keys( array_map( 'intval', (array) $this->opt['cats'] ), true );
			}
			$cand = array();
			foreach ( $ids as $id ) {
				if ( isset( $this->allowed[ $id ] ) ) {
					$cand[ $id ] = true;
					continue;
				}
				foreach ( get_ancestors( $id, 'product_cat', 'taxonomy' ) as $anc ) {
					if ( isset( $this->allowed[ (int) $anc ] ) ) {
						$cand[ (int) $anc ] = true;
						break;
					}
				}
			}
			if ( $cand ) {
				$ids = array_keys( $cand );
			}
		}
		if ( ! $ids ) {
			return 0;
		}

		// Přednost (★).
		$prio = $this->prio_cats();
		$best = 0;
		$rank = PHP_INT_MAX;
		foreach ( $ids as $id ) {
			$hit = null;
			if ( in_array( $id, $prio, true ) ) {
				$hit = $id;
			} else {
				foreach ( get_ancestors( $id, 'product_cat', 'taxonomy' ) as $anc ) {
					if ( in_array( (int) $anc, $prio, true ) ) {
						$hit = $id; // Podkategorie kategorie s předností (např. Qvevri › Oranžová vína).
						break;
					}
				}
			}
			if ( null !== $hit && $this->cat_rank( $hit ) < $rank ) {
				$rank = $this->cat_rank( $hit );
				$best = $hit;
			}
		}
		if ( $best ) {
			return $best;
		}

		$primary = (int) get_post_meta( $pid, 'rank_math_primary_product_cat', true );
		if ( ! $primary ) {
			$primary = (int) get_post_meta( $pid, '_yoast_wpseo_primary_product_cat', true );
		}
		if ( $primary && in_array( $primary, $ids, true ) ) {
			return $primary;
		}
		$depth = -1;
		foreach ( $ids as $id ) {
			$d = count( get_ancestors( $id, 'product_cat', 'taxonomy' ) );
			if ( $d > $depth || ( $d === $depth && $this->cat_rank( $id ) < $this->cat_rank( $primary ) ) ) {
				$depth   = $d;
				$primary = $id;
			}
		}
		return $primary;
	}

	/**
	 * Kategorie s předností: z exportu, jinak výchozí (Qvevri / Kvevri vína).
	 *
	 * @return int[]
	 */
	private function prio_cats(): array {
		if ( null === $this->prio ) {
			$this->prio = is_array( $this->opt['cat_prio'] ?? null ) ? array_map( 'intval', $this->opt['cat_prio'] ) : self::default_prio();
		}
		return $this->prio;
	}

	/**
	 * Výchozí přednost: kategorie s Qvevri/Kvevri v názvu.
	 *
	 * @return int[]
	 */
	public static function default_prio(): array {
		$out = array();
		foreach ( self::ordered_cats() as $t ) {
			if ( preg_match( '/[qk]vevri/i', remove_accents( $t->name . ' ' . $t->slug ) ) ) {
				$out[] = (int) $t->term_id;
			}
		}
		return (array) apply_filters( 'bombora_ple_default_priority_cats', $out );
	}

	/** @var array<int,int>|null Pořadí kategorií pro tento export (term_id => pozice). */
	private $rank = null;

	private function cat_rank( int $term_id ): int {
		if ( null === $this->rank ) {
			$this->rank = array();
			foreach ( self::ordered_cats( (array) ( $this->opt['cat_order'] ?? array() ) ) as $i => $t ) {
				$this->rank[ (int) $t->term_id ] = $i;
			}
		}
		return $this->rank[ $term_id ] ?? PHP_INT_MAX - 1;
	}

	/**
	 * Výchozí pořadí skupin: vína (červená, bílá, růžová, jantarová, Qvevri…), šumivá vína, pivo,
	 * čača, brandy, limonády, ostatní nealko, čaje, koření, omáčky, sladkosti, dárky, ostatní.
	 */
	public static function default_rank( \WP_Term $t ): float {
		$n = remove_accents( strtolower( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) . ' ' . $t->slug ) );
		$groups = (array) apply_filters(
			'bombora_ple_category_rank_patterns',
			array(
				'sumiv|sekt|sparkl|prosecco|champag',
				'__wine__',
				'piv[oa]?\b|beer|lezak',
				'cac[ae]?\b|chacha|caca',
				'brandy|konak|cognac|destil|lihovin|tikhari|spirit',
				'limonad|lemonad',
				'nealko|mineral|voda|vody|dzus|stav|kompot|juice|water|soft',
				'caj|\btea',
				'koreni|spice|\bsul\b|salt',
				'omack|sauce|naklad|zelenin|olej|pasta|adzik',
				'sladk|\bmed\b|honey|churchkhel|zavaren|dzem|jam',
				'darek|dark[yo]|gift|ponozk|socks|knih|grilov|papach',
			)
		);
		$wine_sub = array( 'cerven|\bred', 'bil[ae]|white', 'ruzov|rose', 'oranz|jantar|amber|orange', '[qk]vevri', 'dark|gift', 'ovocn|fruit' );
		$rank     = 100;
		foreach ( $groups as $i => $re ) {
			if ( '__wine__' === $re ) {
				if ( preg_match( '/vin[aoyeu]?\b|vino|wine/', $n ) ) {
					$sub = 9;
					foreach ( $wine_sub as $j => $w ) {
						if ( preg_match( '/' . $w . '/', $n ) ) {
							$sub = $j;
							break;
						}
					}
					$rank = 0 + $sub / 10; // Vína před šumivými.
					break;
				}
				continue;
			}
			if ( preg_match( '/' . $re . '/', $n ) ) {
				$rank = 'sumiv|sekt|sparkl|prosecco|champag' === $re ? 1 : $i + 1;
				break;
			}
		}
		return $rank * 1000 + (int) get_term_meta( $t->term_id, 'order', true );
	}

	/**
	 * Kategorie (výchozí jazyk) v pořadí pro export: nejdřív uložené pořadí, zbytek podle default_rank().
	 *
	 * @param int[] $saved Uložené pořadí (term_id).
	 * @return \WP_Term[]
	 */
	public static function ordered_cats( array $saved = array() ): array {
		$switched = false;
		if ( I18n::has_wpml() ) {
			$prev = I18n::current_lang();
			do_action( 'wpml_switch_language', I18n::default_lang() );
			$switched = true;
		}
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		if ( $switched ) {
			do_action( 'wpml_switch_language', $prev );
		}
		if ( ! is_array( $terms ) ) {
			return array();
		}
		$pos = array_flip( array_map( 'intval', $saved ) );
		usort(
			$terms,
			static function ( $a, $b ) use ( $pos ) {
				$ia = $pos[ (int) $a->term_id ] ?? null;
				$ib = $pos[ (int) $b->term_id ] ?? null;
				if ( null !== $ia && null !== $ib ) {
					return $ia <=> $ib;
				}
				if ( null !== $ia || null !== $ib ) {
					return null !== $ia ? -1 : 1;
				}
				return array( self::default_rank( $a ), $a->name ) <=> array( self::default_rank( $b ), $b->name );
			}
		);
		return $terms;
	}

	private function ean( \WC_Product $p, \WC_Product $base ): string {
		if ( method_exists( $p, 'get_global_unique_id' ) ) {
			$v = trim( (string) $p->get_global_unique_id() );
			if ( '' !== $v ) {
				return $v;
			}
		}
		foreach ( self::EAN_KEYS as $k ) {
			foreach ( array_unique( array( $p->get_id(), $base->get_id() ) ) as $pid ) {
				$v = trim( (string) get_post_meta( $pid, $k, true ) );
				if ( '' !== $v ) {
					return $v;
				}
			}
		}
		return '';
	}

	/**
	 * Viditelné atributy produktu pro katalog (Region, Odrůda …) bez značky, objemu,
	 * alkoholu a ročníku (ty do textů nepatří).
	 *
	 * @return array<int,array{0:string,1:string}>
	 */
	private function params( \WC_Product $p, ?\WC_Product $parent ): array {
		$src = $parent ? $parent : $p;
		// Pořadí a výběr atributů (slug nebo název, bez diakritiky). Obsah alkoholu, ročník,
		// výrobce, alergeny ani množství v balení se nezobrazují.
		$wanted = (array) apply_filters(
			'bombora_ple_param_patterns',
			array(
				'puvod|origin|zeme',
				'oblast|region',
				'odrud|grape|variet',
				'zrani|aging|ageing',
			)
		);
		$attrs = array();
		foreach ( $src->get_attributes() as $key => $attr ) {
			if ( ! $attr instanceof \WC_Product_Attribute || ! $attr->get_visible() || $attr->get_variation() ) {
				continue;
			}
			$label   = $attr->is_taxonomy() ? wc_attribute_label( $attr->get_name(), $src ) : $attr->get_name();
			$attrs[] = array( remove_accents( strtolower( $key . ' ' . $label ) ), html_entity_decode( (string) $label, ENT_QUOTES, 'UTF-8' ), $key );
		}
		$out = array();
		foreach ( $wanted as $re ) {
			foreach ( $attrs as $a ) {
				if ( preg_match( '/(' . $re . ')/', $a[0] ) && ! preg_match( '/alkohol|alcohol|rocnik|vintage/', $a[0] ) ) {
					$value = trim( (string) $src->get_attribute( $a[2] ) );
					if ( '' !== $value ) {
						$out[] = array( $a[1], html_entity_decode( $value, ENT_QUOTES, 'UTF-8' ) );
					}
					break;
				}
			}
		}
		return (array) apply_filters( 'bombora_ple_params', $out, $p );
	}

	/**
	 * Barva vína pro barevnou tečku: red | white | rose | orange | '' (nejde o víno).
	 * Zdroj: atribut „Barva vína“, jinak název produktu.
	 */
	private function wine_color( \WC_Product $p, string $name ): string {
		$t = '';
		foreach ( $p->get_attributes() as $key => $attr ) {
			if ( preg_match( '/barva|color|colour/', remove_accents( strtolower( (string) $key ) ) ) ) {
				$t .= ' ' . $p->get_attribute( $key );
			}
		}
		$t = remove_accents( strtolower( $t . ' ' . $name ) );
		if ( ! preg_match( '/vin|wine/', $t ) && '' === trim( $t ) ) {
			return '';
		}
		$map = array(
			'orange' => '/oranz|jantar|amber|orange/',
			'rose'   => '/ruzov|rose|rosé/',
			'red'    => '/cerven|\bred\b/',
			'white'  => '/\bbil|white/',
		);
		// Jen u vín (ne u limonád „Hroznová“ apod.).
		if ( ! preg_match( '/vino\b|vino |wine|\bvin\b/', remove_accents( strtolower( $name ) ) ) ) {
			return '';
		}
		foreach ( $map as $c => $re ) {
			if ( preg_match( $re, $t ) ) {
				return (string) apply_filters( 'bombora_ple_wine_color', $c, $p );
			}
		}
		return '';
	}

	/** Víno z Qvevri: název, atribut „Typ vína“ nebo kategorie. */
	private function is_qvevri( \WC_Product $p, string $name ): bool {
		$t = $name;
		foreach ( $p->get_attributes() as $key => $attr ) {
			if ( preg_match( '/typ|type|vyrob|method/', remove_accents( strtolower( (string) $key ) ) ) ) {
				$t .= ' ' . $p->get_attribute( $key );
			}
		}
		foreach ( wc_get_product_terms( $p->get_id(), 'product_cat', array( 'fields' => 'slugs' ) ) as $slug ) {
			$t .= ' ' . $slug;
		}
		return (bool) apply_filters( 'bombora_ple_is_qvevri', (bool) preg_match( '/[qk]vevri/i', remove_accents( $t ) ), $p );
	}

	/**
	 * Původ Gruzie: atribut země původu, jinak zmínka v názvu/popisu (a ne Arménie apod.).
	 */
	private function is_georgian( \WC_Product $p, string $desc ): bool {
		foreach ( array( 'pa_zeme-puvodu', 'pa_zeme', 'pa_puvod', 'pa_country', 'pa_origin', 'pa_country-of-origin' ) as $k ) {
			$v = remove_accents( strtolower( (string) $p->get_attribute( $k ) ) );
			if ( '' !== $v ) {
				return (bool) preg_match( '/gruz|georg|gurc/', $v );
			}
		}
		$t = remove_accents( strtolower( $p->get_name() . ' ' . $desc ) );
		if ( preg_match( '/armen|azerbajd|azerbaij|ukrajin|ukrain|moldav|cesk|czech/', $t ) ) {
			return false;
		}
		return (bool) apply_filters( 'bombora_ple_is_georgian', (bool) preg_match( '/gruzi|gruzin|georgi/', $t ), $p );
	}

	/**
	 * Objem / hmotnost z konce názvu: „Marani Saperavi – suché červené víno – 0,75 l“
	 * → [„Marani Saperavi – suché červené víno“, „0,75 l“].
	 *
	 * @return array{0:string,1:string}
	 */
	public static function split_size( string $title ): array {
		$parts = preg_split( '/\s+[–—-]\s+/u', trim( $title ) );
		if ( is_array( $parts ) && count( $parts ) > 1 ) {
			$last = trim( (string) end( $parts ) );
			if ( mb_strlen( $last ) <= 30 && preg_match( '/\d/u', $last ) && preg_match( '/(\d|\s)(ml|cl|l|g|kg|ks|pcs|sáčk\w*|bags?)\b\)?\s*$/iu', $last ) ) {
				array_pop( $parts );
				return array( implode( ' – ', $parts ), $last );
			}
		}
		return array( $title, '' );
	}

	/** Objem / hmotnost z atributu produktu (na VO má přednost před názvem). */
	private function size_attr( \WC_Product $p ): string {
		$src = (string) $this->s['size_source'];
		if ( 'name' === $src ) {
			return '';
		}
		$keys = 0 === strpos( $src, 'attr:' ) ? array( substr( $src, 5 ) ) : array( 'pa_objem', 'pa_hmotnost', 'pa_volume', 'pa_weight', 'pa_baleni', 'pa_velikost-baleni', 'pa_obsah', 'objem', 'hmotnost' );
		foreach ( $keys as $k ) {
			$v = trim( (string) $p->get_attribute( $k ) );
			if ( '' === $v && $p->is_type( 'variation' ) ) {
				$parent = wc_get_product( $p->get_parent_id() );
				$v      = $parent ? trim( (string) $parent->get_attribute( $k ) ) : '';
			}
			if ( '' !== $v ) {
				// Více hodnot odděluje WooCommerce „, “ – desetinná čárka („0,75 l“) zůstane.
				return html_entity_decode( trim( explode( ', ', $v )[0] ), ENT_QUOTES, 'UTF-8' );
			}
		}
		return '';
	}

	/** „Khareba Saperavi – …“ → „Saperavi – …“ (jen když název značkou začíná). */
	private static function strip_prefix( string $title, string $brand ): string {
		$t = trim( $title );
		if ( 0 === mb_stripos( $t, $brand ) ) {
			$rest = ltrim( mb_substr( $t, mb_strlen( $brand ) ), " \t-–—:,·" );
			if ( '' !== $rest ) {
				return $rest;
			}
		}
		return $t;
	}

	/** HTML → čistý text (bez shortcodů, [read]…[/read] značek a nadbytečných mezer). */
	public static function plain( string $html ): string {
		$html = strip_shortcodes( $html );
		$html = preg_replace( '#\[/?[a-z_\-]+[^\]]*\]#i', '', $html );
		$html = preg_replace( '#<(p|br|li|h[1-6]|div)[^>]*>#i', ' ', (string) $html );
		$text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/** Zkrácení na celé slovo s výpustkou. */
	public static function excerpt( string $text, int $max ): string {
		if ( $max <= 0 || mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut = mb_substr( $text, 0, $max );
		$sp  = mb_strrpos( $cut, ' ' );
		if ( false !== $sp && $sp > $max * 0.6 ) {
			$cut = mb_substr( $cut, 0, $sp );
		}
		return rtrim( $cut, " ,.;:–-" ) . '…';
	}
}
