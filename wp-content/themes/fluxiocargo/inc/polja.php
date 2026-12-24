<?php
/**
 * Pomoćne funkcije za HTML polja u formama (da šabloni ostanu kratki i isti svuda).
 *
 *   fc_select( $name, $options, $selected, $attrs )       običan ili multiple select
 *   fc_country_select( $name, $selected, $attrs )         države (fc_countries())
 *   fc_lookup_select( $group, $name, $selected, $attrs )  šifarnik (tip vozila, nadgradnja...)
 *
 * $attrs je niz HTML atributa, npr. [ 'multiple' => true, 'class' => 'fc-input', 'required' => true,
 *                                     'placeholder' => '— izaberi —' ].
 * Za multiple select ime polja mora da se završava sa [] (npr. 'from[]').
 * Klasa "fc-multiselect" uključuje Tom Select (pretraga + tagovi) - assets/js/fluxiocargo.js.
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Select polje.
 *
 * @param string       $name     Ime.
 * @param array        $options  vrednost => tekst.
 * @param string|array $selected Izabrana vrednost (ili niz za multiple).
 * @param array        $attrs    HTML atributi.
 */
function fc_select( $name, $options, $selected = '', $attrs = array() ) {
	$selected    = array_map( 'strval', (array) $selected );
	$placeholder = $attrs['placeholder'] ?? null;
	unset( $attrs['placeholder'] );

	$attrs = array_merge( array( 'class' => 'fc-input' ), $attrs );
	$html  = '';
	foreach ( $attrs as $key => $val ) {
		if ( true === $val ) {
			$html .= ' ' . esc_attr( $key );
		} elseif ( false !== $val && null !== $val ) {
			$html .= sprintf( ' %s="%s"', esc_attr( $key ), esc_attr( $val ) );
		}
	}

	printf( '<select name="%s"%s>', esc_attr( $name ), $html ); // phpcs:ignore WordPress.Security.EscapeOutput -- atributi su escape-ovani iznad.
	if ( null !== $placeholder ) {
		printf( '<option value="">%s</option>', esc_html( $placeholder ) );
	}
	foreach ( $options as $value => $label ) {
		printf(
			'<option value="%s"%s>%s</option>',
			esc_attr( $value ),
			in_array( (string) $value, $selected, true ) ? ' selected' : '',
			esc_html( $label )
		);
	}
	echo '</select>';
}

/**
 * Select država.
 *
 * @param string       $name     Ime.
 * @param string|array $selected Izabrano.
 * @param array        $attrs    Atributi.
 */
function fc_country_select( $name, $selected = '', $attrs = array() ) {
	$options = array();
	foreach ( fc_countries() as $code => $label ) {
		$options[ $code ] = $label . ' (' . $code . ')';
	}
	fc_select( $name, $options, $selected, $attrs );
}

/**
 * Select iz šifarnika.
 *
 * @param string       $group    vehicle_type|trailer_type|warehouse_type.
 * @param string       $name     Ime.
 * @param string|array $selected Izabrano.
 * @param array        $attrs    Atributi.
 */
function fc_lookup_select( $group, $name, $selected = '', $attrs = array() ) {
	fc_select( $name, fc_get_lookups( $group ), $selected, $attrs );
}
