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

		$h .= $this->legend( $groups );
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
		$a   = $this->s['accent'];
		$at  = $this->s['accent_text'];
		$a2  = $this->s['accent2'];
		$ink = $this->s['ink'];
		$top = 'catalog' === $this->opt['type'] ? '24mm' : '12mm';
		$first = ( 'catalog' === $this->opt['type'] && empty( $this->opt['cover'] ) && 'vintage' !== $this->opt['style'] ) ? '@page :first { margin-top: 12mm; }' : '';
		return '
@page { margin: ' . $top . ' 11mm 17mm 11mm; }
' . $first . '
* { box-sizing: border-box; }
body { font-family: "Manrope", "DejaVu Sans", sans-serif; font-size: 8.2pt; color: ' . $ink . '; line-height: 1.38; margin: 0; }
.muted { color: #5d6b75; }
.accent { color: ' . $a . '; }
.num { text-align: right; white-space: nowrap; }
.w1 { color: ' . $ink . '; }
.w2 { color: ' . $a2 . '; }
a.wa { color: inherit; text-decoration: none; }
.pair { display: inline-block; }

/* Hlavička první strany – jako web: zaoblené panely, Manrope */
.hdr { width: 100%; border-collapse: collapse; margin-bottom: 3.4mm; }
.hdr td { vertical-align: middle; padding: 0; }
.hdr .logo img { height: 15mm; }
.logo-text { font-size: 18pt; font-weight: bold; }
.hdr .right { text-align: right; }
.doc-title { font-size: 17pt; font-weight: bold; color: ' . $ink . '; }
.doc-meta { font-size: 8.2pt; color: #5d6b75; margin-top: 1mm; }
.doc-meta b { color: ' . $ink . '; }

.cwrap { background: #eef3f4; border-radius: 3.6mm; padding: 1mm 1.4mm; margin-bottom: 2.4mm; }
.contacts { width: 100%; border-collapse: collapse; }
.contacts td { vertical-align: top; padding: 2.2mm 2.6mm; font-size: 7.6pt; line-height: 1.5; color: #3b4a55; }
.contacts .co { font-weight: bold; font-size: 8.8pt; color: ' . $ink . '; }
.contacts .order { text-align: right; vertical-align: middle; }
.contacts .order .lbl { font-size: 6.8pt; color: #5d6b75; }
.contacts .order .web { font-size: 13pt; font-weight: bold; }
.ship { margin: 0 0 4mm; padding: 1.8mm 4mm; background: ' . $a . '; color: ' . $at . '; font-size: 8pt; font-weight: bold; border-radius: 3.6mm; }
.cover .ship { margin: 8mm auto 0; width: 150mm; text-align: center; font-size: 9pt; border-radius: 5mm; }

/* Poznámka */
.note { margin-top: 5mm; padding: 2.8mm 3.6mm; background: #eef3f4; border-radius: 3.6mm; font-size: 7.4pt; color: #3b4a55; page-break-inside: avoid; }
.empty { padding: 10mm 0; text-align: center; color: #5d6b75; font-size: 11pt; }
.oos { display: inline-block; white-space: nowrap; font-size: 6.2pt; font-weight: bold; color: ' . $a2 . '; background: #fdeaed; padding: .3mm 1.6mm; margin-left: 1mm; border-radius: 1.6mm; }
.tag { display: inline-block; background: #e3f2f0; color: ' . $a . '; font-weight: bold; border-radius: 1.6mm; padding: .3mm 1.6mm; }

/* ---------- Ceník (tabulka) ---------- */
table.pl { width: 100%; border-collapse: separate; border-spacing: 0; }
table.pl thead { display: table-header-group; }
table.pl th { background: ' . $a . '; color: ' . $at . '; font-size: 7.2pt; font-weight: bold; text-align: left; padding: 2mm 2mm; }
table.pl th.first { border-radius: 3mm 0 0 3mm; }
table.pl th.last { border-radius: 0 3mm 3mm 0; }
table.pl th.num { text-align: right; }
table.pl td { padding: 1.45mm 2mm; border-bottom: .5pt solid #e1e8eb; vertical-align: middle; }
table.pl tr.alt td { background: #f7fafa; }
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
table.pl td.incl { color: #5d6b75; }
table.pl td.code { font-size: 7pt; color: #5d6b75; white-space: nowrap; }
table.pl tr.cat td { padding: 3.2mm 0 1.4mm; border-bottom: 0; background: transparent; }
table.pl tr.cat .tag { font-size: 8.6pt; padding: .8mm 3mm; border-radius: 2.6mm; }
table.pl tr.oosrow td { color: #8b979f; }

/* ---------- Katalog: společné ---------- */
.cat-title { margin: 0 0 3mm 0; font-size: 13pt; font-weight: bold; color: ' . $ink . '; page-break-after: avoid; }
.cat-title .cnt { font-size: 7.2pt; font-weight: bold; color: ' . $a . '; background: #e3f2f0; border-radius: 1.6mm; padding: .3mm 1.6mm; margin-left: 1.6mm; }
.group { margin-bottom: 5mm; }
.group.break { page-break-before: always; }
.group.first { page-break-before: auto; }
.brandline { font-size: 6.8pt; font-weight: bold; color: ' . $a . '; text-transform: uppercase; letter-spacing: .5pt; }
.pname { font-weight: bold; font-size: 8.6pt; line-height: 1.25; color: ' . $ink . '; }
.pdesc { font-size: 7pt; color: #5d6b75; line-height: 1.38; }
.params { font-size: 6.9pt; color: #5d6b75; }
.attrs { font-size: 6.9pt; color: #5d6b75; margin: .4mm 0 .6mm; }
.attrs b { color: #3b4a55; font-weight: bold; }
table.pl .attrs { font-size: 6.4pt; margin: 0; }
table.grid .attrs { height: 3.4mm; overflow: hidden; margin: .6mm 0 0; }
.params b { color: ' . $ink . '; }
.pexcl { white-space: nowrap; font-size: 11pt; font-weight: bold; color: ' . $ink . '; }
.pexcl .l, .pincl .l { font-size: 6.4pt; font-weight: normal; color: #5d6b75; }
.pincl { font-size: 7.6pt; color: #3b4a55; }
.imgbox { text-align: center; position: relative; }
.bestpill { display: inline-block; white-space: nowrap; background: #fff3d1; color: #8a5a00; font-size: 6.2pt; font-weight: bold; letter-spacing: 0; text-transform: none; border-radius: 1.6mm; padding: .2mm 1.6mm; margin-left: 1.2mm; }
.bestpill .star { color: #e0a100; }
body.style-vintage .bestpill { background: #f1e3c4; color: #6e4b2a; }
body.style-vintage .bestpill .star { color: #b07a1e; }
.noimg { background: #eef3f4; color: #9aa7ae; text-align: center; font-size: 7pt; border-radius: 3mm; }

/* Mřížka – 3 sloupce */
table.grid { width: 100%; border-collapse: collapse; margin: 0 0 2.6mm; page-break-inside: avoid; }
table.grid td.cell { width: 33.33%; vertical-align: top; padding: 0 1.6mm; }
table.grid td.cell.first { padding-left: 0; }
table.grid td.cell.last { padding-right: 0; }
table.grid div.card { border: .7pt solid #d8e0e4; border-radius: 3.6mm; padding: 2.2mm 2.6mm; }
table.grid .imgbox { height: 30mm; }
table.grid .imgbox img { width: 30mm; height: 30mm; }
table.grid .noimg { height: 30mm; line-height: 30mm; }
table.grid .pname { height: 9mm; overflow: hidden; margin-top: 1mm; }
table.grid .pdesc { height: 12.9mm; overflow: hidden; margin-top: 1mm; }
table.grid .params { margin-top: 1.2mm; height: 3.6mm; }
table.grid .prices { margin-top: 1.4mm; background: #eef3f4; border-radius: 2.6mm; padding: 1.4mm 2mm; }

/* Řádky – 1 produkt na řádek */
table.list { width: 100%; border-collapse: separate; border-spacing: 0; page-break-inside: avoid; border: .7pt solid #d8e0e4; border-radius: 3.6mm; margin-bottom: 2.2mm; }
table.list td { vertical-align: top; padding: 2.2mm 0; }
table.list td.img { width: 33mm; padding-left: 2mm; }
table.list .imgbox img { width: 29mm; height: 29mm; }
table.list .noimg { width: 29mm; height: 29mm; line-height: 29mm; }
table.list td.info { padding-left: 2mm; padding-right: 3mm; }
table.list .pname { font-size: 9.4pt; margin: .4mm 0 1mm; }
table.list .pdesc { margin-bottom: 1.2mm; }
table.list td.pbox { width: 44mm; text-align: right; vertical-align: middle; padding: 2.2mm 2.2mm 2.2mm 0; }
table.list .pbin { background: #eef3f4; border-radius: 3mm; padding: 2.4mm 2.6mm; }
table.list .pexcl { font-size: 12pt; }

/* Prezentace – 2 sloupce, velké foto, cenový pruh */
table.show { width: 100%; border-collapse: collapse; margin: 0 0 3.4mm; page-break-inside: avoid; }
table.show td.cell { width: 50%; vertical-align: top; padding: 0 1.8mm; }
table.show td.cell.first { padding-left: 0; }
table.show td.cell.last { padding-right: 0; }
table.show div.card { border: .7pt solid #d8e0e4; border-radius: 3.6mm; padding-bottom: 2.4mm; }
table.show .inner { padding: 3mm 3.4mm 2.4mm; }
table.show .imgbox { height: 55mm; padding-top: 3mm; }
table.show .imgbox img { width: 52mm; height: 52mm; }
table.show .noimg { height: 55mm; line-height: 55mm; }
table.show .pname { font-size: 10pt; height: 10.4mm; overflow: hidden; margin-top: .6mm; }
table.show .pdesc { font-size: 7.4pt; height: 14mm; overflow: hidden; margin-top: 1.2mm; }
table.show .params { margin-top: 1.4mm; }
table.show .band { background: ' . $a . '; color: ' . $at . '; padding: 2mm 3.4mm; margin: 0 2.4mm; border-radius: 3mm; }
table.show .band table { width: 100%; border-collapse: collapse; }
table.show .band td { padding: 0; vertical-align: middle; color: ' . $at . '; }
table.show .band .pexcl, table.show .band .pincl, table.show .band .l { color: ' . $at . '; }
table.show .band .pexcl { font-size: 13pt; }

/* Barva vína a Qvevri */
img.wdot { width: 2.6mm; height: 2.6mm; margin-right: 1.3mm; vertical-align: middle; }
img.qv { width: 3.6mm; height: 3.6mm; vertical-align: middle; margin-right: 1.3mm; }
.legend img.qv { margin-right: .6mm; }
.legend { font-size: 7pt; color: #5d6b75; margin: -1.6mm 0 3.4mm; }
.legend span.it { margin-right: 4mm; white-space: nowrap; }

/* Vintage – papír, oblouk (gruzínská architektura), ornament, parametry s tečkami, cena bez/s DPH */
#paper { position: fixed; top: -24mm; left: -11mm; width: 210mm; height: 297mm; z-index: -1; }
#paper img { width: 210mm; height: 297mm; }
body.style-vintage { color: #4a3a2c; }
body.style-vintage .cover .ctitle { color: #3e2a1c; }
table.vcat { width: 100%; border-collapse: collapse; margin: 1mm 0 3.4mm; page-break-after: avoid; }
table.vcat td { padding: 0; vertical-align: middle; }
table.vcat td.ln { border-bottom: .8pt solid #b08d57; width: 30%; }
table.vcat td.t { text-align: center; white-space: nowrap; padding: 0 3mm; font-size: 12.5pt; font-weight: bold; color: #5a3d22; letter-spacing: 1.4pt; text-transform: uppercase; }
.dj { font-family: "DejaVu Sans"; }
table.vt { width: 100%; border-collapse: collapse; page-break-inside: avoid; margin-bottom: 3.4mm; }
table.vt td { vertical-align: middle; padding: 0; }
table.vt td.vimg { width: 33%; }
table.vt td.vtxt { padding: 0 2mm 0 5mm; }
table.vt.flip td.vtxt { padding: 0 5mm 0 2mm; }
.varch { position: relative; height: 62mm; text-align: center; background: #f8f0de; border: .8pt solid #b08d57; border-radius: 26mm 26mm 3mm 3mm; padding-top: 4mm; }
.varch img.prod { width: 52mm; height: 52mm; }
.varch .noimg { height: 52mm; line-height: 52mm; background: transparent; }
.vorigin { position: absolute; left: 2.4mm; bottom: 2.4mm; background: #fffaf0; border: .6pt solid #b08d57; border-radius: 3mm; padding: .6mm 2mm .6mm .8mm; font-size: 6.8pt; font-weight: bold; color: #5a3d22; }
.vorigin img { width: 4.2mm; height: 4.2mm; vertical-align: middle; margin-right: 1mm; }
.vbrand { font-size: 7pt; color: #8a6a43; text-transform: uppercase; letter-spacing: 1.4pt; font-weight: bold; }
.vname { font-size: 14pt; font-weight: bold; color: #3e2a1c; line-height: 1.2; margin-top: .6mm; }
.vsub { font-size: 8.6pt; color: #6b5640; margin-top: .4mm; }
.vorn { color: #b08d57; font-size: 7pt; letter-spacing: 1pt; margin: 1.6mm 0 1.8mm; }
.vdesc { font-size: 8pt; line-height: 1.4; color: #4a3a2c; margin: 0 0 2mm; }
table.vparams { border-collapse: collapse; width: 88%; margin: 0 0 2.6mm; }
table.vparams td { font-size: 8pt; padding: .7mm 0; border-bottom: .6pt dotted #c2a878; color: #4a3a2c; }
table.vparams td.k { color: #8a6a43; width: 40%; }
table.vparams td.v { font-weight: bold; color: #3e2a1c; text-align: right; }
table.vfoot { width: 100%; border-collapse: collapse; }
table.vfoot td { vertical-align: middle; padding: 0; }
table.vfoot td.r { text-align: right; }
.chip { display: inline-block; font-size: 7.6pt; font-weight: bold; color: #5a3d22; background: #f1e3c4; border-radius: 2.4mm; padding: .7mm 2.2mm; margin: 0 1mm 1mm 0; }
.chip.oos { color: #a02020; background: #f6d9d2; }
table.vprice { border-collapse: separate; border-spacing: 0; margin-left: auto; }
table.vprice td { padding: 1.2mm 3mm; text-align: center; vertical-align: middle; }
table.vprice td.ex { background: #fbf3e2; border: .8pt solid #b08d57; border-right: 0; border-radius: 3mm 0 0 3mm; color: #5a3d22; }
table.vprice td.in { background: #6e4b2a; border: .8pt solid #6e4b2a; border-radius: 0 3mm 3mm 0; color: #fff8ea; }
table.vprice .lb { font-size: 6.4pt; font-weight: bold; letter-spacing: .6pt; text-transform: uppercase; }
table.vprice .vl { font-size: 13pt; font-weight: bold; white-space: nowrap; }
table.vprice td.in .lb { color: #f1dfb8; }
.vcart { font-size: 6.8pt; color: #6b5640; text-align: right; margin-top: .8mm; }
.vlegend { margin: 0 0 3mm; }

/* Titulní strana */
.cover { text-align: center; padding-top: 34mm; }
.pbreak { page-break-before: always; height: 0; }
.cover .logo img { height: 30mm; }
.cover .logo .logo-text { font-size: 30pt; }
.cover .ctitle { font-size: 26pt; font-weight: bold; color: ' . $ink . '; margin-top: 16mm; }
.cover .cline { width: 30mm; height: 2pt; background: ' . $a2 . '; margin: 5mm auto; border-radius: 1pt; }
.cover .csub { font-size: 10.5pt; color: #5d6b75; }
.cover .cweb { font-size: 16pt; font-weight: bold; margin-top: 22mm; }
.cover .cbox { margin: 8mm auto 0; width: 125mm; background: #eef3f4; border-radius: 4mm; padding: 4mm; font-size: 8.4pt; color: #3b4a55; line-height: 1.6; }
body.style-vintage .cover .cbox { background: transparent; border-top: .6pt solid #a07c4e; border-radius: 0; }
body.style-vintage .ship { background: #8a6a43; color: #fff8ea; }
body.style-vintage .cwrap, body.style-vintage .note { background: #efe2c5; }
body.style-vintage .doc-title { color: #3e2a1c; }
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
			sprintf( $this->t['prices_in'], 'EUR' === $this->opt['currency'] ? 'EUR' : $this->cur_label() ),
			$this->t['per_piece']
		);
		return array(
			'accent'      => (string) $s['accent'],
			'ink'         => (string) $s['ink'],
			'accent2'     => (string) $s['accent2'],
			'footer'      => implode( '   |   ', array_filter( array( $s['company'], $s['web'], $s['email'], $s['phone'] ) ) ),
			'phone'       => (string) $s['phone'],
			'wa'          => $this->whatsapp_url(),
			'page_label'  => $this->t['page'],
			'footer_from' => $cover ? 2 : 1,
			'head'        => $is_cat ? array(
				'from'  => 2,
				'logo'  => Images::prepared( (int) $s['logo_id'], 400, true ),
				'name'  => '' !== (string) $s['web'] ? (string) $s['web'] : (string) $s['company'],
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
		$txt = '' !== (string) $this->s['web'] ? $this->web_html() : esc_html( $this->s['company'] );
		return '<span class="' . esc_attr( $class ) . '"><span class="logo-text">' . $txt . '</span></span>';
	}

	/** „GeoGastro.eu“ dvoubarevně jako logo webu (název tmavě, koncovka akcentem). */
	private function web_html(): string {
		$web = (string) $this->s['web'];
		$dot = strrpos( $web, '.' );
		if ( false === $dot || 0 === $dot ) {
			return '<span class="w1">' . esc_html( $web ) . '</span>';
		}
		return '<span class="w1">' . esc_html( substr( $web, 0, $dot ) ) . '</span><span class="w2">' . esc_html( substr( $web, $dot ) ) . '</span>';
	}

	/** Označení měny v textu: v češtině „Kč“, jinak kód (CZK/EUR). */
	private function cur_label(): string {
		if ( 'cs' === I18n::text_lang( $this->opt['lang'] ) ) {
			return 'EUR' === $this->opt['currency'] ? '€' : 'Kč';
		}
		return (string) $this->opt['currency'];
	}

	/**
	 * Odkaz na WhatsApp z telefonního čísla (https://wa.me/420…), nebo '' když je vypnuto.
	 */
	public function whatsapp_url(): string {
		if ( empty( $this->s['phone_wa'] ) ) {
			return '';
		}
		$d = preg_replace( '/\D+/', '', (string) $this->s['phone'] );
		$d = (string) preg_replace( '/^00/', '', (string) $d );
		if ( 9 === strlen( $d ) ) {
			$d = '420' . $d; // Číslo bez předvolby = Česko.
		}
		return strlen( $d ) >= 10 ? 'https://wa.me/' . $d : '';
	}

	private function meta_line(): string {
		$parts = array(
			esc_html( $this->t['valid_from'] . ' ' . I18n::date( $this->opt['valid_from'], $this->opt['lang'] ) ),
			esc_html( sprintf( $this->t['prices_in'], 'EUR' === $this->opt['currency'] ? 'EUR' : $this->cur_label() ) ),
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
			$wa   = $this->whatsapp_url();
			$c2[] = '' !== $wa
				? esc_html( $t['phone_wa'] ) . ': <a class="wa" href="' . esc_url( $wa ) . '">' . esc_html( $s['phone'] ) . '</a>'
				: esc_html( $t['phone'] . ': ' . $s['phone'] );
		}
		if ( '' !== $s['email'] ) {
			$c2[] = esc_html( $t['email'] . ': ' . $s['email'] );
		}
		$bank = 'EUR' === $this->opt['currency'] ? $s['bank_eur'] : $s['bank_czk'];
		if ( '' !== $bank ) {
			$c2[] = esc_html( $t['bank'] . ': ' . $bank );
		}
		$extra = trim( (string) $s[ 'cs' === I18n::text_lang( $this->opt['lang'] ) ? 'extra_cs' : 'extra_en' ] );
		foreach ( '' !== $extra ? preg_split( '/\r?\n/', $extra ) : array() as $line ) {
			if ( '' !== trim( $line ) ) {
				$c2[] = esc_html( trim( $line ) );
			}
		}

		$h  = '<div class="cwrap"><table class="contacts"><tr><td>' . $c1 . '</td><td>' . implode( '<br>', $c2 ) . '</td>';
		$h .= '<td class="order">' . ( '' !== $s['web'] ? '<div class="lbl">' . esc_html( $t['order_online'] ) . '</div><div class="web">' . $this->web_html() . '</div>' : '' ) . '</td></tr></table></div>';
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
			$h .= '<div class="cweb">' . $this->web_html() . '</div>';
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
		$con = array();
		if ( '' !== $s['contact_person'] ) {
			$con[] = esc_html( $s['contact_person'] );
		}
		if ( '' !== $s['phone'] ) {
			$wa    = $this->whatsapp_url();
			$con[] = '' !== $wa ? '<a class="wa" href="' . esc_url( $wa ) . '">' . esc_html( $s['phone'] ) . ' (WhatsApp)</a>' : esc_html( $s['phone'] );
		}
		if ( '' !== $s['email'] ) {
			$con[] = esc_html( $s['email'] );
		}
		if ( $con ) {
			$box[] = implode( ' · ', $con );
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

		// Zaoblené krajní buňky hlavičky.
		$cols = (string) preg_replace( '/^<th class="/', '<th class="first ', $cols );
		$cols = (string) preg_replace( '/<th class="([^"]*)">([^<]*)<\/th>$/', '<th class="$1 last">$2</th>', $cols );
		$h    = '<table class="pl"><thead><tr>' . $cols . '</tr></thead><tbody>';
		foreach ( $groups as $g ) {
			if ( '' !== $g['name'] ) {
				$h .= '<tr class="cat"><td colspan="' . (int) $n . '"><span class="tag">' . esc_html( $g['name'] ) . '</span></td></tr>';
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
				$h .= '<td>' . $this->dot( $it ) . $this->qv( $it ) . esc_html( '' !== $it['brand'] ? $it['name'] : $it['title'] ) . $this->best_pill( $it ) . $this->attrs_html( $it, false ) . ( $it['in_stock'] ? '' : ' <span class="oos">' . esc_html( $t['out_of_stock'] ) . '</span>' ) . '</td>';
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
				$h .= '<table class="vcat"><tr><td class="ln"></td><td class="t"><span class="dj">◆</span> ' . esc_html( $g['name'] ) . ' <span class="dj">◆</span></td><td class="ln"></td></tr></table>';
			} elseif ( '' !== $g['name'] ) {
				$h .= '<div class="cat-title">' . esc_html( $g['name'] ) . ' <span class="cnt">' . esc_html( sprintf( $this->t['products'], count( $g['items'] ) ) ) . '</span></div>';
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

	/** Je štítek nejprodávanější zapnutý pro tuto položku? */
	private function is_best( array $it ): bool {
		return ! empty( $this->opt['bestseller'] ) && ! empty( $it['best'] ) && 'none' !== $this->s['best_mode'];
	}

	private function best_label(): string {
		$k = 'cs' === I18n::text_lang( $this->opt['lang'] ) ? 'best_cs' : 'best_en';
		return (string) $this->s[ $k ];
	}

	/**
	 * Štítek u fotky (katalog).
	 *
	 * @param array<string,mixed> $it Položka.
	 */
	private function best_badge( array $it ): string {
		if ( ! $this->is_best( $it ) || '' === $this->best_label() ) {
			return '';
		}
		return '<span class="bestpill"><span class="dj star">★</span> ' . esc_html( $this->best_label() ) . '</span>';
	}

	/**
	 * Štítek v řádku tabulky.
	 *
	 * @param array<string,mixed> $it Položka.
	 */
	private function best_pill( array $it ): string {
		if ( ! $this->is_best( $it ) || '' === $this->best_label() ) {
			return '';
		}
		return ' ' . $this->best_badge( $it );
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function name_html( array $it, bool $oos = false ): string {
		$h = '';
		// Prázdný řádek značky drží zarovnání karet v řadě.
		$h .= '<div class="brandline">' . ( '' !== $it['brand'] ? esc_html( $it['brand'] ) : '&nbsp;' ) . ( $this->is_best( $it ) ? ' ' . $this->best_badge( $it ) : '' )
			. ( $oos && ! $it['in_stock'] ? ' <span class="oos">' . esc_html( $this->t['out_of_stock'] ) . '</span>' : '' ) . '</div>';
		$h .= '<div class="pname">' . $this->dot( $it ) . $this->qv( $it ) . esc_html( '' !== $it['brand'] ? $it['name'] : $it['title'] ) . '</div>';
		return $h;
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function params_html( array $it, bool $long = false ): string {
		$p = array();
		if ( ! empty( $this->opt['col_size'] ) && '' !== $it['size'] ) {
			$p[] = self::nb( $this->size_label( (string) $it['size'] ) . ':' ) . '&nbsp;<b>' . self::nb( (string) $it['size'] ) . '</b>';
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
		return $this->attrs_html( $it, $long ) . '<div class="params">' . self::pairs( $p ) . '</div>';
	}

	/**
	 * Položky „název: hodnota“ vedle sebe; každá je nedělitelný blok (zalomí se celá),
	 * oddělovač · patří k předchozí položce, aby byly všechny bloky na stejné účaří.
	 *
	 * @param string[] $items HTML položek.
	 */
	private static function pairs( array $items ): string {
		$out = '';
		$n   = count( $items );
		foreach ( array_values( $items ) as $i => $html ) {
			$out .= '<span class="pair">' . $html . ( $i < $n - 1 ? '&nbsp;&nbsp;·&nbsp;&nbsp;' : '' ) . '</span> ';
		}
		return $out;
	}

	/** Escapovaný text s nezlomitelnými mezerami (drží se na jednom řádku). */
	private static function nb( string $txt ): string {
		return str_replace( ' ', '&nbsp;', esc_html( $txt ) );
	}

	/** „Objem“ u litrů, „Hmotnost“ u gramů a kilogramů. */
	private function size_label( string $size ): string {
		return preg_match( '/\d\s*(g|kg)\b/iu', $size ) ? $this->t['weight'] : $this->t['volume'];
	}

	/**
	 * Atributy (Původ, Vinařská oblast, Odrůda, Zrání) – v katalogu s názvy, v mřížce a tabulce jen hodnoty.
	 *
	 * @param array<string,mixed> $it   Položka.
	 * @param bool                $long S názvy atributů.
	 */
	private function attrs_html( array $it, bool $long ): string {
		if ( empty( $this->opt['show_params'] ) || empty( $it['params'] ) ) {
			return '';
		}
		$p = array();
		foreach ( (array) $it['params'] as $a ) {
			// Název a hodnota atributu vždy spolu na jednom řádku (nezlomitelné mezery; dompdf
			// nerespektuje white-space: nowrap u vložených prvků spolehlivě).
			$p[] = $long ? self::nb( $a[0] . ':' ) . '&nbsp;<b>' . self::nb( $a[1] ) . '</b>' : self::nb( $a[1] );
		}
		return '<div class="attrs">' . self::pairs( $p ) . '</div>';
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
		if ( ! empty( $this->opt['show_desc'] ) ) {
			$h .= '<div class="pdesc">' . esc_html( Data::excerpt( $it['desc'], 95 ) ) . '</div>';
		}
		$h .= $this->params_html( $it );
		$h .= '<div class="prices">' . $this->prices_html( $it ) . '</div>';
		return $h;
	}

	/**
	 * Styl Vintage: foto v oblouku, název s ornamentem, parametry s tečkami, cena bez i s DPH.
	 * Fotka střídavě vlevo a vpravo.
	 *
	 * @param array<string,mixed> $it   Položka.
	 * @param bool                $flip Foto vpravo.
	 */
	private function vintage_row( array $it, bool $flip ): string {
		$t    = $this->t;
		$lang = $this->opt['lang'];

		// Název: bez značky; první část velká, zbytek (druh vína) jako podtitul.
		$base  = '' !== $it['brand'] ? $it['name'] : $it['title'];
		$parts = preg_split( '/\s+[–—-]\s+/u', $base );
		$main  = is_array( $parts ) ? (string) array_shift( $parts ) : $base;
		$sub   = is_array( $parts ) ? implode( ' – ', $parts ) : '';

		$path = Images::prepared( (int) $it['image_id'], 520, false, true );
		$img  = '<div class="varch">';
		$img .= $path ? '<img class="prod" src="' . esc_attr( $path ) . '" alt="">' : '<div class="noimg">–</div>';
		if ( ! empty( $this->opt['stamp'] ) && ! empty( $it['georgia'] ) ) {
			$img .= '<div class="vorigin"><img src="' . esc_attr( BOMBORA_PLE_DIR . 'assets/pdf/origin-ge.png' ) . '" alt="">' . esc_html( $t['georgia'] ) . '</div>';
		}
		$img .= '</div>';

		$txt = '';
		if ( '' !== $it['brand'] || $this->is_best( $it ) ) {
			$txt .= '<div class="vbrand">' . esc_html( $it['brand'] ) . ( $this->is_best( $it ) ? ' ' . $this->best_badge( $it ) : '' ) . '</div>';
		}
		$txt .= '<div class="vname">' . $this->dot( $it ) . $this->qv( $it ) . esc_html( $main ) . '</div>';
		if ( '' !== $sub ) {
			$txt .= '<div class="vsub">' . esc_html( $sub ) . '</div>';
		}
		$txt .= '<div class="vorn dj">———— ◆ ————</div>';
		if ( ! empty( $this->opt['show_desc'] ) && '' !== $it['desc'] ) {
			$txt .= '<div class="vdesc">' . esc_html( Data::excerpt( $it['desc'], 200 ) ) . '</div>';
		}
		$params = (array) $it['params'];
		// Původ „Gruzie“ už ukazuje odznak u fotky.
		if ( ! empty( $this->opt['stamp'] ) && ! empty( $it['georgia'] ) ) {
			$params = array_values(
				array_filter(
					$params,
					static function ( $p ) {
						return ! preg_match( '/puvod|origin|zeme/i', remove_accents( (string) $p[0] ) );
					}
				)
			);
		}
		if ( ! empty( $this->opt['col_ean'] ) && '' !== $it['ean'] ) {
			$params[] = array( $t['ean'], $it['ean'] );
		}
		if ( ! empty( $this->opt['col_sku'] ) && '' !== $it['sku'] ) {
			$params[] = array( $t['sku'], $it['sku'] );
		}
		if ( $params ) {
			$txt .= '<table class="vparams">';
			foreach ( $params as $p ) {
				$txt .= '<tr><td class="k">' . esc_html( $p[0] ) . '</td><td class="v">' . esc_html( $p[1] ) . '</td></tr>';
			}
			$txt .= '</table>';
		}

		$chips = '';
		if ( '' !== $it['size'] ) {
			$chips .= '<span class="chip">' . esc_html( $this->size_label( (string) $it['size'] ) . ' ' . $it['size'] ) . '</span>';
		}
		$chips .= '<span class="chip">' . esc_html( $this->carton_text( (int) $it['carton'] ) . ' / ' . $t['carton_unit'] ) . '</span>';
		if ( ! $it['in_stock'] ) {
			$chips .= '<span class="chip oos">' . esc_html( $t['out_of_stock'] ) . '</span>';
		}

		$price  = '<table class="vprice"><tr>';
		$price .= '<td class="ex"><div class="lb">' . esc_html( $t['excl_s'] ) . '</div><div class="vl">' . $this->money( (float) $it['excl'] ) . '</div></td>';
		$price .= '<td class="in"><div class="lb">' . esc_html( $t['incl_s'] ) . '</div><div class="vl">' . $this->money( (float) $it['incl'] ) . '</div></td>';
		$price .= '</tr></table>';
		if ( ! empty( $this->opt['col_carton'] ) && $it['carton'] > 0 ) {
			$price .= '<div class="vcart">' . esc_html( $t['per_carton'] ) . ': ' . $this->money( (float) $it['excl'] * (int) $it['carton'] ) . '</div>';
		}
		$txt .= '<table class="vfoot"><tr><td>' . $chips . '</td><td class="r">' . $price . '</td></tr></table>';

		$img_td = '<td class="vimg">' . $img . '</td>';
		$txt_td = '<td class="vtxt">' . $txt . '</td>';
		return '<table class="vt' . ( $flip ? ' flip' : '' ) . '"><tr>' . ( $flip ? $txt_td . $img_td : $img_td . $txt_td ) . '</tr></table>';
	}

	/**
	 * Barevná tečka podle barvy vína.
	 *
	 * @param array<string,mixed> $it Položka.
	 */
	private function dot( array $it ): string {
		if ( empty( $this->opt['wine_marks'] ) || empty( $it['wine'] ) ) {
			return '';
		}
		return $this->dot_img( (string) $it['wine'] );
	}

	/** Barevná tečka jako obrázek (v PDF spolehlivě kulatá). */
	private function dot_img( string $c ): string {
		return '<img class="wdot" src="' . esc_attr( BOMBORA_PLE_DIR . 'assets/pdf/dot-' . sanitize_key( $c ) . '.png' ) . '" alt="">';
	}

	/**
	 * Ikona Qvevri.
	 *
	 * @param array<string,mixed> $it Položka.
	 */
	private function qv( array $it ): string {
		if ( empty( $this->opt['wine_marks'] ) || empty( $it['qvevri'] ) ) {
			return '';
		}
		return '<img class="qv" src="' . esc_attr( BOMBORA_PLE_DIR . 'assets/pdf/qvevri.png' ) . '" alt="">';
	}

	/**
	 * Vysvětlivky barev vín a ikony Qvevri (jen pro to, co v exportu opravdu je).
	 *
	 * @param array<int,array{name:string,items:array<int,array<string,mixed>>}> $groups Skupiny.
	 */
	private function legend( array $groups ): string {
		if ( empty( $this->opt['wine_marks'] ) ) {
			return '';
		}
		$colors = array();
		$qv     = false;
		foreach ( $groups as $g ) {
			foreach ( $g['items'] as $it ) {
				if ( ! empty( $it['wine'] ) ) {
					$colors[ $it['wine'] ] = true;
				}
				$qv = $qv || ! empty( $it['qvevri'] );
			}
		}
		if ( ! $colors && ! $qv ) {
			return '';
		}
		$h = '';
		foreach ( array( 'red', 'white', 'rose', 'orange' ) as $c ) {
			if ( isset( $colors[ $c ] ) ) {
				$h .= '<span class="it">' . $this->dot_img( $c ) . esc_html( $this->t[ 'wine_' . $c ] ) . '</span>';
			}
		}
		if ( $qv ) {
			$h .= '<span class="it"><img class="qv" src="' . esc_attr( BOMBORA_PLE_DIR . 'assets/pdf/qvevri.png' ) . '" alt=""> ' . esc_html( $this->t['qvevri'] ) . '</span>';
		}
		$cls = 'vintage' === $this->opt['style'] && 'catalog' === $this->opt['type'] ? 'legend vlegend' : 'legend';
		return '<div class="' . $cls . '">' . $h . '</div>';
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function list_row( array $it ): string {
		$h  = '<table class="list"><tr><td class="img">' . $this->img( $it, 300 ) . '</td>';
		$h .= '<td class="info">' . $this->name_html( $it ) . ( ! empty( $this->opt['show_desc'] ) ? '<div class="pdesc">' . esc_html( Data::excerpt( $it['desc'], 330 ) ) . '</div>' : '' ) . $this->params_html( $it, true ) . '</td>';
		$h .= '<td class="pbox"><div class="pbin">' . $this->prices_html( $it ) . '</div></td></tr></table>';
		return $h;
	}

	/**
	 * @param array<string,mixed> $it Položka.
	 */
	private function show_card( array $it ): string {
		$h  = $this->img( $it, 520 ) . '<div class="inner">';
		$h .= $this->name_html( $it );
		if ( ! empty( $this->opt['show_desc'] ) ) {
			$h .= '<div class="pdesc">' . esc_html( Data::excerpt( $it['desc'], 230 ) ) . '</div>';
		}
		$h .= $this->params_html( $it, true ) . '</div>';
		$h .= '<div class="band"><table><tr><td>' . '<div class="pexcl">' . $this->money( (float) $it['excl'] ) . ' <span class="l">' . esc_html( $this->t['excl_s'] ) . '</span></div></td>';
		$h .= '<td class="num"><div class="pincl">' . $this->money( (float) $it['incl'] ) . ' <span class="l">' . esc_html( $this->t['incl_s'] ) . '</span></div></td></tr></table></div>';
		return $h;
	}
}
