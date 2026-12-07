<?php
/**
 * Export (admin-post): stažení PDF nebo HTML náhled. Vyžaduje manage_woocommerce + nonce.
 *
 * @package Bombora\PricelistExport
 */

namespace Bombora\PricelistExport;

defined( 'ABSPATH' ) || exit;

final class Exporter {

	public const ACTION = 'bombora_ple_export';
	public const CAP    = 'manage_woocommerce';

	public static function init(): void {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	public static function handle(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Nemáte oprávnění k exportu ceníku.', 'bombora-pricelist-export' ), 403 );
		}
		check_admin_referer( self::ACTION );

		$opt = Settings::sanitize_export( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification
		update_user_meta( get_current_user_id(), Settings::USER_META, $opt );

		// Jen uložit nastavení (bez exportu): výchozí pro web, nebo pojmenovaná šablona.
		if ( ! empty( $_POST['save'] ) || ! empty( $_POST['save_preset'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$args = array( 'ple-msg' => 'saved' );
			if ( ! empty( $_POST['save_preset'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$name = isset( $_POST['preset_name'] ) ? sanitize_text_field( wp_unslash( $_POST['preset_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				if ( '' === $name ) {
					$name = wp_date( 'j. n. Y H:i' );
				}
				$slug = Settings::save_preset( $name, $opt );
				$args = array( 'ple-msg' => 'preset', 'preset' => $slug );
			} else {
				update_option( Settings::SAVED_OPT, $opt, false );
			}
			wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=bombora-pricelist' ) ) );
			exit;
		}

		$preview = ! empty( $_POST['preview'] ); // phpcs:ignore WordPress.Security.NonceVerification

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 600 ); // phpcs:ignore
		}
		wp_raise_memory_limit( 'admin' );
		@ini_set( 'memory_limit', '1024M' ); // phpcs:ignore

		$html = self::build_html( $opt );

		if ( $preview ) {
			nocache_headers();
			header( 'Content-Type: text/html; charset=utf-8' );
			// Náhled v prohlížeči: obrázky z disku nahradit URL.
			echo self::paths_to_urls( $html ); // phpcs:ignore WordPress.Security.EscapeOutput
			exit;
		}

		try {
			$pdf = Pdf::render( $html, ( new Renderer( $opt ) )->chrome() );
		} catch ( \Throwable $e ) {
			wp_die( esc_html( 'Export PDF selhal: ' . $e->getMessage() ), 500 );
		}

		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . self::filename( $opt ) . '"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	/**
	 * @param array<string,mixed> $opt Volby exportu.
	 */
	public static function build_html( array $opt ): string {
		// Texty PDF i překlady termínů v jazyce exportu.
		$switched = false;
		if ( I18n::has_wpml() ) {
			$prev = I18n::current_lang();
			do_action( 'wpml_switch_language', $opt['lang'] );
			$switched = true;
		}
		$data   = new Data( $opt );
		$groups = $data->groups();
		$html   = ( new Renderer( $opt ) )->document( $groups );
		if ( $switched ) {
			do_action( 'wpml_switch_language', $prev );
		}
		return $html;
	}

	/**
	 * Např. „geogastro-cenik-cs-czk-2026-12-07.pdf“.
	 *
	 * @param array<string,mixed> $opt Volby exportu.
	 */
	public static function filename( array $opt ): string {
		$s    = Settings::get();
		$site = sanitize_title( preg_replace( '/^www\./', '', (string) preg_replace( '/\.[a-z]{2,}$/i', '', (string) $s['web'] ) ) );
		$cs   = 'cs' === I18n::text_lang( $opt['lang'] );
		$type = 'catalog' === $opt['type'] ? ( $cs ? 'katalog' : 'catalogue' ) : ( $cs ? 'cenik' : 'price-list' );
		$name = implode( '-', array_filter( array( $site ? $site : 'bombora', $type, $opt['lang'], strtolower( $opt['currency'] ), $opt['valid_from'] ) ) );
		return sanitize_file_name( $name . '.pdf' );
	}

	private static function paths_to_urls( string $html ): string {
		$u = wp_upload_dir( null, false );
		return str_replace( 'src="' . $u['basedir'], 'src="' . $u['baseurl'], $html );
	}
}
