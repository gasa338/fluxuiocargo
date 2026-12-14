<?php
/**
 * Države (ISO 3166-1 alpha-2). Statična lista - nije potrebna tabela.
 * U bazi se čuva samo dvoslovni kod (npr. "RS"), naziv se dobija ovde.
 *
 * Proširenje liste: filter 'fc_countries'.
 * Zastavice: assets/flags/{kod}.png (mala slova).
 *
 * @package fluxiocargo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lista država: KOD => naziv.
 *
 * @return array
 */
function fc_countries() {
	static $list = null;
	if ( null !== $list ) {
		return $list;
	}
	$list = apply_filters(
		'fc_countries',
		array(
			'RS' => 'Srbija',
			'ME' => 'Crna Gora',
			'BA' => 'Bosna i Hercegovina',
			'HR' => 'Hrvatska',
			'SI' => 'Slovenija',
			'MK' => 'Severna Makedonija',
			'AL' => 'Albanija',
			'XK' => 'Kosovo',
			'BG' => 'Bugarska',
			'RO' => 'Rumunija',
			'HU' => 'Mađarska',
			'GR' => 'Grčka',
			'TR' => 'Turska',
			'AT' => 'Austrija',
			'DE' => 'Nemačka',
			'IT' => 'Italija',
			'FR' => 'Francuska',
			'CH' => 'Švajcarska',
			'NL' => 'Holandija',
			'BE' => 'Belgija',
			'LU' => 'Luksemburg',
			'CZ' => 'Češka',
			'SK' => 'Slovačka',
			'PL' => 'Poljska',
			'ES' => 'Španija',
			'PT' => 'Portugal',
			'GB' => 'Velika Britanija',
			'IE' => 'Irska',
			'DK' => 'Danska',
			'SE' => 'Švedska',
			'NO' => 'Norveška',
			'FI' => 'Finska',
			'EE' => 'Estonija',
			'LV' => 'Letonija',
			'LT' => 'Litvanija',
			'MD' => 'Moldavija',
			'UA' => 'Ukrajina',
			'BY' => 'Belorusija',
			'RU' => 'Rusija',
			'KZ' => 'Kazahstan',
			'UZ' => 'Uzbekistan',
			'AM' => 'Jermenija',
			'CY' => 'Kipar',
			'MT' => 'Malta',
			'IS' => 'Island',
			'LI' => 'Lihtenštajn',
			'SM' => 'San Marino',
		)
	);
	return $list;
}

/**
 * Naziv države po kodu.
 *
 * @param string $code ISO2 kod.
 * @return string
 */
function fc_country_name( $code ) {
	$list = fc_countries();
	$code = strtoupper( (string) $code );
	return $list[ $code ] ?? $code;
}

/**
 * Da li je kod validna država iz liste.
 *
 * @param string $code ISO2 kod.
 * @return bool
 */
function fc_is_country( $code ) {
	return isset( fc_countries()[ strtoupper( (string) $code ) ] );
}

/**
 * HTML zastavice (ili prazno ako slika ne postoji).
 *
 * @param string $code ISO2 kod.
 * @return string
 */
function fc_flag( $code ) {
	$code = strtolower( (string) $code );
	if ( ! $code || ! file_exists( FC_DIR . '/assets/flags/' . $code . '.png' ) ) {
		return '<span class="inline-block text-[10px] font-semibold text-slate-500">' . esc_html( strtoupper( $code ) ) . '</span>';
	}
	return sprintf(
		'<img src="%s" alt="%s" class="inline-block w-5 h-auto rounded-sm" loading="lazy">',
		esc_url( FC_URI . '/assets/flags/' . $code . '.png' ),
		esc_attr( strtoupper( $code ) )
	);
}
