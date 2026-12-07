<?php
/**
 * Plugin Name:       Bombora Pricelist Export
 * Plugin URI:        https://github.com/bombora-tech/pricelist-export
 * Description:       Export produktů WooCommerce do PDF: velkoobchodní ceník (tabulka) a katalog s fotkami ve více stylech. Volba jazyka (WPML), měny CZK/EUR (WCML), jen skladem / vše, kategorie; logo a kontakty firmy v hlavičce.
 * Version:           1.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Bombora group s.r.o.
 * Author URI:        https://www.zgruzie.cz/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bombora-pricelist-export
 * Update URI:        https://github.com/bombora-tech/pricelist-export
 *
 * @package Bombora\PricelistExport
 */

defined( 'ABSPATH' ) || exit;

define( 'BOMBORA_PLE_VERSION', '1.3.0' );
define( 'BOMBORA_PLE_FILE', __FILE__ );
define( 'BOMBORA_PLE_DIR', plugin_dir_path( __FILE__ ) );
define( 'BOMBORA_PLE_URL', plugin_dir_url( __FILE__ ) );

require_once BOMBORA_PLE_DIR . 'includes/class-settings.php';
require_once BOMBORA_PLE_DIR . 'includes/class-i18n.php';
require_once BOMBORA_PLE_DIR . 'includes/class-images.php';
require_once BOMBORA_PLE_DIR . 'includes/class-data.php';
require_once BOMBORA_PLE_DIR . 'includes/class-renderer.php';
require_once BOMBORA_PLE_DIR . 'includes/class-pdf.php';
require_once BOMBORA_PLE_DIR . 'includes/class-exporter.php';

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		\Bombora\PricelistExport\Exporter::init();
		if ( is_admin() ) {
			require_once BOMBORA_PLE_DIR . 'includes/class-admin.php';
			\Bombora\PricelistExport\Admin::init();
		}
	}
);

/**
 * Při odinstalaci zůstává nastavení (smaže se jen mezipaměť obrázků).
 */
register_deactivation_hook(
	__FILE__,
	static function () {
		require_once BOMBORA_PLE_DIR . 'includes/class-images.php';
		\Bombora\PricelistExport\Images::purge_tmp();
	}
);
