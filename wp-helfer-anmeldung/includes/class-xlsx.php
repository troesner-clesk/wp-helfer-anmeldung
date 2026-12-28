<?php
/**
 * Kleiner Schreiber für Excel-Dateien (Office Open XML).
 *
 * @package Helfer_Anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Erzeugt eine Arbeitsmappe aus Textzellen.
 *
 * Jede Zelle ist ausdrücklich als Text gespeichert. Ein Name wie „=HYPERLINK(…)“ wird deshalb nie als Formel ausgeführt.
 */
final class Helfer_Anmeldung_Xlsx {

	/**
	 * Tabellenblätter: Name und XML.
	 *
	 * @var array
	 */
	private $sheets = array();

	/**
	 * Verwendete Formate, Schlüssel => Nummer und Angaben.
	 *
	 * @var array
	 */
	private $styles = array();

	/**
	 * Tabellenblatt hinzufügen.
	 *
	 * @param string $name   Name, höchstens 31 Zeichen.
	 * @param array  $rows   Zeilen aus Zellen. Eine Zelle ist null oder array( Text, Format ).
	 * @param int[]  $widths Spaltenbreiten in Zeichen.
	 * @param bool   $table  Erste Zeile fixieren und Filter anbieten.
	 */
	public function add_sheet( $name, array $rows, array $widths, $table = false ) {
		$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
		if ( $table ) {
			$xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
		}

		$xml .= '<sheetFormatPr defaultRowHeight="16"/><cols>';
		foreach ( $widths as $i => $width ) {
			$xml .= sprintf( '<col min="%1$d" max="%1$d" width="%2$d" customWidth="1"/>', $i + 1, $width );
		}
		$xml .= '</cols><sheetData>';

		foreach ( $rows as $r => $cells ) {
			$xml .= '<row r="' . ( $r + 1 ) . '">';
			foreach ( array_values( $cells ) as $c => $cell ) {
				if ( null === $cell ) {
					continue;
				}
				$ref  = self::column( $c ) . ( $r + 1 );
				$xml .= '' === $cell[0]
					? sprintf( '<c r="%s" s="%d"/>', $ref, $this->style( $cell[1] ) )
					: sprintf( '<c r="%s" s="%d" t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>', $ref, $this->style( $cell[1] ), self::escape( $cell[0] ) );
			}
			$xml .= '</row>';
		}
		$xml .= '</sheetData>';

		if ( $table && count( $rows ) > 1 ) {
			$xml .= '<autoFilter ref="A1:' . self::column( count( $widths ) - 1 ) . count( $rows ) . '"/>';
		}

		$this->sheets[] = array( $name, $xml . '</worksheet>' );
	}

	/**
	 * Fertige Datei.
	 *
	 * @return string|false Inhalt der Datei oder false, wenn sie sich nicht packen ließ.
	 */
	public function build() {
		$ns     = 'http://schemas.openxmlformats.org/';
		$head   = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
		$types  = '';
		$list   = '';
		$rels   = '';
		$files  = array();
		$number = 0;
		foreach ( $this->sheets as $sheet ) {
			++$number;
			$types .= '<Override PartName="/xl/worksheets/sheet' . $number . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
			$list  .= '<sheet name="' . self::escape( $sheet[0] ) . '" sheetId="' . $number . '" r:id="rId' . $number . '"/>';
			$rels  .= '<Relationship Id="rId' . $number . '" Type="' . $ns . 'officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $number . '.xml"/>';

			$files[ 'xl/worksheets/sheet' . $number . '.xml' ] = $sheet[1];
		}

		$files['[Content_Types].xml'] = $head . '<Types xmlns="' . $ns . 'package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
			. $types . '</Types>';

		$files['_rels/.rels'] = $head . '<Relationships xmlns="' . $ns . 'package/2006/relationships">'
			. '<Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';

		$files['xl/workbook.xml'] = $head . '<workbook xmlns="' . $ns . 'spreadsheetml/2006/main" xmlns:r="' . $ns . 'officeDocument/2006/relationships"><sheets>' . $list . '</sheets></workbook>';

		$files['xl/_rels/workbook.xml.rels'] = $head . '<Relationships xmlns="' . $ns . 'package/2006/relationships">' . $rels
			. '<Relationship Id="rId' . ( $number + 1 ) . '" Type="' . $ns . 'officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';

		$files['xl/styles.xml'] = $head . $this->styles_xml( $ns . 'spreadsheetml/2006/main' );

		return self::zip( $files );
	}

	/**
	 * Nummer eines Formats. Angaben: bold, size, color, fill, border, center.
	 *
	 * @param array $style Angaben.
	 * @return int
	 */
	private function style( array $style ) {
		$key = wp_json_encode( $style );
		if ( ! isset( $this->styles[ $key ] ) ) {
			$this->styles[ $key ] = array( count( $this->styles ) + 1, $style );
		}
		return $this->styles[ $key ][0];
	}

	/**
	 * Formate als XML. Je Format eine eigene Schrift und Füllung, das hält die Zuordnung einfach.
	 *
	 * @param string $ns Namensraum.
	 * @return string
	 */
	private function styles_xml( $ns ) {
		$fonts = '<font><sz val="11"/><name val="Calibri"/></font>';
		$fills = '<fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>';
		$xfs   = '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>';
		$side  = 'style="thin"><color rgb="FFC4C4CA"/>';

		foreach ( $this->styles as $entry ) {
			list( $number, $style ) = $entry;

			$fonts .= '<font>' . ( empty( $style['bold'] ) ? '' : '<b/>' ) . '<sz val="' . ( $style['size'] ?? 11 ) . '"/><color rgb="' . self::argb( $style['color'] ?? '#1d2327' ) . '"/><name val="Calibri"/></font>';
			$fills .= empty( $style['fill'] )
				? '<fill><patternFill patternType="none"/></fill>'
				: '<fill><patternFill patternType="solid"><fgColor rgb="' . self::argb( $style['fill'] ) . '"/></patternFill></fill>';
			// Format 49 ist „Text“: Auch eine später eingetippte Telefonnummer behält so ihre führende Null.
			$xfs .= sprintf(
				'<xf numFmtId="49" fontId="%d" fillId="%d" borderId="%d" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"%s/></xf>',
				$number,
				$number + 1,
				empty( $style['border'] ) ? 0 : 1,
				empty( $style['center'] ) ? '' : ' horizontal="center"'
			);
		}

		$count = count( $this->styles );
		return '<styleSheet xmlns="' . $ns . '">'
			. '<fonts count="' . ( $count + 1 ) . '">' . $fonts . '</fonts>'
			. '<fills count="' . ( $count + 2 ) . '">' . $fills . '</fills>'
			. '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
			. "<border><left $side</left><right $side</right><top $side</top><bottom $side</bottom><diagonal/></border></borders>"
			. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
			. '<cellXfs count="' . ( $count + 1 ) . '">' . $xfs . '</cellXfs>'
			. '<cellStyles count="1"><cellStyle name="Standard" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
	}

	/**
	 * Spaltenbuchstaben zu einer Nummer ab 0.
	 *
	 * @param int $index Nummer.
	 * @return string
	 */
	private static function column( $index ) {
		$name = '';
		for ( ++$index; $index > 0; $index = intdiv( $index - 1, 26 ) ) {
			$name = chr( 65 + ( $index - 1 ) % 26 ) . $name;
		}
		return $name;
	}

	/**
	 * Farbe im Format von Excel.
	 *
	 * @param string $hex Farbe als #rrggbb oder #rgb.
	 * @return string
	 */
	private static function argb( $hex ) {
		$hex = ltrim( $hex, '#' );
		return 'FF' . strtoupper( 3 === strlen( $hex ) ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex );
	}

	/**
	 * Text für XML maskieren und Zeichen entfernen, die XML 1.0 nicht erlaubt.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function escape( $text ) {
		$text = wp_check_invalid_utf8( $text, true );
		return htmlspecialchars( (string) preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text ), ENT_QUOTES | ENT_XML1, 'UTF-8' );
	}

	/**
	 * Dateien packen. Die Zwischendatei wird sofort wieder gelöscht, sie enthält Namen und Telefonnummern.
	 *
	 * @param array $files Pfad => Inhalt.
	 * @return string|false
	 */
	private static function zip( array $files ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$path = wp_tempnam( 'helfer-anmeldung' );
		try {
			if ( class_exists( 'ZipArchive' ) ) {
				$zip = new ZipArchive();
				$ok  = true === $zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
				foreach ( $files as $name => $content ) {
					$ok = $ok && $zip->addFromString( $name, $content );
				}
				$ok = $ok && $zip->close();
			} else {
				require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
				$list = array();
				foreach ( $files as $name => $content ) {
					$list[] = array(
						PCLZIP_ATT_FILE_NAME    => $name,
						PCLZIP_ATT_FILE_CONTENT => $content,
					);
				}
				$zip = new PclZip( $path );
				$ok  = 0 !== $zip->create( $list );
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokale Zwischendatei.
			return $ok ? file_get_contents( $path ) : false;
		} finally {
			wp_delete_file( $path );
		}
	}
}
