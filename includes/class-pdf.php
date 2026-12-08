<?php
/**
 * Převod HTML → PDF (přibalený dompdf 3.1.6).
 *
 * @package Bombora\PricelistExport
 */

namespace Bombora\PricelistExport;

defined( 'ABSPATH' ) || exit;

final class Pdf {

	public static function load_library(): void {
		if ( ! class_exists( '\Dompdf\Dompdf' ) ) {
			require_once BOMBORA_PLE_DIR . 'vendor/autoload.php';
		}
	}

	/**
	 * @param string              $html   Dokument.
	 * @param array<string,mixed> $chrome Záhlaví/zápatí (Renderer::chrome()).
	 * @return string PDF data.
	 */
	public static function render( string $html, array $chrome ): string {
		self::load_library();
		Images::ensure_dirs();

		$base    = Images::base_dir();
		$uploads = wp_upload_dir( null, false );

		$options = new \Dompdf\Options();
		$options->set( 'isRemoteEnabled', false );
		$options->set( 'isPhpEnabled', false );
		$options->set( 'isJavascriptEnabled', false );
		$options->set( 'isHtml5ParserEnabled', true );
		$options->set( 'isFontSubsettingEnabled', true );
		$options->set( 'defaultFont', 'Manrope' );
		$options->set( 'defaultMediaType', 'print' );
		$options->set( 'defaultPaperSize', 'a4' );
		$options->set( 'dpi', 150 );
		$options->set( 'tempDir', $base . '/tmp' );
		$options->set( 'fontCache', $base . '/fonts' );
		// Čtení souborů jen z uploads (fotky, logo) a z pluginu.
		$options->set( 'chroot', array( $uploads['basedir'], BOMBORA_PLE_DIR ) );

		$dompdf = new \Dompdf\Dompdf( $options );
		$dompdf->setPaper( 'A4', 'portrait' );
		$dompdf->loadHtml( $html, 'UTF-8' );
		$dompdf->render();

		self::draw_chrome( $dompdf, $chrome );

		$out = (string) $dompdf->output();
		Images::purge_tmp();
		return $out;
	}

	/** mm → pt */
	private static function mm( float $mm ): float {
		return $mm * 72 / 25.4;
	}

	/**
	 * @return float[] RGB 0–1.
	 */
	private static function rgb( string $hex ): array {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return array( 0, 0, 0 );
		}
		return array( hexdec( substr( $hex, 0, 2 ) ) / 255, hexdec( substr( $hex, 2, 2 ) ) / 255, hexdec( substr( $hex, 4, 2 ) ) / 255 );
	}

	/**
	 * Zápatí (firma, web, kontakt, číslo strany) a v katalogu běžící záhlaví (logo, název, platnost).
	 *
	 * @param \Dompdf\Dompdf      $dompdf Dokument.
	 * @param array<string,mixed> $c      Nastavení.
	 */
	private static function draw_chrome( $dompdf, array $c ): void {
		$canvas = $dompdf->getCanvas();
		$fm     = $dompdf->getFontMetrics();
		$reg    = $fm->getFont( 'Manrope' );
		$bold   = $fm->getFont( 'Manrope', 'bold' );
		$W      = $canvas->get_width();
		$H      = $canvas->get_height();
		$left   = self::mm( 11 );
		$right  = $W - self::mm( 11 );
		$grey   = array( 0.47, 0.47, 0.47 );
		$line   = self::rgb( '#d8e0e4' );
		$accent = self::rgb( (string) ( $c['accent'] ?? '#0b6e66' ) );
		$ink    = self::rgb( (string) ( $c['ink'] ?? '#13232f' ) );
		$accent2 = self::rgb( (string) ( $c['accent2'] ?? '#c8102e' ) );

		$logo = null;
		if ( ! empty( $c['head']['logo'] ) && is_readable( $c['head']['logo'] ) ) {
			list( $lw, $lh ) = \Dompdf\Helpers::dompdf_getimagesize( $c['head']['logo'] );
			if ( $lw > 0 && $lh > 0 ) {
				$h    = self::mm( 9.5 );
				$logo = array( $c['head']['logo'], min( $h * $lw / $lh, self::mm( 70 ) ), $h );
			}
		}

		$canvas->page_script(
			static function ( int $n, int $count, $pdf ) use ( $c, $fm, $reg, $bold, $W, $H, $left, $right, $grey, $line, $accent, $ink, $accent2, $logo ) {
				// Zápatí.
				if ( $n >= (int) ( $c['footer_from'] ?? 1 ) ) {
					$y = $H - self::mm( 15 );
					$pdf->line( $left, $y, $right, $y, $line, 0.6 );
					$pdf->text( $left, $y + self::mm( 1.6 ), (string) $c['footer'], $reg, 6.8, $grey );
					// Klikací telefon → WhatsApp (telefon je v zápatí poslední).
					if ( ! empty( $c['wa'] ) && '' !== (string) $c['phone'] ) {
						$ph = (string) $c['phone'];
						$fw = $fm->getTextWidth( (string) $c['footer'], $reg, 6.8 );
						$pw = $fm->getTextWidth( $ph, $reg, 6.8 );
						$pdf->add_link( (string) $c['wa'], $left + $fw - $pw, $y + self::mm( 1.2 ), $pw, self::mm( 3.4 ) );
					}
					$label = str_replace( array( '{PAGE_NUM}', '{PAGE_COUNT}' ), array( $n, $count ), (string) $c['page_label'] );
					$w     = $fm->getTextWidth( $label, $reg, 6.8 );
					$pdf->text( $right - $w, $y + self::mm( 1.6 ), $label, $reg, 6.8, $grey );
				}
				// Běžící záhlaví katalogu.
				if ( ! empty( $c['head'] ) && $n >= (int) $c['head']['from'] ) {
					$top = self::mm( 7.5 );
					if ( $logo ) {
						$pdf->image( $logo[0], $left, $top, $logo[1], $logo[2] );
					} else {
						// Text „GeoGastro.eu“ jako logo webu: název tmavě, koncovka doplňkovou barvou.
						$name = (string) $c['head']['name'];
						$dot  = strrpos( $name, '.' );
						$p1   = ( false !== $dot && $dot > 0 ) ? substr( $name, 0, $dot ) : $name;
						$p2   = ( false !== $dot && $dot > 0 ) ? substr( $name, $dot ) : '';
						$pdf->text( $left, $top + self::mm( 1.6 ), $p1, $bold, 13, $ink );
						if ( '' !== $p2 ) {
							$pdf->text( $left + $fm->getTextWidth( $p1, $bold, 13 ), $top + self::mm( 1.6 ), $p2, $bold, 13, $accent2 );
						}
					}
					$t  = (string) $c['head']['title'];
					$tw = $fm->getTextWidth( $t, $bold, 9 );
					$pdf->text( $right - $tw, $top + self::mm( 0.6 ), $t, $bold, 9, $ink );
					$m  = (string) $c['head']['meta'];
					$mw = $fm->getTextWidth( $m, $reg, 7 );
					$pdf->text( $right - $mw, $top + self::mm( 5.2 ), $m, $reg, 7, array( 0.33, 0.33, 0.33 ) );
					$y = $top + self::mm( 11.5 );
					$pdf->line( $left, $y, $right, $y, $line, 0.6 );
				}
			}
		);
	}
}
