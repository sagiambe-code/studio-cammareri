<?php
/**
 * Studio Dentistico Cammareri. Tema su misura di Filo.
 *
 * inc/dati.php     valori di partenza e lettura dei dati
 * inc/mostra.php   funzioni usate nelle pagine
 * inc/bacheca.php  menu «Studio» in bacheca
 * inc/avvio.php    pagine create alla prima attivazione
 */
defined( 'ABSPATH' ) || exit;
define( 'CAM_VER', '1.0' );
require get_template_directory() . '/inc/dati.php';
require get_template_directory() . '/inc/mostra.php';
require get_template_directory() . '/inc/avvio.php';
if ( is_admin() ) {
	require get_template_directory() . '/inc/bacheca.php';
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'style', 'script', 'gallery', 'caption' ) );
} );

/** Quale pagina è aperta: decide stile, testi e descrizione. */
function cam_chiave() {
	if ( is_front_page() ) {
		return 'home';
	}
	foreach ( cam_pagine() as $slug => $k ) {
		if ( $slug && is_page( $slug ) ) {
			return $k;
		}
	}
	return '';
}

add_action( 'wp_enqueue_scripts', function () {
	$k = cam_chiave();
	$f = '/assets/css/' . ( $k ? $k : 'igiene' ) . '.css';
	wp_enqueue_style( 'cam-pagina', get_template_directory_uri() . $f, array(), CAM_VER . '.' . filemtime( get_template_directory() . $f ) );
	wp_enqueue_style( 'cam', get_stylesheet_uri(), array( 'cam-pagina' ), CAM_VER . '.' . filemtime( get_stylesheet_directory() . '/style.css' ) );
	wp_enqueue_script( 'cam', get_template_directory_uri() . '/assets/js/sito.js', array(), CAM_VER, true );
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );
}, 20 );

/* Niente commenti, emoji o contenuti incorporati: il sito resta leggero e senza cookie. */
add_filter( 'comments_open', '__return_false' );
add_filter( 'pings_open', '__return_false' );
add_action( 'admin_menu', function () { remove_menu_page( 'edit-comments.php' ); } );
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	remove_action( 'wp_head', 'feed_links', 2 );
} );

/* Titolo, descrizione e anteprima per Google, WhatsApp e social. */
add_filter( 'pre_get_document_title', function ( $t ) {
	$k = cam_chiave();
	return $k ? cam_testo( $k, 'seo_titolo' ) : $t;
} );
add_action( 'wp_head', function () {
	$k = cam_chiave();
	if ( ! $k ) {
		return;
	}
	$u = 'home' === $k ? home_url( '/' ) : get_permalink();
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( cam_testo( $k, 'seo_descrizione' ) ) );
	printf( '<meta property="og:type" content="website"><meta property="og:locale" content="it_IT"><meta property="og:title" content="%s"><meta property="og:description" content="%s"><meta property="og:url" content="%s"><meta property="og:image" content="%s">' . "\n", esc_attr( cam_testo( $k, 'seo_titolo' ) ), esc_attr( cam_testo( $k, 'seo_descrizione' ) ), esc_url( $u ), esc_url( get_template_directory_uri() . '/assets/img/studio-sala-attesa.jpg' ) );
	if ( 'home' !== $k ) {
		return;
	}
	$d = cam_dati();
	$ore = array();
	foreach ( array( array( 'lv', array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ) ), array( 'sab', array( 'Saturday' ) ), array( 'dom', array( 'Sunday' ) ) ) as $g ) {
		if ( $d[ $g[0] . '_da' ] && $d[ $g[0] . '_a' ] ) {
			$ore[] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $g[1], 'opens' => cam_ora( $d[ $g[0] . '_da' ] ), 'closes' => cam_ora( $d[ $g[0] . '_a' ] ) );
		}
	}
	$j = array(
		'@context' => 'https://schema.org',
		'@type' => 'Dentist',
		'name' => 'Studio Dentistico Cammareri',
		'url' => home_url( '/' ),
		'image' => get_template_directory_uri() . '/assets/img/studio-sala-attesa.jpg',
		'logo' => get_template_directory_uri() . '/assets/img/logo-cammareri.svg',
		'telephone' => cam_tel( $d['telefono'] ),
		'email' => $d['email'],
		'address' => array_filter( array( '@type' => 'PostalAddress', 'streetAddress' => $d['indirizzo'], 'postalCode' => $d['cap'], 'addressLocality' => $d['citta'], 'addressRegion' => 'TP', 'addressCountry' => 'IT' ) ),
		'openingHoursSpecification' => $ore,
		'sameAs' => array_values( array_filter( array( $d['instagram'], $d['facebook'] ) ) ),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( array_filter( $j ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
}, 5 );
