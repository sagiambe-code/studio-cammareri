<?php
/** Dati dello studio: valori di partenza e lettura. */
defined( 'ABSPATH' ) || exit;

/** Indirizzo della pagina => chiave dei testi. */
function cam_pagine() {
	return array( '' => 'home', 'chi-siamo' => 'chi-siamo', 'ortodonzia' => 'ortodonzia', 'odontoiatria-pediatrica' => 'pediatrica', 'igiene-prevenzione' => 'igiene', 'conservativa-endodonzia' => 'conservativa' );
}

function cam_dati() {
	return wp_parse_args( get_option( 'cam_dati', array() ), array(
		'telefono' => '0923 713198', 'whatsapp' => '393 4413566', 'wa_testo' => 'Buongiorno, vorrei prenotare una visita.', 'email' => '',
		'indirizzo' => 'Via Dante Alighieri, 227', 'cap' => '', 'citta' => 'Marsala',
		'instagram' => 'https://www.instagram.com/studiodentisticocammareri/', 'facebook' => 'https://www.facebook.com/studiodentisticocammareri',
		'maps' => 'https://www.google.com/maps/search/?api=1&query=Studio+Dentistico+Cammareri+Via+Dante+Alighieri+227+Marsala',
		'lv_da' => '9:00', 'lv_a' => '19:30', 'sab_da' => '9:00', 'sab_a' => '19:00', 'dom_da' => '', 'dom_a' => '',
		'urgente' => 'Dolore acuto, gonfiore o trauma dentale? Chiamaci.', 'avviso' => '', 'avviso_fino' => '', 'urgenze' => '',
		'anno' => '', 'storia' => '', 'ingresso' => 0,
		'direttore' => 'Dott. Domenico Cammareri', 'albo' => '', 'piva' => '',
	) );
}

function cam_persone() {
	$p = get_option( 'cam_persone', null );
	if ( null === $p ) {
		$p = array( array( 'nome' => 'Dott. Domenico Cammareri', 'ruolo' => 'Odontoiatra, direttore sanitario', 'cosa' => '', 'foto' => 0 ) );
	}
	$o = array();
	foreach ( (array) $p as $i => $x ) {
		if ( ! empty( $x['nome'] ) ) {
			$x += array( 'ruolo' => '', 'cosa' => '', 'foto' => 0 );
			$x['cosa'] = $x['cosa'] ? $x['cosa'] : $x['ruolo'];
			$x['primo'] = 0 === (int) $i;
			$o[] = $x;
		}
	}
	return $o;
}

function cam_recensioni() {
	return array_values( array_filter( (array) get_option( 'cam_recensioni', array() ), function ( $r ) { return ! empty( $r['testo'] ) && ! empty( $r['nome'] ); } ) );
}

function cam_domande_tutte() {
	$d = get_option( 'cam_domande', null );
	return null !== $d ? (array) $d : array(
		array( 'domanda' => 'Sentirò dolore?', 'risposta' => '' ),
		array( 'domanda' => 'Quando portare un bambino?', 'risposta' => '' ),
		array( 'domanda' => 'Cosa porto alla prima visita?', 'risposta' => 'L’elenco dei farmaci che prendi e, se li hai, radiografie e referti recenti.' ),
	);
}
/** Una domanda senza risposta non compare sul sito. */
function cam_domande() {
	return array_values( array_filter( cam_domande_tutte(), function ( $d ) { return ! empty( $d['domanda'] ) && ! empty( $d['risposta'] ); } ) );
}

function cam_testi_base() {
	static $t = null;
	if ( null === $t ) {
		$t = require get_template_directory() . '/inc/testi.php';
	}
	return $t;
}
function cam_testo( $pagina, $k ) {
	$o = get_option( 'cam_testi', array() );
	if ( isset( $o[ $pagina ][ $k ] ) && '' !== $o[ $pagina ][ $k ] ) {
		return $o[ $pagina ][ $k ];
	}
	$b = cam_testi_base();
	return isset( $b[ $pagina ]['testi'][ $k ] ) ? $b[ $pagina ]['testi'][ $k ] : '';
}

/** 0923 713198 → +390923713198 */
function cam_tel( $n ) {
	$n = preg_replace( '/[^0-9+]/', '', (string) $n );
	if ( '' === $n || '+' === $n[0] ) {
		return $n;
	}
	return 0 === strpos( $n, '00' ) ? '+' . substr( $n, 2 ) : '+39' . $n;
}
/** 9:00 → 09:00 */
function cam_ora( $o ) {
	return preg_match( '/^(\d{1,2})[:.](\d{2})$/', trim( $o ), $m ) ? sprintf( '%02d:%02d', $m[1], $m[2] ) : $o;
}
