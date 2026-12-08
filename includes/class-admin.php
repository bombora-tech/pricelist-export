<?php
/**
 * Administrace: Bombora → Ceník PDF (záložky Export / Firma a vzhled / Data a ceny).
 *
 * @package Bombora\PricelistExport
 */

namespace Bombora\PricelistExport;

defined( 'ABSPATH' ) || exit;

final class Admin {

	public const PAGE  = 'bombora-pricelist';
	public const GROUP = 'bombora_ple';
	public const PURGE = 'bombora_ple_purge';
	public const DEL_PRESET = 'bombora_ple_del_preset';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 99 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_' . self::PURGE, array( __CLASS__, 'purge' ) );
		add_action( 'admin_post_' . self::DEL_PRESET, array( __CLASS__, 'del_preset' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'cap' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BOMBORA_PLE_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function cap(): string {
		return Exporter::CAP;
	}

	public static function url( string $tab = '' ): string {
		return admin_url( 'admin.php?page=' . self::PAGE . ( $tab ? '&tab=' . $tab : '' ) );
	}

	/**
	 * @param string[] $links Odkazy.
	 * @return string[]
	 */
	public static function links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">Export ceníku</a>' );
		return $links;
	}

	public static function menu(): void {
		global $admin_page_hooks;
		$parent = ! empty( $admin_page_hooks['bombora'] ) ? 'bombora' : 'woocommerce';
		add_submenu_page( $parent, 'Ceník PDF', 'Ceník PDF', Exporter::CAP, self::PAGE, array( __CLASS__, 'render' ) );
	}

	public static function register(): void {
		register_setting(
			self::GROUP,
			Settings::OPT,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	public static function assets( string $hook ): void {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_media();
		// Výběr produktů k vyloučení (nativní vyhledávání WooCommerce).
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_style( 'bombora-ple-admin', BOMBORA_PLE_URL . 'assets/admin.css', array(), BOMBORA_PLE_VERSION );
		wp_enqueue_script( 'bombora-ple-admin', BOMBORA_PLE_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), BOMBORA_PLE_VERSION, true );
	}

	public static function del_preset(): void {
		if ( ! current_user_can( Exporter::CAP ) ) {
			wp_die( '', 403 );
		}
		check_admin_referer( self::DEL_PRESET );
		Settings::delete_preset( isset( $_GET['preset'] ) ? sanitize_title( wp_unslash( $_GET['preset'] ) ) : '' );
		wp_safe_redirect( add_query_arg( 'ple-msg', 'deleted', self::url() ) );
		exit;
	}

	public static function purge(): void {
		if ( ! current_user_can( Exporter::CAP ) ) {
			wp_die( '', 403 );
		}
		check_admin_referer( self::PURGE );
		Images::purge_tmp( true );
		wp_safe_redirect( add_query_arg( 'ple-msg', 'purged', self::url( 'data' ) ) );
		exit;
	}

	public static function render(): void {
		if ( ! current_user_can( Exporter::CAP ) ) {
			return;
		}
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'export'; // phpcs:ignore WordPress.Security.NonceVerification
		$tabs = array(
			'export'  => 'Export',
			'company' => 'Firma a vzhled',
			'data'    => 'Data a ceny',
		);
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'export';
		}
		echo '<div class="wrap bple"><h1>Ceník PDF <span class="bple-ver">v' . esc_html( BOMBORA_PLE_VERSION ) . '</span></h1>';
		if ( isset( $_GET['ple-msg'] ) && 'purged' === $_GET['ple-msg'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>Mezipaměť obrázků byla smazána.</p></div>';
		}
		$msg  = isset( $_GET['ple-msg'] ) ? sanitize_key( wp_unslash( $_GET['ple-msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$msgs = array(
			'saved'   => 'Nastavení exportu uloženo – příště se předvyplní.',
			'preset'  => 'Šablona uložena a načtena.',
			'deleted' => 'Šablona smazána.',
		);
		if ( isset( $msgs[ $msg ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msgs[ $msg ] ) . '</p></div>';
		}
		if ( isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>Nastavení uloženo.</p></div>';
		}
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $k => $label ) {
			printf( '<a href="%s" class="nav-tab %s">%s</a>', esc_url( self::url( $k ) ), $k === $tab ? 'nav-tab-active' : '', esc_html( $label ) );
		}
		echo '</nav>';

		if ( 'company' === $tab ) {
			self::tab_company();
		} elseif ( 'data' === $tab ) {
			self::tab_data();
		} else {
			self::tab_export();
		}
		echo '</div>';
	}

	/* ------------------------------------------------------------------ */

	private static function tab_export(): void {
		$preset = isset( $_GET['preset'] ) ? sanitize_title( wp_unslash( $_GET['preset'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$o      = Settings::form_options( $preset );
		$presets = Settings::presets();
		// Datum platnosti vždy dnešní, pokud uživatel nezadá jiné.
		$o['valid_from'] = wp_date( 'Y-m-d' );

		$langs = I18n::languages();
		if ( ! isset( $langs[ $o['lang'] ] ) ) {
			$o['lang'] = I18n::default_lang();
		}
		$s = Settings::get();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bple-export">
			<input type="hidden" name="action" value="<?php echo esc_attr( Exporter::ACTION ); ?>">
			<?php wp_nonce_field( Exporter::ACTION ); ?>

			<div class="bple-grid">
				<div class="bple-card">
					<h2>1. Typ exportu</h2>
					<label class="bple-choice"><input type="radio" name="type" value="table" <?php checked( 'table', $o['type'] ); ?>>
						<span><strong>Ceník – tabulka</strong><em>Značka, název / popis, počet v kartonu, cena bez DPH a s DPH.</em></span></label>
					<label class="bple-choice"><input type="radio" name="type" value="catalog" <?php checked( 'catalog', $o['type'] ); ?>>
						<span><strong>Katalog s fotkami</strong><em>Foto, značka / název, popis, počet v kartonu, cena bez a s DPH.</em></span></label>

					<div class="bple-styles" data-show-for="catalog">
						<h3>Styl katalogu</h3>
						<?php
						$styles = array(
							'grid'     => array( 'Mřížka', '3 produkty vedle sebe, kompaktní karty' ),
							'list'     => array( 'Řádky', '1 produkt na řádek, delší popis, cena vpravo' ),
							'showcase' => array( 'Prezentace', '2 produkty vedle sebe, velké foto, barevný cenový pruh' ),
							'vintage'  => array( 'Vintage', 'Papírové pozadí, střídavě vlevo/vpravo, cenový štítek' ),
						);
						foreach ( $styles as $k => $st ) {
							printf(
								'<label class="bple-style"><input type="radio" name="style" value="%1$s" %2$s><span class="bple-thumb bple-thumb-%1$s"><i></i><i></i><i></i><i></i><i></i><i></i></span><strong>%3$s</strong><em>%4$s</em></label>',
								esc_attr( $k ),
								checked( $k, $o['style'], false ),
								esc_html( $st[0] ),
								esc_html( $st[1] )
							);
						}
						?>
						<p>
							<label><input type="checkbox" name="cover" value="1" <?php checked( 1, (int) $o['cover'] ); ?>> Titulní strana (logo, kontakty, web)</label><br>
							<label><input type="checkbox" name="cat_break" value="1" <?php checked( 1, (int) $o['cat_break'] ); ?>> Každá kategorie na nové straně</label><br>
							<label><input type="checkbox" name="stamp" value="1" <?php checked( 1, (int) $o['stamp'] ); ?>> Odznak „Gruzie“ s vlajkou u fotky (styl Vintage, jen u produktů z Gruzie)</label>
						</p>
					</div>
				</div>

				<div class="bple-card">
					<h2>2. Jazyk, měna, sklad</h2>
					<table class="form-table bple-ft">
						<tr><th>Jazyk</th><td>
							<?php foreach ( $langs as $code => $label ) : ?>
								<label class="bple-pill"><input type="radio" name="lang" value="<?php echo esc_attr( $code ); ?>" <?php checked( $code, $o['lang'] ); ?>> <?php echo esc_html( strtoupper( $code ) . ' – ' . $label ); ?></label>
							<?php endforeach; ?>
							<?php if ( ! I18n::has_wpml() ) : ?>
								<p class="description">WPML není aktivní – export jen v jazyce webu.</p>
							<?php endif; ?>
						</td></tr>
						<tr><th>Měna</th><td>
							<label class="bple-pill"><input type="radio" name="currency" value="CZK" <?php checked( 'CZK', $o['currency'] ); ?>> CZK</label>
							<label class="bple-pill"><input type="radio" name="currency" value="EUR" <?php checked( 'EUR', $o['currency'] ); ?>> EUR</label>
							<p class="description">EUR = pevné ceny z WCML; produkty bez pevné ceny: <?php echo 'skip' === $s['eur_missing'] ? 'vynechat' : 'přepočet kurzem ' . esc_html( self::rate_label() ); ?> (<a href="<?php echo esc_url( self::url( 'data' ) ); ?>">změnit</a>).</p>
						</td></tr>
						<tr><th>Produkty</th><td>
							<label class="bple-pill"><input type="radio" name="stock" value="instock" <?php checked( 'instock', $o['stock'] ); ?>> Jen skladem</label>
							<label class="bple-pill"><input type="radio" name="stock" value="all" <?php checked( 'all', $o['stock'] ); ?>> Všechny</label>
							<p class="description">U „Všechny“ jsou nedostupné produkty označené „Není skladem“.<?php echo ! empty( $s['carton_rule'] ) ? ' Méně než celý karton skladem = není skladem.' : ''; ?></p>
						</td></tr>
						<tr><th>Platný od</th><td><input type="date" name="valid_from" value="<?php echo esc_attr( $o['valid_from'] ); ?>"></td></tr>
						<tr><th>Řazení</th><td>
							<select name="sort">
								<option value="brand" <?php selected( 'brand', $o['sort'] ); ?>>Značka, pak název</option>
								<option value="brand_price" <?php selected( 'brand_price', $o['sort'] ); ?>>Cena od nejnižší, značky pohromadě</option>
								<option value="name" <?php selected( 'name', $o['sort'] ); ?>>Název</option>
								<option value="menu" <?php selected( 'menu', $o['sort'] ); ?>>Pořadí z e-shopu</option>
								<option value="price_asc" <?php selected( 'price_asc', $o['sort'] ); ?>>Cena od nejnižší</option>
								<option value="price_desc" <?php selected( 'price_desc', $o['sort'] ); ?>>Cena od nejvyšší</option>
							</select>
							<br><label style="margin-top:8px"><input type="checkbox" name="group" value="1" <?php checked( 1, (int) $o['group'] ); ?>> Seskupit podle kategorií</label>
						</td></tr>
						<tr><th>Doplňkové údaje</th><td>
							<label><input type="checkbox" name="show_params" value="1" <?php checked( 1, (int) $o['show_params'] ); ?>> Atributy (původ, vinařská oblast, odrůda)</label>
							<label><input type="checkbox" name="show_desc" value="1" <?php checked( 1, (int) $o['show_desc'] ); ?>> Popis produktu (katalog)</label>
							<label><input type="checkbox" name="bestseller" value="1" <?php checked( 1, (int) $o['bestseller'] ); ?>> Štítek nejprodávanějších</label>
							<label><input type="checkbox" name="wine_marks" value="1" <?php checked( 1, (int) $o['wine_marks'] ); ?>> Barevná tečka podle barvy vína + ikona Qvevri</label>
							<label><input type="checkbox" name="col_size" value="1" <?php checked( 1, (int) $o['col_size'] ); ?>> Objem / hmotnost zvlášť (ne v názvu)</label>
							<label><input type="checkbox" name="col_ean" value="1" <?php checked( 1, (int) $o['col_ean'] ); ?>> EAN</label>
							<label><input type="checkbox" name="col_sku" value="1" <?php checked( 1, (int) $o['col_sku'] ); ?>> Kód (SKU)</label>
							<label data-show-for="table"><input type="checkbox" name="col_vat" value="1" <?php checked( 1, (int) $o['col_vat'] ); ?>> Sazba DPH</label>
							<label><input type="checkbox" name="col_carton" value="1" <?php checked( 1, (int) $o['col_carton'] ); ?>> Cena za karton</label>
						</td></tr>
					</table>
				</div>

				<div class="bple-card bple-cats">
					<h2>3. Kategorie a jejich pořadí</h2>
					<p class="description">Zaškrtnutím vyberete kategorie (nic = všechny, podkategorie se zahrnou). Tažením za <span class="dashicons dashicons-menu" style="font-size:14px;width:14px;height:14px"></span> změníte pořadí kategorií v PDF.</p>
					<p class="description"><span class="bple-star is-on" style="cursor:default">★</span> = <strong>přednostní skupina</strong>: produkt, který je ve více kategoriích, se zařadí sem (např. Qvevri vína místo Červená vína). Každý produkt je v PDF jen jednou.</p>
					<input type="hidden" name="cat_prio_set" value="1">
					<p><a href="#" class="bple-all">Vybrat vše</a> · <a href="#" class="bple-none">Zrušit výběr</a> · <a href="#" class="bple-reset-order">Výchozí pořadí</a></p>
					<ul class="bple-catlist bple-sortable"><?php self::cat_sortable( (array) $o['cats'], (array) $o['cat_order'], is_array( $o['cat_prio'] ) ? $o['cat_prio'] : Data::default_prio() ); ?></ul>
				</div>
			</div>

			<div class="bple-card bple-presets">
				<h2>Uložit nastavení</h2>
				<p class="bple-preset-row">
					<button type="submit" class="button" name="save" value="1"><span class="dashicons dashicons-saved" style="margin-top:4px"></span> Uložit jako výchozí</button>
					<span class="description">Typ, styl, jazyk, měna, sklad, vybrané kategorie a jejich pořadí, volby – předvyplní se příště.</span>
				</p>
				<p class="bple-preset-row">
					<input type="text" name="preset_name" class="regular-text" placeholder="Název šablony, např. Ceník vína CZK">
					<button type="submit" class="button" name="save_preset" value="1">Uložit jako šablonu</button>
				</p>
				<?php if ( $presets ) : ?>
					<p class="bple-preset-row"><strong>Šablony:</strong>
						<?php foreach ( $presets as $slug => $pr ) : ?>
							<span class="bple-preset<?php echo $slug === $preset ? ' is-active' : ''; ?>">
								<a href="<?php echo esc_url( add_query_arg( 'preset', $slug, self::url() ) ); ?>"><?php echo esc_html( $pr['name'] ); ?></a>
								<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => self::DEL_PRESET, 'preset' => $slug ), admin_url( 'admin-post.php' ) ), self::DEL_PRESET ) ); ?>" class="bple-del" title="Smazat šablonu" onclick="return confirm('Smazat šablonu?');">×</a>
							</span>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
			</div>

			<p class="bple-actions">
				<button type="submit" class="button button-primary button-hero" name="download" value="1"><span class="dashicons dashicons-pdf"></span> Stáhnout PDF</button>
				<button type="submit" class="button button-hero" name="preview" value="1" formtarget="_blank">Náhled (HTML)</button>
				<span class="description">Katalog s fotkami může u stovek produktů trvat i desítky sekund (první export připraví náhledy fotek, další jsou rychlejší).</span>
			</p>
		</form>
		<?php
	}

	private static function rate_label(): string {
		$r = Data::eur_rate();
		return $r > 0 ? number_format( $r, 3, ',', ' ' ) . ' Kč/€' : '(kurz není nastaven)';
	}

	/**
	 * Seznam kategorií k výběru a řazení (tažením). Výchozí pořadí: vína, šumivá vína, pivo, čača,
	 * brandy, limonády, nealko, čaje, koření, omáčky, sladkosti, dárky, ostatní.
	 *
	 * @param int[] $sel   Vybrané.
	 * @param int[] $order Uložené pořadí.
	 */
	private static function cat_sortable( array $sel, array $order, array $prio = array() ): void {
		$prio = array_map( 'intval', $prio );
		$terms = Data::ordered_cats( $order );
		if ( ! $terms ) {
			echo '<li>Žádné kategorie.</li>';
			return;
		}
		$by_id = array();
		foreach ( $terms as $t ) {
			$by_id[ (int) $t->term_id ] = $t;
		}
		// Výchozí pořadí pro tlačítko „Výchozí pořadí“.
		$def = Data::ordered_cats( array() );
		$pos = array();
		foreach ( $def as $i => $t ) {
			$pos[ (int) $t->term_id ] = $i;
		}
		$sel = array_map( 'intval', $sel );
		foreach ( $terms as $t ) {
			if ( 'uncategorized' === $t->slug && 0 === (int) $t->count ) {
				continue;
			}
			$path = array();
			$pid  = (int) $t->parent;
			while ( $pid && isset( $by_id[ $pid ] ) ) {
				array_unshift( $path, html_entity_decode( $by_id[ $pid ]->name, ENT_QUOTES, 'UTF-8' ) );
				$pid = (int) $by_id[ $pid ]->parent;
			}
			printf(
				'<li data-rank="%1$d"><span class="dashicons dashicons-menu bple-handle"></span><input type="hidden" name="cat_order[]" value="%2$d"><label class="bple-star-l" title="Přednostní skupina"><input type="checkbox" name="cat_prio[]" value="%2$d" %7$s><span class="bple-star">★</span></label><label><input type="checkbox" name="cats[]" value="%2$d" %3$s> %4$s%5$s <span class="count">(%6$d)</span></label></li>',
				(int) ( $pos[ (int) $t->term_id ] ?? 999 ),
				(int) $t->term_id,
				checked( in_array( (int) $t->term_id, $sel, true ), true, false ),
				$path ? '<span class="bple-path">' . esc_html( implode( ' › ', $path ) ) . ' › </span>' : '',
				esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ),
				(int) $t->count,
				checked( in_array( (int) $t->term_id, $prio, true ), true, false )
			);
		}
	}

	/**
	 * Zaškrtávací seznam kategorií (výchozí jazyk), hierarchicky.
	 *
	 * @param int[] $sel Vybrané.
	 */
	private static function cat_checkboxes( array $sel ): void {
		$switched = false;
		if ( I18n::has_wpml() ) {
			$prev = I18n::current_lang();
			do_action( 'wpml_switch_language', I18n::default_lang() );
			$switched = true;
		}
		// Bez meta_key: dotaz s meta_key vrací jen kategorie, které mají uložené pořadí.
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		if ( is_array( $terms ) ) {
			usort(
				$terms,
				static function ( $a, $b ) {
					return array( (int) get_term_meta( $a->term_id, 'order', true ), $a->name ) <=> array( (int) get_term_meta( $b->term_id, 'order', true ), $b->name );
				}
			);
		}
		if ( $switched ) {
			do_action( 'wpml_switch_language', $prev );
		}
		if ( is_wp_error( $terms ) || ! $terms ) {
			echo '<p>Žádné kategorie.</p>';
			return;
		}
		$by_parent = array();
		foreach ( $terms as $t ) {
			$by_parent[ (int) $t->parent ][] = $t;
		}
		$walk = static function ( int $parent, int $depth ) use ( &$walk, $by_parent, $sel ) {
			if ( empty( $by_parent[ $parent ] ) ) {
				return;
			}
			foreach ( $by_parent[ $parent ] as $t ) {
				printf(
					'<label style="padding-left:%1$dpx"><input type="checkbox" name="cats[]" value="%2$d" %3$s> %4$s <span class="count">(%5$d)</span></label>',
					(int) ( $depth * 18 ),
					(int) $t->term_id,
					checked( in_array( (int) $t->term_id, $sel, true ), true, false ),
					esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ),
					(int) $t->count
				);
				$walk( (int) $t->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );
	}

	/* ------------------------------------------------------------------ */

	private static function field( string $k, string $label, string $help = '', string $type = 'text' ): void {
		$s = Settings::get();
		printf(
			'<tr><th scope="row"><label for="bple-%1$s">%2$s</label></th><td><input type="%3$s" id="bple-%1$s" name="%4$s[%1$s]" value="%5$s" class="regular-text">%6$s</td></tr>',
			esc_attr( $k ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( Settings::OPT ),
			esc_attr( (string) $s[ $k ] ),
			$help ? '<p class="description">' . wp_kses_post( $help ) . '</p>' : ''
		);
	}

	private static function tab_company(): void {
		$s    = Settings::get();
		$n    = Settings::OPT;
		$logo = $s['logo_id'] ? wp_get_attachment_image_url( (int) $s['logo_id'], 'medium' ) : '';
		?>
		<form method="post" action="options.php" class="bple-settings">
			<?php settings_fields( self::GROUP ); ?>
			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[_tab]" value="company">
			<div class="bple-card">
				<h2>Logo a firma</h2>
				<p class="description">Tyto údaje se tisknou do hlavičky, na titulní stranu a do zápatí PDF. Co necháte prázdné, to se nezobrazí.</p>
				<table class="form-table">
					<tr><th scope="row">Logo</th><td>
						<div class="bple-logo-prev"><?php echo $logo ? '<img src="' . esc_url( $logo ) . '" alt="">' : '<span>Bez loga se zobrazí název firmy.</span>'; ?></div>
						<input type="hidden" name="<?php echo esc_attr( $n ); ?>[logo_id]" id="bple-logo-id" value="<?php echo (int) $s['logo_id']; ?>">
						<button type="button" class="button" id="bple-logo-pick">Vybrat logo</button>
						<button type="button" class="button-link-delete" id="bple-logo-clear" <?php echo $s['logo_id'] ? '' : 'style="display:none"'; ?>>Odebrat</button>
						<p class="description">PNG s průhledností, JPG, WebP nebo SVG. Doporučeno na šířku, alespoň 600 px.</p>
					</td></tr>
					<?php
					self::field( 'company', 'Název firmy' );
					?>
					<tr><th scope="row"><label for="bple-address">Adresa</label></th><td><textarea id="bple-address" name="<?php echo esc_attr( $n ); ?>[address]" rows="3" class="regular-text"><?php echo esc_textarea( $s['address'] ); ?></textarea></td></tr>
					<?php
					self::field( 'ico', 'IČO' );
					self::field( 'dic', 'DIČ' );
					self::field( 'contact_person', 'Kontaktní osoba', 'Nepovinné.' );
					self::field( 'phone', 'Telefon' );
					?>
					<tr><th scope="row">WhatsApp</th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[phone_wa]" value="1" <?php checked( 1, (int) $s['phone_wa'] ); ?>> Kliknutím na telefon v PDF otevřít chat ve WhatsAppu</label></td></tr>
					<?php
					self::field( 'email', 'E-mail', '', 'email' );
					self::field( 'web', 'Web pro velkoobchodní nákup', 'Zobrazí se výrazně v hlavičce („Objednávky online“) a v zápatí, např. GeoGastro.eu.' );
					self::field( 'bank_czk', 'Bankovní účet (CZK)', 'Nepovinné – zobrazí se v ceníku v CZK.' );
					self::field( 'bank_eur', 'Bankovní účet / IBAN (EUR)', 'Nepovinné – zobrazí se v ceníku v EUR.' );
					?>
					<tr><th scope="row"><label for="bple-extra_cs">Další řádky kontaktů</label></th><td>
						<textarea id="bple-extra_cs" name="<?php echo esc_attr( $n ); ?>[extra_cs]" rows="3" class="regular-text" placeholder="např. Výdej zboží: Jiřice&#10;Objednávky do 12:00 = expedice týž den"><?php echo esc_textarea( $s['extra_cs'] ); ?></textarea>
						<textarea id="bple-extra_en" name="<?php echo esc_attr( $n ); ?>[extra_en]" rows="3" class="regular-text" placeholder="anglicky (pro export v angličtině)" style="margin-top:6px"><?php echo esc_textarea( $s['extra_en'] ); ?></textarea>
						<p class="description">Každý řádek se zobrazí pod telefonem a e-mailem. Česky / anglicky podle jazyka exportu.</p>
					</td></tr>
				</table>
			</div>
			<div class="bple-card">
				<h2>Doprava</h2>
				<p class="description">Zvýrazněný pruh pod kontakty (a na titulní straně katalogu). Prázdné = nezobrazovat.</p>
				<table class="form-table">
					<tr><th scope="row"><label for="bple-ship_cs">Česky</label></th><td><textarea id="bple-ship_cs" name="<?php echo esc_attr( $n ); ?>[ship_cs]" rows="2" class="large-text"><?php echo esc_textarea( $s['ship_cs'] ); ?></textarea></td></tr>
					<tr><th scope="row"><label for="bple-ship_en">Anglicky</label></th><td><textarea id="bple-ship_en" name="<?php echo esc_attr( $n ); ?>[ship_en]" rows="2" class="large-text"><?php echo esc_textarea( $s['ship_en'] ); ?></textarea></td></tr>
				</table>
			</div>
			<div class="bple-card">
				<h2>Poznámka pod ceníkem</h2>
				<table class="form-table">
					<tr><th scope="row"><label for="bple-note_cs">Česky</label></th><td><textarea id="bple-note_cs" name="<?php echo esc_attr( $n ); ?>[note_cs]" rows="3" class="large-text"><?php echo esc_textarea( $s['note_cs'] ); ?></textarea></td></tr>
					<tr><th scope="row"><label for="bple-note_en">Anglicky</label></th><td><textarea id="bple-note_en" name="<?php echo esc_attr( $n ); ?>[note_en]" rows="3" class="large-text"><?php echo esc_textarea( $s['note_en'] ); ?></textarea>
						<p class="description"><code>%web%</code> = web z nastavení výše. Prázdné = bez poznámky.</p></td></tr>
				</table>
			</div>
			<div class="bple-card">
				<h2>Barvy</h2>
				<table class="form-table">
					<?php
					self::field( 'accent', 'Hlavní barva', 'Hlavička tabulky, pruh s dopravou, cenový pruh, štítky kategorií. Výchozí tyrkysová podle webu.', 'color' );
					self::field( 'accent_text', 'Text na hlavní barvě', '', 'color' );
					self::field( 'accent2', 'Doplňková barva', 'Koncovka webu (.eu), štítek „Není skladem“, čára na titulní straně.', 'color' );
					self::field( 'ink', 'Barva textu a nadpisů', '', 'color' );
					?>
				</table>
			</div>
			<?php submit_button( 'Uložit nastavení' ); ?>
		</form>
		<?php
	}

	private static function tab_data(): void {
		$s = Settings::get();
		$n = Settings::OPT;

		// Možné zdroje značky.
		$brand_opts = array(
			'auto' => 'Automaticky (Značky WooCommerce, atribut Značka/Výrobce)',
			'none' => 'Nezobrazovat značku',
		);
		foreach ( get_object_taxonomies( 'product', 'objects' ) as $tax ) {
			if ( in_array( $tax->name, array( 'product_type', 'product_visibility', 'product_shipping_class', 'product_cat', 'product_tag', 'translation_priority' ), true ) ) {
				continue;
			}
			$key                = 0 === strpos( $tax->name, 'pa_' ) ? 'attr:' . $tax->name : 'tax:' . $tax->name;
			$brand_opts[ $key ] = ( 0 === strpos( $tax->name, 'pa_' ) ? 'Atribut: ' : 'Taxonomie: ' ) . $tax->label . ' (' . $tax->name . ')';
		}
		?>
		<form method="post" action="options.php" class="bple-settings">
			<?php settings_fields( self::GROUP ); ?>
			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[_tab]" value="data">
			<div class="bple-card">
				<h2>Počet kusů v kartonu</h2>
				<p>Pořadí zdrojů: 1) meta pole níže → 2) krok množství produktu (filtr <code>woocommerce_quantity_input_args</code>, tedy stejný krok jako v košíku) → 3) známá pole pluginů pro množství → 4) výchozí počet podle kategorie.</p>
				<table class="form-table">
					<tr><th scope="row"><label for="bple-carton_meta">Meta klíč (nepovinné)</label></th><td>
						<input type="text" id="bple-carton_meta" name="<?php echo esc_attr( $n ); ?>[carton_meta]" value="<?php echo esc_attr( $s['carton_meta'] ); ?>" class="regular-text code" placeholder="např. _carton_qty">
					</td></tr>
					<tr><th scope="row">Výchozí počet podle kategorie</th><td>
						<div class="bple-carton-cats"><?php self::carton_cat_inputs( (array) $s['carton_cats'] ); ?></div>
						<p class="description">Použije se, jen když produkt nemá vlastní krok množství. Nejbližší (nejhlubší) kategorie má přednost.</p>
					</td></tr>
					<tr><th scope="row">Pravidlo skladu</th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[carton_rule]" value="1" <?php checked( 1, (int) $s['carton_rule'] ); ?>> Méně kusů skladem než celý karton = není skladem</label>
					</td></tr>
				</table>
			</div>
			<div class="bple-card">
				<h2>Nejprodávanější produkty</h2>
				<table class="form-table">
					<tr><th scope="row">Které produkty</th><td>
						<?php
						$modes = array(
							'auto'   => 'Automaticky podle prodejů na tomto webu',
							'manual' => 'Jen ručně vybrané',
							'both'   => 'Automaticky + ručně vybrané',
							'none'   => 'Žádné (štítek vypnutý)',
						);
						foreach ( $modes as $k => $label ) {
							printf( '<label style="display:block;margin:2px 0"><input type="radio" name="%1$s[best_mode]" value="%2$s" %3$s> %4$s</label>', esc_attr( $n ), esc_attr( $k ), checked( $k, $s['best_mode'], false ), esc_html( $label ) );
						}
						?>
					</td></tr>
					<tr><th scope="row"><label for="bple-bestcount">Počet automaticky</label></th><td>
						<input type="number" min="0" max="100" id="bple-bestcount" name="<?php echo esc_attr( $n ); ?>[best_count]" value="<?php echo (int) $s['best_count']; ?>" class="small-text"> nejprodávanějších z exportovaných produktů (počet prodaných kusů ve WooCommerce)
					</td></tr>
					<tr><th scope="row"><label for="bple-bestprods">Ručně vybrané</label></th><td>
						<select id="bple-bestprods" class="wc-product-search" multiple="multiple" style="width:100%;max-width:520px" name="<?php echo esc_attr( $n ); ?>[best_prods][]" data-placeholder="Hledat produkt…" data-action="woocommerce_json_search_products_and_variations">
							<?php
							foreach ( (array) $s['best_prods'] as $pid ) {
								$pr = wc_get_product( (int) $pid );
								if ( $pr ) {
									echo '<option value="' . (int) $pid . '" selected="selected">' . esc_html( wp_strip_all_tags( $pr->get_formatted_name() ) ) . '</option>';
								}
							}
							?>
						</select>
					</td></tr>
					<tr><th scope="row">Text štítku</th><td>
						<input type="text" name="<?php echo esc_attr( $n ); ?>[best_cs]" value="<?php echo esc_attr( $s['best_cs'] ); ?>" class="regular-text" placeholder="česky"><br>
						<input type="text" name="<?php echo esc_attr( $n ); ?>[best_en]" value="<?php echo esc_attr( $s['best_en'] ); ?>" class="regular-text" placeholder="anglicky" style="margin-top:6px">
					</td></tr>
				</table>
			</div>
			<div class="bple-card">
				<h2>Nezobrazovat v PDF</h2>
				<p class="description">Platí pro všechny exporty (ceník i katalog, všechny jazyky).</p>
				<table class="form-table">
					<tr><th scope="row">Kategorie</th><td>
						<div class="bple-carton-cats"><?php self::exclude_cat_inputs( (array) $s['exclude_cats'] ); ?></div>
						<p class="description">Vyloučí i podkategorie a produkty, které jsou v ní (i když mají další kategorii).</p>
					</td></tr>
					<tr><th scope="row"><label for="bple-exprods">Produkty</label></th><td>
						<select id="bple-exprods" class="wc-product-search" multiple="multiple" style="width:100%;max-width:520px" name="<?php echo esc_attr( $n ); ?>[exclude_prods][]" data-placeholder="Hledat produkt…" data-action="woocommerce_json_search_products_and_variations">
							<?php
							foreach ( (array) $s['exclude_prods'] as $pid ) {
								$pr = wc_get_product( (int) $pid );
								if ( $pr ) {
									echo '<option value="' . (int) $pid . '" selected="selected">' . esc_html( wp_strip_all_tags( $pr->get_formatted_name() ) ) . '</option>';
								}
							}
							?>
						</select>
					</td></tr>
				</table>
			</div>
			<div class="bple-card">
				<h2>Značka a název</h2>
				<table class="form-table">
					<tr><th scope="row"><label for="bple-brand">Zdroj značky</label></th><td>
						<select id="bple-brand" name="<?php echo esc_attr( $n ); ?>[brand_source]">
							<?php foreach ( $brand_opts as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['brand_source'] ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td></tr>
					<tr><th scope="row">Název</th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[strip_brand]" value="1" <?php checked( 1, (int) $s['strip_brand'] ); ?>> Ve sloupci „Název / popis“ vynechat značku ze začátku názvu</label>
						<p class="description">„Khareba Saperavi – suché červené víno – 0,75 l“ → značka „Khareba“, název „Saperavi – suché červené víno – 0,75 l“.</p>
					</td></tr>
					<tr><th scope="row"><label for="bple-size">Objem / hmotnost</label></th><td>
						<select id="bple-size" name="<?php echo esc_attr( $n ); ?>[size_source]">
							<option value="auto" <?php selected( 'auto', $s['size_source'] ); ?>>Automaticky (atribut Objem/Hmotnost, jinak konec názvu)</option>
							<option value="name" <?php selected( 'name', $s['size_source'] ); ?>>Jen z konce názvu („… – 0,75 l“)</option>
							<?php foreach ( wc_get_attribute_taxonomies() as $a ) : $k = 'attr:pa_' . $a->attribute_name; ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, $s['size_source'] ); ?>><?php echo esc_html( 'Atribut: ' . $a->attribute_label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description">Při zapnutém „Objem / hmotnost zvlášť“ se údaj z konce názvu odstraní a zobrazí ve vlastním sloupci.</p>
					</td></tr>
					<tr><th scope="row">Viditelnost</th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[hide_hidden]" value="1" <?php checked( 1, (int) $s['hide_hidden'] ); ?>> Vynechat produkty se skrytou viditelností v katalogu</label>
					</td></tr>
				</table>
			</div>
			<div class="bple-card">
				<h2>Ceny v EUR</h2>
				<table class="form-table">
					<tr><th scope="row">Bez pevné EUR ceny</th><td>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[eur_missing]" value="convert" <?php checked( 'convert', $s['eur_missing'] ); ?>> Přepočítat kurzem</label> &nbsp;
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[eur_missing]" value="skip" <?php checked( 'skip', $s['eur_missing'] ); ?>> Produkt v EUR exportu vynechat</label>
					</td></tr>
					<tr><th scope="row"><label for="bple-eur_rate">Kurz (Kč za 1 €)</label></th><td>
						<input type="text" id="bple-eur_rate" name="<?php echo esc_attr( $n ); ?>[eur_rate]" value="<?php echo esc_attr( $s['eur_rate'] ); ?>" class="small-text" placeholder="25,00">
						<p class="description">Prázdné = kurz z WooCommerce Multilingual. Aktuálně: <?php echo esc_html( self::rate_label() ); ?>.</p>
					</td></tr>
				</table>
			</div>
			<?php submit_button( 'Uložit nastavení' ); ?>
		</form>

		<div class="bple-card">
			<h2>Kontrola dat</h2>
			<?php self::diagnostics(); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::PURGE ); ?>">
				<?php wp_nonce_field( self::PURGE ); ?>
				<button class="button">Smazat mezipaměť obrázků</button>
				<span class="description">Zmenšené fotky se po změně obrázku vytvoří znovu automaticky; mazat je potřeba jen při potížích.</span>
			</form>
		</div>
		<?php
	}

	/**
	 * Zaškrtávací strom kategorií k vyloučení.
	 *
	 * @param int[] $sel Vybrané.
	 */
	private static function exclude_cat_inputs( array $sel ): void {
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
		if ( is_wp_error( $terms ) ) {
			return;
		}
		$by_parent = array();
		foreach ( $terms as $t ) {
			$by_parent[ (int) $t->parent ][] = $t;
		}
		$n    = Settings::OPT;
		$sel  = array_map( 'intval', $sel );
		$walk = static function ( int $parent, int $depth ) use ( &$walk, $by_parent, $sel, $n ) {
			foreach ( $by_parent[ $parent ] ?? array() as $t ) {
				printf(
					'<label style="padding-left:%1$dpx"><input type="checkbox" name="%2$s[exclude_cats][]" value="%3$d" %4$s> %5$s</label>',
					(int) ( $depth * 18 ),
					esc_attr( $n ),
					(int) $t->term_id,
					checked( in_array( (int) $t->term_id, $sel, true ), true, false ),
					esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) )
				);
				$walk( (int) $t->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );
	}

	/**
	 * @param array<int,int> $vals Hodnoty.
	 */
	private static function carton_cat_inputs( array $vals ): void {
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
		if ( is_wp_error( $terms ) ) {
			return;
		}
		$by_parent = array();
		foreach ( $terms as $t ) {
			$by_parent[ (int) $t->parent ][] = $t;
		}
		$n    = Settings::OPT;
		$walk = static function ( int $parent, int $depth ) use ( &$walk, $by_parent, $vals, $n ) {
			foreach ( $by_parent[ $parent ] ?? array() as $t ) {
				printf(
					'<label style="padding-left:%1$dpx"><input type="number" min="0" step="1" name="%2$s[carton_cats][%3$d]" value="%4$s" class="small-text" placeholder="–"> %5$s</label>',
					(int) ( $depth * 18 ),
					esc_attr( $n ),
					(int) $t->term_id,
					! empty( $vals[ $t->term_id ] ) ? (int) $vals[ $t->term_id ] : '',
					esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) )
				);
				$walk( (int) $t->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );
	}

	/** Přehled: kolik produktů má počet v kartonu, cenu v EUR a značku. */
	private static function diagnostics(): void {
		if ( empty( $_GET['check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<p>Zkontroluje všechny produkty: odkud se bere počet v kartonu, kterým chybí, kolik má pevnou cenu v EUR a značku.</p>';
			echo '<p><a class="button" href="' . esc_url( add_query_arg( 'check', 1, self::url( 'data' ) ) ) . '">Spustit kontrolu</a></p>';
			return;
		}
		$opt          = Settings::export_defaults();
		$opt['stock'] = 'all';
		$data         = new Data( $opt );
		$items        = $data->items();
		$no_carton    = array();
		$no_brand     = 0;
		$eur_fixed    = 0;
		foreach ( $items as $it ) {
			if ( $it['carton'] < 1 ) {
				$no_carton[] = $it;
			}
			if ( '' === $it['brand'] ) {
				++$no_brand;
			}
			if ( '1' === (string) get_post_meta( $it['id'], '_wcml_custom_prices_status', true ) && '' !== (string) get_post_meta( $it['id'], '_price_EUR', true ) ) {
				++$eur_fixed;
			}
		}
		$labels = array(
			'quantity_step' => 'krok množství (jako v košíku)',
			'category'      => 'výchozí počet kategorie',
			'unknown'       => 'neznámý',
		);
		echo '<table class="widefat striped" style="max-width:720px"><tbody>';
		echo '<tr><th>Produktů s cenou (vč. nedostupných)</th><td><strong>' . count( $items ) . '</strong></td></tr>';
		foreach ( $data->carton_sources as $src => $cnt ) {
			$label = $labels[ $src ] ?? ( 0 === strpos( $src, 'meta:' ) ? 'meta pole ' . substr( $src, 5 ) : ( 0 === strpos( $src, 'attr:' ) ? 'atribut ' . substr( $src, 5 ) : $src ) );
			echo '<tr><th>Karton – zdroj: ' . esc_html( $label ) . '</th><td>' . (int) $cnt . '</td></tr>';
		}
		echo '<tr><th>Bez značky</th><td>' . (int) $no_brand . '</td></tr>';
		echo '<tr><th>S pevnou cenou v EUR (WCML)</th><td>' . (int) $eur_fixed . '</td></tr>';
		echo '</tbody></table>';
		if ( $no_carton ) {
			echo '<h3>Produkty bez počtu v kartonu (' . count( $no_carton ) . ')</h3><ul class="bple-missing">';
			foreach ( array_slice( $no_carton, 0, 60 ) as $it ) {
				echo '<li><a href="' . esc_url( (string) get_edit_post_link( $it['id'] ) ) . '">' . esc_html( $it['title'] ) . '</a> <span class="description">' . esc_html( $it['cat_name'] ) . '</span></li>';
			}
			echo '</ul>';
		}
	}
}
