<?php
/** Funzioni usate nelle pagine. Un dato vuoto non si vede; chi gestisce il sito vede un promemoria giallo. */
defined( 'ABSPATH' ) || exit;

function cam_manca( $t ) {
	if ( is_user_logged_in() && current_user_can( 'edit_pages' ) ) {
		echo '<span class="cam-manca">' . esc_html( $t ) . '</span>';
	}
}
function cam_t( $pagina, $k ) { echo esc_html( cam_testo( $pagina, $k ) ); }
function cam_img( $f ) { echo esc_url( get_template_directory_uri() . '/assets/img/' . $f ); }
function cam_pagina( $slug, $h = '' ) { echo esc_url( home_url( $slug ? "/$slug/" : '/' ) . $h ); }

function cam_campo( $k, $manca = '', $prima = '' ) {
	$d = cam_dati();
	if ( '' !== $d[ $k ] ) {
		echo esc_html( $prima . $d[ $k ] );
	} elseif ( $manca && current_user_can( 'edit_pages' ) ) {
		echo esc_html( $prima );
		cam_manca( $manca );
	}
}
function cam_link( $k ) {
	$d = cam_dati();
	if ( 'tel' === $k ) {
		echo esc_attr( 'tel:' . cam_tel( $d['telefono'] ) );
	} elseif ( 'wa' === $k ) {
		echo esc_url( 'https://wa.me/' . ltrim( cam_tel( $d['whatsapp'] ), '+' ) . '?text=' . rawurlencode( $d['wa_testo'] ) );
	} else {
		$m = array( 'ig' => 'instagram', 'fb' => 'facebook', 'maps' => 'maps' );
		echo esc_url( $d[ $m[ $k ] ] );
	}
}

function cam_foto( $p, $stile ) {
	if ( $p['foto'] && wp_attachment_is_image( $p['foto'] ) ) {
		echo wp_get_attachment_image( $p['foto'], 'large', false, array( 'style' => $stile && false === strpos( $stile, ' height:' ) ? $stile . '; height: auto' : $stile, 'alt' => 'Ritratto di ' . $p['nome'], 'sizes' => '(max-width: 760px) 260px, 360px' ) );
	} elseif ( $p['primo'] ) {
		printf( '<img src="%s" alt="%s" style="%s">', esc_url( get_template_directory_uri() . '/assets/img/domenico-cammareri.jpg' ), esc_attr( 'Ritratto di ' . $p['nome'] ), esc_attr( $stile ) );
	} else {
		printf( '<svg viewBox="0 0 100 100" preserveAspectRatio="xMidYMid slice" aria-hidden="true" style="%s"><circle cx="38" cy="45" r="3.4" fill="#0E3B3F"></circle><circle cx="62" cy="45" r="3.4" fill="#0E3B3F"></circle><path d="M38 58Q50 70 62 58" fill="none" stroke="#0E3B3F" stroke-width="3" stroke-linecap="round"></path></svg>', esc_attr( $stile ) );
	}
}
/** Volti di «Chi siamo»: la foto, oppure il disegno che sorride. */
function cam_volti() {
	$c = array( '#0E3B3F', '#85D4D0', '#F3E6D3', '#DDF2F0' );
	$n = count( cam_persone() );
	echo '<ul class="gente gente-' . ( $n < 4 ? (int) $n : 'tanti' ) . '">';
	foreach ( cam_persone() as $i => $p ) {
		echo '<li><div class="volto" style="background: ' . esc_attr( $i ? $c[ 1 + ( $i - 1 ) % 3 ] : $c[0] ) . '">';
		if ( $p['foto'] || $p['primo'] ) {
			cam_foto( $p, '' );
		} else {
			echo '<i></i><i></i><b></b>';
		}
		echo '</div><strong>' . esc_html( $p['nome'] ) . '</strong><span>' . esc_html( $p['ruolo'] ) . '</span></li>';
	}
	echo '</ul>';
}
function cam_ingresso( $stile ) {
	$d = cam_dati();
	if ( $d['ingresso'] && wp_attachment_is_image( $d['ingresso'] ) ) {
		echo wp_get_attachment_image( $d['ingresso'], 'large', false, array( 'style' => $stile . '; height: auto', 'alt' => 'L’ingresso dello studio in ' . $d['indirizzo'] ) );
	} elseif ( current_user_can( 'edit_pages' ) ) {
		echo '<div style="' . esc_attr( $stile ) . '; background: #DDF2F0; display: flex; align-items: center; justify-content: center">';
		cam_manca( '[Foto dell’ingresso]' );
		echo '</div>';
	}
}

/** Fascia «Oggi»: gli orari del giorno, o l'avviso se c'è (ferie, chiusure). */
function cam_oggi() {
	$d = cam_dati();
	$avviso = $d['avviso'] && ( ! $d['avviso_fino'] || $d['avviso_fino'] >= wp_date( 'Y-m-d' ) ) ? $d['avviso'] : '';
	$g = array( 'lv' => array( $d['lv_da'], $d['lv_a'] ), 'sab' => array( $d['sab_da'], $d['sab_a'] ), 'dom' => array( $d['dom_da'], $d['dom_a'] ) );
	$n = (int) wp_date( 'N' );
	$o = $g[ $n < 6 ? 'lv' : ( 6 === $n ? 'sab' : 'dom' ) ];
	$t = $avviso ? $avviso : ( $o[0] && $o[1] ? "Aperti dalle {$o[0]} alle {$o[1]}." : 'Oggi lo studio è chiuso.' );
	echo '<span' . ( $avviso ? '' : ' data-orari="' . esc_attr( wp_json_encode( $g ) ) . '"' ) . '>' . esc_html( $t ) . '</span> ' . esc_html( $d['urgente'] );
}
function cam_scheda() {
	$d = cam_dati();
	$r = array( 'Lun – Ven' => array( $d['lv_da'], $d['lv_a'] ), 'Sabato' => array( $d['sab_da'], $d['sab_a'] ), 'Domenica' => array( $d['dom_da'], $d['dom_a'] ) );
	$dt = '<dt style="color: #3F6467">%s</dt><dd style="margin: 0; min-width: 0; overflow-wrap: anywhere">';
	foreach ( $r as $k => $o ) {
		if ( $o[0] && $o[1] ) {
			printf( $dt . '%s – %s</dd>', esc_html( $k ), esc_html( $o[0] ), esc_html( $o[1] ) );
		}
	}
	printf( $dt . '<a href="tel:%s">%s</a></dd>', 'Telefono', esc_attr( cam_tel( $d['telefono'] ) ), esc_html( $d['telefono'] ) );
	if ( $d['email'] ) {
		printf( $dt . '<a href="mailto:%s">%s</a></dd>', 'Email', esc_attr( antispambot( $d['email'] ) ), esc_html( antispambot( $d['email'] ) ) );
	} elseif ( current_user_can( 'edit_pages' ) ) {
		printf( $dt, 'Email' );
		cam_manca( '[email dello studio]' );
		echo '</dd>';
	}
}
function cam_dove() {
	$d = cam_dati();
	$t = $d['indirizzo'] . '.';
	if ( $d['lv_da'] && $d['lv_a'] ) {
		$t .= " Dal lunedì al venerdì {$d['lv_da']}–{$d['lv_a']}";
		$t .= $d['sab_da'] && $d['sab_a'] ? ", sabato {$d['sab_da']}–{$d['sab_a']}." : '.';
	}
	echo esc_html( $t );
}
function cam_storia() {
	$d = cam_dati();
	echo esc_html( 'Siamo in ' . lcfirst( preg_replace( '/,?\s*\d+\w*$/u', '', $d['indirizzo'] ) ) . ', a ' . $d['citta'] );
	cam_campo( 'anno', '[anno di apertura]', ', dal ' );
	echo '. ';
	cam_campo( 'storia', '[Una riga di storia, con le parole del dottore.]' );
}
function cam_legale() {
	$d = cam_dati();
	echo esc_html( 'Direttore sanitario: ' . $d['direttore'] );
	cam_campo( 'albo', '[iscrizione all’Albo]', ' · ' );
	cam_campo( 'piva', '[P.IVA]', $d['piva'] ? ' · P.IVA ' : ' · ' );
}
function cam_privacy() {
	$id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		printf( '<a href="%s" style="color: inherit; display: inline-block; padding: 10px 0">Privacy</a>', esc_url( get_permalink( $id ) ) );
	} else {
		cam_manca( '[Privacy: pagina da completare e pubblicare]' );
	}
}
/** Contenuto di privacy, pagine libere e pagina non trovata. */
function cam_contenuto() {
	if ( is_404() ) {
		echo '<h1>Questa pagina non c’è.</h1><p>Forse l’indirizzo è cambiato. Dalla home trovi le cure, gli orari e i contatti dello studio.</p>';
		printf( '<p><a href="%s">Vai alla home</a></p>', esc_url( home_url( '/' ) ) );
		return;
	}
	while ( have_posts() ) {
		the_post();
		the_title( '<h1>', '</h1>' );
		the_content();
	}
	rewind_posts();
}
