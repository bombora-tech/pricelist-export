<?php
/**
 * HTML pro dompdf: ceník (tabulka) a katalog s fotkami ve stylech Mřížka / Řádky / Prezentace.
 * Jen CSS, které dompdf spolehlivě umí (tabulky, pevné výšky, position: fixed pro zápatí).
 *
 * @package Bombora\PricelistExport
 */

namespace Bombora\PricelistExport;

defined( 'ABSPATH' ) || exit;

final class Renderer {

	/** @var array<string,mixed> */
	private $opt;

	/** @var array<string,mixed> */
	private $s;

	/** @var array<string,string> */
	private $t;

	/**
	 * @param array<string,mixed> $opt Volby exportu.
	 */
	public function __construct( array $opt ) {
		$this->opt = $opt;
		$this->s   = Settings::get();
		$this->t   = I18n::strings( $opt['lang'] );
	}

	/**
	 * Celý HTML dokument.
	 *
	 * @param array<int,array{name:string,items:array<int,array<string,mixed>>}> $groups Skupiny.
	 */
	public function document( array $groups ): string {
		$is_cat = 'catalog' === $this->opt['type'];
		$title  = $is_cat ? $this->t['title_catalog'] : $this->t['title_table'];

		$h  = '<!DOCTYPE html><html lang="' . esc_attr( I18n::text_lang( $this->opt['lang'] ) ) . '"><head><meta charset="utf-8">';
		$h .= '<title>' . esc_html( $title ) . '</title><style>' . $this->css() . '</style></head><body class="' . ( $is_cat ? 'catalog style-' . esc_attr( $this->opt['style'] ) : 'table' . ( ( (int) $this->opt['col_size'] + (int) $this->opt['col_ean'] + (int) $this->opt['col_sku'] + (int) $this->opt['col_vat'] + (int) $this->opt['col_carton'] ) >= 2 ? ' cols-many' : '' ) ) . '">';

		if ( $is_cat && 'vintage' === $this->opt['style'] ) {
			$h .= '<div id="paper"><img src="' . esc_attr( BOMBORA_PLE_DIR . 'assets/pdf/paper.jpg' ) . '" alt=""></div>';
		}
		if ( $is_cat && ! empty( $this->opt['cover'] ) ) {
			$h .= $this->cover( $title );
		}

		if ( ! $is_cat || empty( $this->opt['cover'] ) ) {
			$h .= $this->header( $title );
		}

		if ( ! $groups ) {
			$h .= '<p class="empty">' . esc_html( $this->t['empty'] ) . '</p>';
		} elseif ( $is_cat ) {
			$h .= $this->catalog( $groups );
		} else {
			$h .= $this->table( $groups );
		}

		$h .= $this->note();
		$h .= '</body></html>';
		return $h;
	}

	/* ------------------------------------------------------------------ */
	/* Společné části                                                      */
	/* ------------------------------------------------------------------ */

	private function css(): string {
		$a  = $this->s['accent'];
		$at = $this->s['accent_text'];
		$top = 'catalog' === $this->opt['type'] ? '24mm' : '12mm';
		$first = ( 'catalog' === $this->opt['type'] && empty( $this->opt['cover'] ) && 'vintage' !== $this->opt['style'] ) ? '@page :first { margin-top: 12mm; }' : '';
		return '
@page { margin: ' . $top . ' 11mm 17mm 11mm; }
' . $first . '
* { box-sizing: border-box; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 8.2pt; color: #1f1f1f; line-height: 1.32; margin: 0; }
.muted { color: #6b6b6b; }
.accent { color: ' . $a . '; }
.num { text-align: right; white-space: nowrap; }

/* Hlavička první strany */
.hdr { width: 100%; border-collapse: collapse; margin-bottom: 3mm; }
.hdr td { vertical-align: middle; padding: 0; }
.hdr .logo img { height: 17mm; }
.hdr .logo .logo-text { font-size: 18pt; font-weight: bold; color: ' . $a . '; }
.hdr .right { text-align: right; }
.doc-title { font-size: 17pt; font-weight: bold; color: ' . $a . '; letter-spacing: .2pt; }
.doc-meta { font-size: 8.5pt; color: #555; margin-top: 1mm; }
.doc-meta b { color: #1f1f1f; }

.contacts { width: 100%; border-collapse: collapse; background: #f6f3f1; border-top: 2.2pt solid ' . $a . '; margin-bottom: 4mm; }
.ship { margin: -2.6mm 0 4mm; padding: 1.8mm 3mm; background: ' . $a . '; color: ' . $at . '; font-size: 8pt; font-weight: bold; }
.cover .ship { margin: 8mm auto 0; width: 150mm; text-align: center; font-size: 9pt; }
.contacts td { vertical-align: top; padding: 2.4mm 3mm; font-size: 7.6pt; line-height: 1.45; }
.contacts .co { font-weight: bold; font-size: 8.6pt; }
.contacts .order { text-align: right; }
.contacts .order .lbl { text-transform: uppercase; font-size: 6.6pt; letter-spacing: .6pt; color: #6b6b6b; }
.contacts .order .web { font-size: 12pt; font-weight: bold; color: ' . $a . '; }

/* Poznámka */
.note { margin-top: 5mm; padding: 2.6mm 3mm; border-left: 2.2pt solid ' . $a . '; background: #faf8f6; font-size: 7.4pt; color: #444; page-break-inside: avoid; }
.empty { padding: 10mm 0; text-align: center; color: #777; font-size: 11pt; }
.oos { display: inline-block; white-space: nowrap; font-size: 6.2pt; font-weight: bold; color: #a02020; border: .6pt solid #d9a0a0; padding: 0 1mm; margin-left: 1mm; text-transform: uppercase; letter-spacing: .3pt; }

/* ---------- Ceník (tabulka) ---------- */
table.pl { width: 100%; border-collapse: collapse; }
table.pl thead { display: table-header-group; }
table.pl th { background: ' . $a . '; color: ' . $at . '; font-size: 7pt; font-weight: bold; text-align: left; padding: 1.8mm 1.8mm; text-transform: uppercase; letter-spacing: .3pt; }
table.pl th.num { text-align: right; }
table.pl td { padding: 1.35mm 1.8mm; border-bottom: .5pt solid #e6e0db; vertical-align: middle; }
table.pl tr.alt td { background: #fbf9f7; }
table.pl tr { page-break-inside: avoid; }
table.pl td.brand { font-weight: bold; }
table.pl th.w-brand { width: 17%; }
table.pl th.w-ean { width: 13%; }
table.pl th.w-sku { width: 9%; }
table.pl th.w-carton { width: 7%; }
table.pl th.w-size { width: 9%; }
table.pl th.w-vat { width: 6%; }
table.pl th.w-price { width: 13%; }
body.cols-many table.pl th.w-price { width: 11.5%; }
body.cols-many table.pl th.w-brand { width: 13%; }
table.pl td.price { font-weight: bold; }
table.pl td.incl { color: #555; }
table.pl td.code { font-size: 7pt; color: #555; white-space: nowrap; }
table.pl tr.cat td { background: #efe8e3; color: ' . $a . '; font-weight: bold; font-size: 8.8pt; padding: 2mm 1.8mm 1.6mm; border-bottom: 1pt solid ' . $a . '; text-transform: uppercase; letter-spacing: .4pt; }
table.pl tr.oosrow td { color: #8a8a8a; }

/* ---------- Katalog: společné ---------- */
.cat-title { margin: 0 0 3mm 0; padding: 0 0 1.4mm 0; border-bottom: 1.4pt solid ' . $a . '; font-size: 12.5pt; font-weight: bold; color: ' . $a . '; text-transform: uppercase; letter-spacing: .5pt; page-break-after: avoid; }
.cat-title .cnt { font-size: 7.4pt; color: #888; font-weight: normal; text-transform: none; letter-spacing: 0; }
.group { margin-bottom: 5mm; }
.group.break { page-break-before: always; }
.group.first { page-break-before: auto; }
.brandline { font-size: 6.8pt; font-weight: bold; color: ' . $a . '; text-transform: uppercase; letter-spacing: .5pt; }
.pname { font-weight: bold; font-size: 8.6pt; line-height: 1.25; }
.pdesc { font-size: 7pt; color: #555; line-height: 1.35; }
.params { font-size: 6.9pt; color: #666; }
.params b { color: #1f1f1f; }
.pexcl { font-size: 11pt; font-weight: bold; color: #1f1f1f; }
.pexcl .l, .pincl .l { font-size: 6.4pt; font-weight: normal; color: #777; }
.pincl { font-size: 7.6pt; color: #444; }
.imgbox { text-align: center; }
.noimg { background: #f3efec; color: #b8aca3; text-align: center; font-size: 7pt; }

/* Mřížka – 3 sloupce */
table.grid { width: 100%; border-collapse: collapse; margin: 0 0 2.4mm; page-break-inside: avoid; }
table.grid td.cell { width: 33.33%; vertical-align: top; padding: 0 1.6mm; }
table.grid td.cell.first { padding-left: 0; }
table.grid td.cell.last { padding-right: 0; }
table.grid div.card { border: .6pt solid #e3dcd6; padding: 2mm 2.4mm; }
table.grid .imgbox { height: 30mm; }
table.grid .imgbox img { width: 30mm; height: 30mm; }
table.grid .noimg { height: 30mm; line-height: 30mm; }
table.grid .pname { height: 9mm; overflow: hidden; margin-top: 1mm; }
table.grid .pdesc { height: 12.9mm; overflow: hidden; margin-top: 1mm; }
table.grid .params { margin-top: 1.2mm; height: 3.6mm; }
table.grid .prices { margin-top: 1.4mm; border-top: .5pt solid #ece6e1; padding-top: 1.4mm; }

/* Řádky – 1 produkt na řádek */
table.list { width: 100%; border-collapse: collapse; page-break-inside: avoid; border-bottom: .5pt solid #e3dcd6; }
table.list td { vertical-align: top; padding: 2.2mm 0; }
table.list td.img { width: 32mm; }
table.list .imgbox img { width: 29mm; height: 29mm; }
table.list .noimg { width: 29mm; height: 29mm; line-height: 29mm; }
table.list td.info { padding-left: 2mm; padding-right: 3mm; }
table.list .pname { font-size: 9.4pt; margin: .4mm 0 1mm; }
table.list .pdesc { margin-bottom: 1.2mm; }
table.list td.pbox { width: 37mm; text-align: right; background: #faf7f5; padding: 2.4mm 2.6mm; }
table.list .pexcl { font-size: 12pt; }

/* Prezentace – 2 sloupce, velké foto, cenový pruh */
table.show { width: 100%; border-collapse: collapse; margin: 0 0 3.4mm; page-break-inside: avoid; }
table.show td.cell { width: 50%; vertical-align: top; padding: 0 1.8mm; }
table.show td.cell.first { padding-left: 0; }
table.show td.cell.last { padding-right: 0; }
table.show div.card { border: .6pt solid #e3dcd6; }
table.show .inner { padding: 3mm 3.4mm 2.4mm; }
table.show .imgbox { height: 55mm; padding-top: 3mm; }
table.show .imgbox img { width: 52mm; height: 52mm; }
table.show .noimg { height: 55mm; line-height: 55mm; }
table.show .pname { font-size: 10pt; height: 10.4mm; overflow: hidden; margin-top: .6mm; }
table.show .pdesc { font-size: 7.4pt; height: 14mm; overflow: hidden; margin-top: 1.2mm; }
table.show .params { margin-top: 1.4mm; }
table.show .band { background: ' . $a . '; color: ' . $at . '; padding: 2mm 3.4mm; }
table.show .band table { width: 100%; border-collapse: collapse; }
table.show .band td { padding: 0; vertical-align: bottom; color: ' . $at . '; }
table.show .band .pexcl, table.show .band .pincl, table.show .band .l { color: ' . $at . '; }
table.show .band .pexcl { font-size: 13pt; }


/* Vintage – papír, produkty střídavě vlevo/vpravo, cenový štítek */
#paper { position: fixed; top: -24mm; left: -11mm; width: 210mm; height: 297mm; z-index: -1; }
#paper img { width: 210mm; height: 297mm; }
body.style-vintage { color: #4a3a2c; }
body.style-vintage .cover .ctitle, body.style-vintage .cover .cweb { color: #5a3d22; }
.vcat { text-align: center; font-size: 13pt; font-weight: bold; color: #5a3d22; letter-spacing: 1.6pt; text-transform: uppercase; margin: 1mm 0 3mm; padding: 1.6mm 0; border-top: .8pt solid #a07c4e; border-bottom: .8pt solid #a07c4e; page-break-after: avoid; }
table.vt { width: 100%; border-collapse: collapse; page-break-inside: avoid; margin-bottom: 2mm; }
table.vt td { vertical-align: middle; padding: 0; }
table.vt td.vimg { width: 34%; text-align: center; }
table.vt td.vtxt { padding: 0 4mm; }
table.vt.flip td.vtxt { padding: 0 4mm 0 2mm; }
.vimgbox { position: relative; height: 58mm; text-align: center; }
.vimgbox img.prod { width: 57mm; height: 57mm; margin-top: .5mm; }
.vimgbox img.stamp { position: absolute; top: 1mm; left: 1mm; width: 21mm; height: 21mm; }
.vimgbox .noimg { height: 57mm; line-height: 57mm; background: transparent; }
.vtitle { padding: 1.2mm 3mm 1.2mm 4mm; border-left: 1.4pt solid #8a6a43; background-image: url(' . esc_attr( BOMBORA_PLE_DIR . 'assets/pdf/band-l.png' ) . '); background-repeat: no-repeat; background-position: left top; }
.vname { font-size: 13pt; font-weight: bold; color: #3e2a1c; text-transform: uppercase; letter-spacing: .4pt; line-height: 1.15; }
.vsub { font-size: 8.4pt; color: #5a4632; margin-top: .4mm; }
.vbrand { font-size: 7pt; color: #8a6a43; text-transform: uppercase; letter-spacing: .8pt; font-weight: bold; margin-bottom: .6mm; }
.vdesc { font-size: 8.1pt; line-height: 1.38; color: #4a3a2c; margin: 2mm 0 1.6mm 4mm; }
.vrule { border-top: 1pt solid #8a6a43; width: 62%; margin: 0 0 1.6mm 4mm; }
.vrule.full { width: auto; margin-right: 0; }
.vparams { font-size: 8.2pt; line-height: 1.45; margin: 0 0 2mm 4mm; color: #4a3a2c; }
.vparams b, .vfoot b { color: #3e2a1c; }
table.vfoot { width: 100%; border-collapse: collapse; margin-left: 4mm; }
table.vfoot td { vertical-align: middle; font-size: 8.2pt; line-height: 1.4; padding: 0; }
table.vfoot td.r { text-align: right; }
table.badge { border-collapse: separate; border-spacing: 0; margin-left: auto; }
table.badge td { padding: .9mm 2.2mm; font-weight: bold; border: 1pt solid #a8834f; }
table.badge td.cur { background: #b08d57; color: #fff8ea; font-size: 9pt; border-radius: 2mm 0 0 2mm; border-right: 0; }
table.badge td.val { background: #f1e3c4; color: #5a3d22; font-size: 13.5pt; border-radius: 0 2mm 2mm 0; }
.vvat { font-size: 7pt; color: #6b5640; margin-top: .8mm; text-align: right; }
.voos { display: inline-block; font-size: 6.6pt; font-weight: bold; color: #a02020; border: .7pt solid #a02020; padding: .2mm 1.2mm; text-transform: uppercase; margin-left: 2mm; }

/* Titulní strana */
.cover { text-align: center; padding-top: 34mm; }
.pbreak { page-break-before: always; height: 0; }
.cover .logo img { height: 34mm; }
.cover .logo .logo-text { font-size: 30pt; font-weight: bold; color: ' . $a . '; }
.cover .ctitle { font-size: 26pt; font-weight: bold; color: ' . $a . '; margin-top: 16mm; letter-spacing: .4pt; }
.cover .cline { width: 30mm; height: 1.6pt; background: ' . $a . '; margin: 5mm auto; }
.cover .csub { font-size: 10.5pt; color: #555; }
.cover .cweb { font-size: 15pt; font-weight: bold; color: ' . $a . '; margin-top: 22mm; }
.cover .cbox { margin: 8mm auto 0; width: 120mm; border-top: .6pt solid #d9d2cc; padding-top: 4mm; font-size: 8.4pt; color: #444; line-height: 1.6; }
';
	}

	/**
	 * Záhlaví/zápatí kreslené na každou stranu (Pdf::render) – umí vynechat titulní stranu.
	 *
	 * @return array<string,mixed>
	 */
	public function chrome(): array {
		$s      = $this->s;
		$is_cat = 'catalog' === $this->opt['type'];
		$cover  = $is_cat && ! empty( $this->opt['cover'] );
		$meta   = sprintf(
			'%s %s  ·  %s  ·  %s',
			$this->t['valid_from'],
			I18n::date( $this->opt['valid_from'], $this->opt['lang'] ),
			sprintf( $this->t['prices_in'], $this->opt['currency'] ),
			$this->t['per_piece']
		);
		return array(
			'accent'      => (string) $s['accent'],
			'footer'      => implode( '   |   ', array_filter( array( $s['company'], $s['web'], $s['email'], $s['phone'] ) ) ),
			'page_label'  => $this->t['page'],
			'footer_from' => $cover ? 2 : 1,
			'head'        => $is_cat ? array(
				'from'  => 2,
				'logo'  => Images::prepared( (int) $s['logo_id'], 400, true ),
				'name'  => (string) $s['company'],
				'title' => $this->t['title_catalog'],
				'meta'  => $meta,
			) : null,
		);
	}

	private function logo_html( int $size, string $class = 'logo' ): string {
		$path = Images::prepared( (int) $this->s['logo_id'], $size, true );
		if ( $path ) {
			return '<span class="' . esc_attr( $class ) . '"><img src="' . esc_attr( $path ) . '" alt=""></span>';
		}
		return '<span class="' . esc_attr( $class ) . '"><span class="logo-text">' . esc_html( $this->s['company'] ) . '</span></span>';
	}

	private function meta_line(): string {
		$parts = array(
			$this->t['valid_from'] . ' <b>' . esc_html( I18n::date( $this->opt['valid_from'], $this->opt['lang'] ) ) . '</b>',
			sprintf( esc_html( $this->t['prices_in'] ), '<b>' . esc_html( $this->opt['currency'] ) . '</b>' ),
			esc_html( $this->t['per_piece'] ),
		);
		return implode( ' &nbsp;·&nbsp; ', $parts );
	}

	/** Hlavička první strany: logo, název dokumentu, kontakty. */
	private function header( string $title ): string {
		$h  = '<table class="hdr"><tr><td class="logo">' . $this->logo_html( 600 ) . '</td>';
		$h .= '<td class="right"><div class="doc-title">' . esc_html( $title ) . '</div><div class="doc-meta">' . $this->meta_line() . '</div></td></tr></table>';
		$h .= $this->contacts();
		return $h;
	}

	private function contacts(): string {
		$s = $this->s;
		$t = $this->t;

		$c1 = '<div class="co">' . esc_html( $s['company'] ) . '</div>';
		if ( '' !== trim( $s['address'] ) ) {
			$c1 .= nl2br( esc_html( trim( $s['address'] ) ) ) . '<br>';
		}
		$ids = array();
		if ( '' !== $s['ico'] ) {
			$ids[] = esc_html( $t['ico'] . ': ' . $s['ico'] );
		}
		if ( '' !== $s['dic'] ) {
			$ids[] = esc_html( $t['dic'] . ': ' . $s['dic'] );
		}
		$c1 .= implode( ' &nbsp;·&nbsp; ', $ids );

		$c2 = array();
		if ( '' !== $s['contact_person'] ) {
			$c2[] = esc_html( $t['contact'] . ': ' . $s['contact_person'] );
		}
		if ( '' !== $s['phone'] ) {
			$c2[] = esc_html( $t['phone'] . ': ' . $s['phone'] );
		}
		if ( '' !== $s['email'] ) {
			$c2[] = esc_html( $t['email'] . ': ' . $s['email'] );
		}
		$bank = 'EUR' === $this->opt['currency'] ? $s['bank_eur'] : $s['bank_czk'];
		if ( '' !== $bank ) {
			$c2[] = esc_html( $t['bank'] . ': ' . $bank );
		}

		$h  = '<table class="contacts"><tr><td>' . $c1 . '</td><td>' . implode( '<br>', $c2 ) . '</td>';
		$h .= '<td class="order">' . ( '' !== $s['web'] ? '<div class="lbl">' . esc_html( $t['order_online'] ) . '</div><div class="web">' . esc_html( $s['web'] ) . '</div>' : '' ) . '</td></tr></table>';
		$ship = $this->shipping();
		if ( '' !== $ship ) {
			$h .= '<div class="ship">' . $ship . '</div>';
		}
		return $h;
	}

	private function cover( string $title ): string {
		$s   = $this->s;
		$h   = '<div class="cover">' . $this->logo_html( 900 );
		$h  .= '<div class="ctitle">' . esc_html( $title ) . '</div><div class="cline"></div>';
		$h  .= '<div class="csub">' . $this->meta_line() . '</div>';
		if ( '' !== $s['web'] ) {
			$h .= '<div class="cweb">' . esc_html( $s['web'] ) . '</div>';
		}
		$box = array( '<b>' . esc_html( $s['company'] ) . '</b>' );
		if ( '' !== trim( $s['address'] ) ) {
			$box[] = esc_html( preg_replace( '/\s*\n\s*/', ', ', trim( $s['address'] ) ) );
		}
		$ids = array_filter(
			array(
				'' !== $s['ico'] ? $this->t['ico'] . ': ' . $s['ico'] : '',
				'' !== $s['dic'] ? $this->t['dic'] . ': ' . $s['dic'] : '',
			)
		);
		if ( $ids ) {
			$box[] = esc_html( implode( ' · ', $ids ) );
		}
		$con = array_filter( array( $s['contact_person'], $s['phone'], $s['email'] ) );
		if ( $con ) {
			$box[] = esc_html( implode( ' · ', $con ) );
		}
		$ship = $this->shipping();
		if ( '' !== $ship ) {
			$h .= '<div class="ship">' . $ship . '</div>';
		}
		$h .= '<div class="cbox">' . implode( '<br>', $box ) . '</div></div><div class="pbreak"></div>';
		return $h;
	}

	/** Text o dopravě v jazyce exportu (escapovaný HTML). */
	private function shipping(): string {
		$key = 'cs' === I18n::text_lang( $this->opt['lang'] ) ? 'ship_cs' : 'ship_en';
		$txt = trim( (string) $this->s[ $key ] );
		return '' === $txt ? '' : nl2br( esc_html( $txt ) );
	}

	private function note(): string {
		$key  = 'cs' === I18n::text_lang( $this->opt['lang'] ) ? 'note_cs' : 'note_en';
		$note = trim( (string) $this->s[ $key ] );
		if ( '' === $note ) {
			return '';
		}
		$note = str_replace( '%web%', (string) $this->s['web'], $note );
		return '<div class="note">' . nl2br( esc_html( $note ) ) . '</div>';
	}

	private function money( float $v ): string {
		return esc_html( I18n::money( $v, $this->opt['currency'], $this->opt['lang'] ) );
	}

	private function carton_text( int $n ): string {
		return $n > 0 ? $n . "\u{00A0}" . $this->t['pcs'] : '–';
	}

	/* ------------------------------------------------------------------ */
	/* Ceník – tabulka                                                     */
	/* ------------------------------------------------------------------ */

	/**
	 * @param array<int,array{name:string,items:array<int,array<string,mixed>>}> $groups Skupiny.
	 */
	private function table( array $groups ): string {
		$o = $this->opt;
		$t = $this->t;

		$cols = '<th class="w-brand">' . esc_html( $t['brand'] ) . '</th><th>' . esc_html( $t['name'] ) . '</th>';
		$n    = 2;
		if ( $o['col_size'] ) {
			$cols .= '<th class="num w-size">' . esc_html( $t['size'] ) . '</th>';
			++$n;
		}
		if ( $o['col_ean'] ) {
			$cols .= '<th class="w-ean">' . esc_html( $t['ean'] ) . '</th>';
			++$n;
		}
		if ( $o['col_sku'] ) {
			$cols .= '<th class="w-sku">' . esc_html( $t['sku'] ) . '</th>';
			++$n;
		}
		$cols .= '<th class="num w-carton">' . esc_html( $t['carton'] ) . '</th>';
		if ( $o['col_vat'] ) {
			$cols .= '<th class="num w-vat">' . esc_html( $t['vat'] ) . '</th>';
			++$n;
		}
		$cols .= '<th class="num w-price">' . esc_html( $t['excl'] ) . '</th><th class="num w-price">' . esc_html( $t['incl'] ) . '</th>';
		$n    += 3;
		if ( $o['col_carton'] ) {
			$cols .= '<th class="num w-price">' . esc_html( $t['per_carton'] ) . '</th>';
			++$n;
		}

		$h = '<table class="pl"><thead><tr>' . $cols . '</tr></thead><tbody>';
		foreach ( $groups as $g ) {
			if ( '' !== $g['name'] ) {
				$h .= '<tr class="cat"><td colspan="' . (int) $n . '">' . esc_html( $g['name'] ) . '</td></tr>';
			}
			$i = 0;
			foreach ( $g['items'] as $it ) {
				$cls = array();
				if ( $i++ % 2 ) {
					$cls[] = 'alt';
				}
				if ( ! $it['in_stock'] ) {
					$cls[] = 'oosrow';
				}
				$h .= '<tr class="' . esc_attr( implode( ' ', $cls ) ) . '">';
				$h .= '<td class="brand">' . esc_html( $it['brand'] ) . '</td>';
				$h .= '<td>' . esc_html( '' !== $it['brand'] ? $it['name'] : $it['title'] ) . ( $it['in_stock'] ? '' : ' <span class="oos">' . esc_html( $t['out_of_stock'] ) . '</span>' ) . '</td>';
				if ( $o['col_size'] ) {
					$h .= '<td class="num">' . esc_html( $it['size'] ) . '</td>';
				}
				if ( $o['col_ean'] ) {
					$h .= '<td class="code">' . esc_html( $it['ean'] ) . '</td>';
				}
				if ( $o['col_sku'] ) {
					$h .= '<td class="code">' . esc_html( $it['sku'] ) . '</td>';
				}
				$h .= '<td class="num">' . esc_html( $this->carton_text( (int) $it['carton'] ) ) . '</td>';
				if ( $o['col_vat'] ) {
					$h .= '<td class="num">' . esc_html( I18n::percent( (float) $it['vat'], $o['lang'] ) ) . '</td>';
				}
				$h .= '<td class="num price">' . $this->money( (float) $it['excl'] ) . '</td>';
				$h .= '<td class="num incl">' . $this->money( (float) $it['incl'] ) . '</td>';
				if ( $o['col_carton'] ) {
					$h .= '<td class="num">' . ( $it['carton'] > 0 ? $this->money( (float) $it['excl'] * (int) $it['carton'] ) : '–' ) . '</td>';
				}
				$h .= '</tr>';
			}
		}
		$h .= '</tbody></table>';
		return $h;
	}

	/* ------------------------------------------------------------------ */
	/* Katalog                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * @param array<int,array{name:string,items:array<int,array<string,mixed>>}> $groups Skupiny.
	 */
	private function catalog( array $groups ): string {
		$style = $this->opt['style'];
		$h     = '';
		$first = true;
		foreach ( $groups as $g ) {
			$cls = 'group' . ( ! empty( $this->opt['cat_break'] ) ? ' break' : '' ) . ( $first ? ' first' : '' );
			$h  .= '<div class="' . esc_attr( $cls ) . '">';
			if ( '' !== $g['name'] && 'vintage' === $style ) {
				$h .= '<div class="vcat">' . esc_html( $g['name'] ) . '</div>';
			} elseif ( '' !== $g['name'] ) {
				$h .= '<div class="cat-title">' . esc_html( $g['name'] ) . ' <span class="cnt">(' . esc_html( sprintf( $this->t['products'], count( $g['items'] ) ) ) . ')</span></div>';
			}
			if ( 'vintage' === $style ) {
				foreach ( $g['items'] as $i => $it ) {
					$h .= $this->vintage_row( $it, 1 === $i % 2 );
				}
			} elseif ( 'list' === $style ) {
				foreach ( $g['items'] as $it ) {
					$h .= $this->list_row( $it );
				}
			} else {
				$per = 'showcase' === $style ? 2 : 3;
				foreach ( array_chunk( $g['items'], $per ) as $row ) {
					$h .= '<table class="' . ( 'showcase' === $style ? 'show' : 'grid' ) . '"><tr>';
					for ( $i = 0; $i < $per; $i++ ) {
						$pos = ( 0 === $i ? ' first' : '' ) . ( $per - 1 === $i ? ' last' : '' );
						$h  .= '<td class="cell' . $pos . '">';
						if ( isset( $row[ $i ] ) ) {
							$h .= '<div class="card">' . ( 'showcase' === $style ? $this->show_card( $row[ $i ] ) : $this->grid_card( $row[ $i ] ) ) . '</div>';
						}
						$h .= '</td>';
					}
					$h .= '</tr></table>';
				}
			}
			$h    .= '</div>';
			$first = false;
		}
		return $h;
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function img( array $it, int $px ): string {
		$path = Images::prepared( (int) $it['image_id'], $px );
		if ( ! $path ) {
			return '<div class="noimg">–</div>';
		}
		return '<div class="imgbox"><img src="' . esc_attr( $path ) . '" alt=""></div>';
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function name_html( array $it, bool $oos = false ): string {
		$h = '';
		// Prázdný řádek značky drží zarovnání karet v řadě.
		$h .= '<div class="brandline">' . ( '' !== $it['brand'] ? esc_html( $it['brand'] ) : '&nbsp;' )
			. ( $oos && ! $it['in_stock'] ? ' <span class="oos">' . esc_html( $this->t['out_of_stock'] ) . '</span>' : '' ) . '</div>';
		$h .= '<div class="pname">' . esc_html( '' !== $it['brand'] ? $it['name'] : $it['title'] ) . '</div>';
		return $h;
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function params_html( array $it, bool $long = false ): string {
		$p = array();
		if ( ! empty( $this->opt['col_size'] ) && '' !== $it['size'] ) {
			$p[] = '<b>' . esc_html( $it['size'] ) . '</b>';
		}
		$p[] = esc_html( $this->t['carton_long'] ) . ': <b>' . esc_html( $this->carton_text( (int) $it['carton'] ) ) . '</b>';
		if ( $long && ! empty( $this->opt['col_ean'] ) && '' !== $it['ean'] ) {
			$p[] = esc_html( $this->t['ean'] ) . ': ' . esc_html( $it['ean'] );
		}
		if ( $long && ! empty( $this->opt['col_sku'] ) && '' !== $it['sku'] ) {
			$p[] = esc_html( $this->t['sku'] ) . ': ' . esc_html( $it['sku'] );
		}
		if ( $long && ! $it['in_stock'] ) {
			$p[] = '<span class="oos">' . esc_html( $this->t['out_of_stock'] ) . '</span>';
		}
		return '<div class="params">' . implode( ' &nbsp;·&nbsp; ', $p ) . '</div>';
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function prices_html( array $it ): string {
		$t = $this->t;
		$h = '<div class="pexcl">' . $this->money( (float) $it['excl'] ) . ' <span class="l">' . esc_html( $t['excl_s'] ) . '</span></div>';
		$h .= '<div class="pincl">' . $this->money( (float) $it['incl'] ) . ' <span class="l">' . esc_html( $t['incl_s'] ) . '</span></div>';
		if ( ! empty( $this->opt['col_carton'] ) && $it['carton'] > 0 ) {
			$h .= '<div class="pincl"><span class="l">' . esc_html( $t['per_carton'] ) . ':</span> ' . $this->money( (float) $it['excl'] * (int) $it['carton'] ) . '</div>';
		}
		return $h;
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function grid_card( array $it ): string {
		$h  = $this->img( $it, 360 );
		$h .= $this->name_html( $it, true );
		$h .= '<div class="pdesc">' . esc_html( Data::excerpt( $it['desc'], 95 ) ) . '</div>';
		$h .= $this->params_html( $it );
		$h .= '<div class="prices">' . $this->prices_html( $it ) . '</div>';
		return $h;
	}

	/**
	 * Styl Vintage: foto s razítkem a text, střídavě vlevo a vpravo.
	 *
	 * @param array<string,mixed> $it   Položka.
	 * @param bool                $flip Foto vpravo.
	 */
	private function vintage_row( array $it, bool $flip ): string {
		$t    = $this->t;
		$lang = $this->opt['lang'];

		// Název: první část názvu (vč. značky) velkým písmem, zbytek jako podtitul.
		$full  = '' !== $it['brand'] ? trim( $it['brand'] . ' ' . $it['name'] ) : $it['title'];
		$parts = preg_split( '/\s+[–—-]\s+/u', $full );
		$main  = is_array( $parts ) ? (string) array_shift( $parts ) : $full;
		$sub   = is_array( $parts ) ? implode( ' – ', $parts ) : '';
		if ( '' !== $it['brand'] && 0 === mb_stripos( $main, $it['brand'] . ' ' ) ) {
			$brand = $it['brand'];
			$main  = trim( mb_substr( $main, mb_strlen( $brand ) ) );
		} else {
			$brand = '';
		}

		$path = Images::prepared( (int) $it['image_id'], 520, false, true );
		$img  = '<div class="vimgbox">';
		if ( ! empty( $this->opt['stamp'] ) && ! empty( $it['georgia'] ) ) {
			$img .= '<img class="stamp" src="' . esc_attr( BOMBORA_PLE_DIR . 'assets/pdf/stamp-georgia.png' ) . '" alt="">';
		}
		$img .= $path ? '<img class="prod" src="' . esc_attr( $path ) . '" alt="">' : '<div class="noimg">–</div>';
		$img .= '</div>';

		$txt  = '<div class="vtitle">';
		if ( '' !== $brand ) {
			$txt .= '<div class="vbrand">' . esc_html( $brand ) . '</div>';
		}
		$txt .= '<div class="vname">' . esc_html( $main ) . '</div>';
		if ( '' !== $sub ) {
			$txt .= '<div class="vsub">' . esc_html( $sub ) . '</div>';
		}
		$txt .= '</div>';
		if ( '' !== $it['desc'] ) {
			$txt .= '<div class="vdesc">' . esc_html( Data::excerpt( $it['desc'], 190 ) ) . '</div>';
		}
		$params = (array) $it['params'];
		if ( ! empty( $this->opt['col_ean'] ) && '' !== $it['ean'] ) {
			$params[] = array( $t['ean'], $it['ean'] );
		}
		if ( ! empty( $this->opt['col_sku'] ) && '' !== $it['sku'] ) {
			$params[] = array( $t['sku'], $it['sku'] );
		}
		if ( $params ) {
			$txt .= '<div class="vrule"></div><div class="vparams">';
			$rows = array();
			foreach ( $params as $p ) {
				$rows[] = '<b>' . esc_html( $p[0] ) . '</b> ' . esc_html( $p[1] );
			}
			$txt .= implode( '<br>', $rows ) . '</div>';
		}
		$txt .= '<div class="vrule full"></div>';

		$left = array();
		if ( '' !== $it['size'] ) {
			$is_w   = (bool) preg_match( '/\d\s*(g|kg)\b/iu', $it['size'] );
			$left[] = '<b>' . esc_html( $is_w ? $t['weight'] : $t['volume'] ) . '</b> ' . esc_html( $it['size'] );
		}
		$left[] = '<b>' . esc_html( $t['carton_long'] ) . '</b> ' . esc_html( $this->carton_text( (int) $it['carton'] ) )
			. ( $it['in_stock'] ? '' : '<span class="voos">' . esc_html( $t['out_of_stock'] ) . '</span>' );

		$badge  = '<table class="badge"><tr><td class="cur">' . esc_html( $this->opt['currency'] ) . '</td><td class="val">' . esc_html( I18n::number( (float) $it['excl'], $lang ) ) . '</td></tr></table>';
		$badge .= '<div class="vvat">' . esc_html( $t['excl_s'] ) . ' · ' . esc_html( $t['incl_s'] ) . ' ' . $this->money( (float) $it['incl'] ) . '</div>';
		if ( ! empty( $this->opt['col_carton'] ) && $it['carton'] > 0 ) {
			$badge .= '<div class="vvat">' . esc_html( $t['per_carton'] ) . ': ' . $this->money( (float) $it['excl'] * (int) $it['carton'] ) . '</div>';
		}
		$txt .= '<table class="vfoot"><tr><td>' . implode( '<br>', $left ) . '</td><td class="r">' . $badge . '</td></tr></table>';

		$img_td = '<td class="vimg">' . $img . '</td>';
		$txt_td = '<td class="vtxt">' . $txt . '</td>';
		return '<table class="vt' . ( $flip ? ' flip' : '' ) . '"><tr>' . ( $flip ? $txt_td . $img_td : $img_td . $txt_td ) . '</tr></table>';
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function list_row( array $it ): string {
		$h  = '<table class="list"><tr><td class="img">' . $this->img( $it, 300 ) . '</td>';
		$h .= '<td class="info">' . $this->name_html( $it ) . '<div class="pdesc">' . esc_html( Data::excerpt( $it['desc'], 330 ) ) . '</div>' . $this->params_html( $it, true ) . '</td>';
		$h .= '<td class="pbox">' . $this->prices_html( $it ) . '</td></tr></table>';
		return $h;
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function show_card( array $it ): string {
		$h  = $this->img( $it, 520 ) . '<div class="inner">';
		$h .= $this->name_html( $it );
		$h .= '<div class="pdesc">' . esc_html( Data::excerpt( $it['desc'], 230 ) ) . '</div>';
		$h .= $this->params_html( $it, true ) . '</div>';
		$h .= '<div class="band"><table><tr><td>' . '<div class="pexcl">' . $this->money( (float) $it['excl'] ) . ' <span class="l">' . esc_html( $this->t['excl_s'] ) . '</span></div></td>';
		$h .= '<td class="num"><div class="pincl">' . $this->money( (float) $it['incl'] ) . ' <span class="l">' . esc_html( $this->t['incl_s'] ) . '</span></div></td></tr></table></div>';
		return $h;
	}
}
