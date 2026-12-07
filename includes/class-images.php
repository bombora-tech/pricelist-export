<?php
/**
 * Obrázky pro PDF: zmenšené JPEG kopie v mezipaměti (uploads/bombora-pricelist/img).
 * dompdf tak nečte 900px WebP originály – rychlejší export a menší PDF.
 *
 * @package Bombora\PricelistExport
 */

namespace Bombora\PricelistExport;

defined( 'ABSPATH' ) || exit;

final class Images {

	/** Pracovní složka v uploads. */
	public static function base_dir(): string {
		$u = wp_upload_dir( null, false );
		return trailingslashit( $u['basedir'] ) . 'bombora-pricelist';
	}

	public static function ensure_dirs(): void {
		$base = self::base_dir();
		foreach ( array( $base, $base . '/img', $base . '/tmp', $base . '/fonts' ) as $dir ) {
			if ( ! is_dir( $dir ) ) {
				wp_mkdir_p( $dir );
			}
			if ( ! file_exists( $dir . '/index.php' ) ) {
				@file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore
			}
		}
	}

	/**
	 * Cesta ke zmenšenému JPEG obrázku přílohy, nebo '' (chybí / nelze zpracovat).
	 *
	 * @param int  $attachment_id Příloha.
	 * @param int  $size          Delší strana v px.
	 * @param bool $keep_alpha    Logo: zachovat průhlednost (PNG).
	 */
	public static function prepared( int $attachment_id, int $size = 400, bool $keep_alpha = false ): string {
		if ( $attachment_id <= 0 ) {
			return '';
		}
		$src = get_attached_file( $attachment_id );
		if ( ! $src || ! is_readable( $src ) ) {
			return '';
		}
		$mime = (string) get_post_mime_type( $attachment_id );
		if ( 'image/svg+xml' === $mime ) {
			return $src; // dompdf vykreslí SVG přímo.
		}

		self::ensure_dirs();
		$ext  = $keep_alpha ? 'png' : 'jpg';
		$dest = self::base_dir() . '/img/' . $attachment_id . '-' . $size . '-' . (int) filemtime( $src ) . '.' . $ext;
		if ( is_readable( $dest ) ) {
			return $dest;
		}

		$editor = wp_get_image_editor( $src );
		if ( is_wp_error( $editor ) ) {
			return in_array( $mime, array( 'image/jpeg', 'image/png', 'image/gif' ), true ) ? $src : '';
		}
		$dim = $editor->get_size();
		if ( ! empty( $dim['width'] ) && ( $dim['width'] > $size || $dim['height'] > $size ) ) {
			$editor->resize( $size, $size, false );
		}
		if ( ! $keep_alpha && method_exists( $editor, 'set_quality' ) ) {
			$editor->set_quality( 82 );
		}

		// Průhlednost → bílé pozadí (JPEG). GD i Imagick editor.
		if ( ! $keep_alpha ) {
			$saved = self::save_flattened( $editor, $dest );
		} else {
			$saved = $editor->save( $dest, 'image/png' );
		}
		if ( is_wp_error( $saved ) || ! is_readable( $dest ) ) {
			return in_array( $mime, array( 'image/jpeg', 'image/png', 'image/gif' ), true ) ? $src : '';
		}
		return $dest;
	}

	/**
	 * Uloží JPEG s bílým pozadím místo průhlednosti.
	 *
	 * @param \WP_Image_Editor $editor Editor.
	 * @return mixed
	 */
	private static function save_flattened( $editor, string $dest ) {
		if ( $editor instanceof \WP_Image_Editor_GD ) {
			$tmp = $editor->save( $dest . '.png', 'image/png' );
			if ( is_wp_error( $tmp ) ) {
				return $tmp;
			}
			$im = @imagecreatefrompng( $dest . '.png' ); // phpcs:ignore
			@unlink( $dest . '.png' ); // phpcs:ignore
			if ( ! $im ) {
				return new \WP_Error( 'gd' );
			}
			$w  = imagesx( $im );
			$h  = imagesy( $im );
			$bg = imagecreatetruecolor( $w, $h );
			imagefill( $bg, 0, 0, imagecolorallocate( $bg, 255, 255, 255 ) );
			imagecopy( $bg, $im, 0, 0, 0, 0, $w, $h );
			$ok = imagejpeg( $bg, $dest, 82 );
			imagedestroy( $im );
			imagedestroy( $bg );
			return $ok ? true : new \WP_Error( 'gd' );
		}
		if ( $editor instanceof \WP_Image_Editor_Imagick ) {
			try {
				$ref = new \ReflectionProperty( $editor, 'image' );
				$ref->setAccessible( true );
				$img = $ref->getValue( $editor );
				if ( $img instanceof \Imagick ) {
					$img->setImageBackgroundColor( 'white' );
					$img = $img->mergeImageLayers( \Imagick::LAYERMETHOD_FLATTEN );
					$img->setImageFormat( 'jpeg' );
					$img->setImageCompressionQuality( 82 );
					return $img->writeImage( $dest ) ? true : new \WP_Error( 'imagick' );
				}
			} catch ( \Throwable $e ) { // phpcs:ignore
				// Fallback níže.
			}
		}
		return $editor->save( $dest, 'image/jpeg' );
	}

	/** Smazání dočasných souborů dompdf a mezipaměti obrázků. */
	public static function purge_tmp( bool $images = false ): void {
		$dirs = array( self::base_dir() . '/tmp' );
		if ( $images ) {
			$dirs[] = self::base_dir() . '/img';
		}
		foreach ( $dirs as $dir ) {
			foreach ( (array) glob( $dir . '/*' ) as $f ) {
				if ( $f && is_file( $f ) && 'index.php' !== basename( $f ) ) {
					@unlink( $f ); // phpcs:ignore
				}
			}
		}
	}
}
