<?php
/**
 * Minimální autoloader přibalených knihoven (dompdf 3.1.6 a závislosti) – bez Composeru.
 *
 * @package Bombora\PricelistExport
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( $class ) {
		static $map = null;
		if ( null === $map ) {
			$base = __DIR__;
			$map  = array(
				'Dompdf\\Cpdf'     => $base . '/dompdf/lib/Cpdf.php',
				'Dompdf\\'         => $base . '/dompdf/src/',
				'FontLib\\'        => $base . '/php-font-lib/src/FontLib/',
				'Svg\\'            => $base . '/php-svg-lib/src/Svg/',
				'Masterminds\\'    => $base . '/html5/src/',
				'Sabberworm\\CSS\\' => $base . '/php-css-parser/src/',
			);
		}
		if ( isset( $map[ $class ] ) && '\\' !== substr( $class, -1 ) ) {
			require $map[ $class ];
			return;
		}
		foreach ( $map as $prefix => $dir ) {
			if ( '\\' !== substr( $prefix, -1 ) ) {
				continue;
			}
			if ( 0 === strpos( $class, $prefix ) ) {
				$file = $dir . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
				if ( is_file( $file ) ) {
					require $file;
				}
				return;
			}
		}
	}
);
