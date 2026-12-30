<?php
/** Alla prima attivazione crea le pagine. Non tocca quelle che esistono già. */
defined( 'ABSPATH' ) || exit;

add_action( 'after_switch_theme', function () {
	$nomi = array( '' => 'Home', 'chi-siamo' => 'Chi siamo', 'ortodonzia' => 'Ortodonzia', 'odontoiatria-pediatrica' => 'Odontoiatria pediatrica', 'igiene-prevenzione' => 'Igiene e prevenzione', 'conservativa-endodonzia' => 'Conservativa ed endodonzia' );
	foreach ( $nomi as $slug => $nome ) {
		$s = $slug ? $slug : 'home';
		$p = get_page_by_path( $s );
		$id = $p ? $p->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $nome, 'post_name' => $s, 'comment_status' => 'closed' ) );
		if ( '' === $slug && 'page' !== get_option( 'show_on_front' ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
		}
	}
	$id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( ! get_option( 'cam_privacy_fatta' ) ) {
		$dati = array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Privacy', 'post_name' => 'privacy', 'post_content' => file_get_contents( get_template_directory() . '/inc/privacy.html' ) );
		if ( $id && 'publish' !== get_post_status( $id ) && get_post( $id ) ) {
			$dati['ID'] = $id;
		} elseif ( $id && 'publish' === get_post_status( $id ) ) {
			$dati = null;
		}
		if ( $dati ) {
			update_option( 'wp_page_for_privacy_policy', wp_insert_post( $dati ) );
		}
		update_option( 'cam_privacy_fatta', 1 );
	}
	if ( ! get_option( 'permalink_structure' ) ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
	}
	update_option( 'default_comment_status', 'closed' );
	flush_rewrite_rules();
} );
