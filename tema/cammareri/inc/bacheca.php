<?php
/** Menu «Studio» in bacheca. */
defined( 'ABSPATH' ) || exit;

function cam_schede() {
	return array( 'dati' => 'Contatti e orari', 'persone' => 'Persone', 'recensioni' => 'Recensioni', 'domande' => 'Domande', 'testi' => 'Testi delle pagine' );
}
/** Campi della prima scheda: titolo del gruppo => campi. */
function cam_campi() {
	return array(
		'Contatti' => array( 'telefono' => 'Telefono', 'whatsapp' => 'Numero WhatsApp', 'wa_testo' => 'Messaggio già scritto su WhatsApp', 'email' => 'Email', 'indirizzo' => 'Indirizzo', 'cap' => 'CAP', 'citta' => 'Città', 'maps' => 'Link alla scheda Google', 'instagram' => 'Instagram', 'facebook' => 'Facebook' ),
		'Orari' => array( 'lv' => 'Lunedì – venerdì', 'sab' => 'Sabato', 'dom' => 'Domenica' ),
		'Fascia «Oggi»' => array( 'avviso' => 'Avviso al posto degli orari (ferie, chiusure)', 'avviso_fino' => 'Mostra l’avviso fino al', 'urgente' => 'Frase per chi ha dolore' ),
		'Lo studio' => array( 'anno' => 'Anno di apertura', 'storia' => 'Una riga di storia', 'urgenze' => 'Come gestite le urgenze', 'ingresso' => 'Foto dell’ingresso' ),
		'Dati di legge' => array( 'direttore' => 'Direttore sanitario', 'albo' => 'Iscrizione all’Albo', 'piva' => 'Partita IVA' ),
	);
}

add_action( 'admin_menu', function () {
	add_menu_page( 'Studio', 'Studio', 'edit_pages', 'cam-studio', 'cam_bacheca', 'dashicons-smiley', 3 );
} );
add_action( 'admin_init', function () {
	foreach ( array_keys( cam_schede() ) as $k ) {
		register_setting( "cam_$k", "cam_$k", array( 'type' => 'array', 'sanitize_callback' => "cam_pulisci_$k", 'show_in_rest' => false ) );
		add_filter( "option_page_capability_cam_$k", function () { return 'edit_pages'; } );
	}
} );
add_action( 'admin_enqueue_scripts', function ( $h ) {
	if ( 'toplevel_page_cam-studio' === $h ) {
		wp_enqueue_media();
		wp_enqueue_script( 'cam-bacheca', get_template_directory_uri() . '/assets/js/bacheca.js', array( 'jquery' ), CAM_VER, true );
	}
} );

function cam_pulisci_dati( $v ) {
	$o = array();
	foreach ( array_keys( cam_dati() ) as $k ) {
		$x = isset( $v[ $k ] ) ? $v[ $k ] : '';
		if ( in_array( $k, array( 'instagram', 'facebook', 'maps' ), true ) ) {
			$o[ $k ] = esc_url_raw( trim( $x ) );
		} elseif ( 'email' === $k ) {
			$o[ $k ] = sanitize_email( $x );
			if ( $x && ! $o[ $k ] ) {
				add_settings_error( 'cam_dati', 'email', 'L’email non è valida: controllala e salva di nuovo.' );
			}
		} elseif ( 'ingresso' === $k ) {
			$o[ $k ] = absint( $x );
		} else {
			$o[ $k ] = sanitize_text_field( $x );
		}
	}
	return $o;
}
function cam_righe( $v, $campi ) {
	$o = array();
	foreach ( (array) $v as $r ) {
		$n = array();
		foreach ( $campi as $c ) {
			$x = isset( $r[ $c ] ) ? $r[ $c ] : '';
			$n[ $c ] = 'foto' === $c ? absint( $x ) : ( in_array( $c, array( 'risposta', 'testo' ), true ) ? sanitize_textarea_field( $x ) : sanitize_text_field( $x ) );
		}
		if ( array_filter( $n ) ) {
			$o[] = $n;
		}
	}
	return $o;
}
function cam_pulisci_persone( $v ) { return cam_righe( $v, array( 'nome', 'ruolo', 'cosa', 'foto' ) ); }
function cam_pulisci_recensioni( $v ) { return cam_righe( $v, array( 'testo', 'nome', 'fonte' ) ); }
function cam_pulisci_domande( $v ) { return cam_righe( $v, array( 'domanda', 'risposta' ) ); }
/** Salva solo i testi cambiati; un campo svuotato torna al testo di partenza. */
function cam_pulisci_testi( $v ) {
	$o = (array) get_option( 'cam_testi', array() );
	foreach ( cam_testi_base() as $p => $b ) {
		if ( ! isset( $v[ $p ] ) || ! is_array( $v[ $p ] ) ) {
			continue;
		}
		$o[ $p ] = array();
		foreach ( $b['testi'] as $k => $base ) {
			$x = isset( $v[ $p ][ $k ] ) ? sanitize_text_field( $v[ $p ][ $k ] ) : '';
			if ( '' !== $x && $x !== $base ) {
				$o[ $p ][ $k ] = $x;
			}
		}
	}
	return $o;
}

function cam_input( $nome, $val, $id, $tipo = 'text' ) {
	if ( 'area' === $tipo ) {
		printf( '<textarea id="%s" name="%s" rows="3" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $nome ), esc_textarea( $val ) );
	} else {
		printf( '<input type="%s" id="%s" name="%s" value="%s" class="%s">', esc_attr( $tipo ), esc_attr( $id ), esc_attr( $nome ), esc_attr( $val ), 'date' === $tipo ? '' : 'large-text' );
	}
}
function cam_scegli_foto( $nome, $id ) {
	$u = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
	printf( '<div class="cam-foto"><input type="hidden" name="%s" value="%s"><img src="%s" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:12px;margin-bottom:8px;display:%s"><button type="button" class="button cam-scegli">Scegli la foto</button> <button type="button" class="button-link-delete cam-togli" style="display:%s">Togli</button></div>', esc_attr( $nome ), esc_attr( $id ? $id : '' ), esc_url( $u ), $u ? 'block' : 'none', $u ? 'inline-block' : 'none' );
}

function cam_bacheca() {
	$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'dati'; // phpcs:ignore
	$tab = array_key_exists( $tab, cam_schede() ) ? $tab : 'dati';
	$base = admin_url( 'admin.php?page=cam-studio&tab=' );
	echo '<div class="wrap" style="max-width:860px"><h1>Studio Dentistico Cammareri</h1><p>Da qui cambi quello che si legge sul sito. Un campo vuoto non compare ai visitatori.</p><nav class="nav-tab-wrapper">';
	foreach ( cam_schede() as $k => $n ) {
		printf( '<a href="%s" class="nav-tab%s">%s</a>', esc_url( $base . $k ), $k === $tab ? ' nav-tab-active' : '', esc_html( $n ) );
	}
	echo '</nav>';
	settings_errors();
	$pag = 'home';
	if ( 'testi' === $tab ) {
		$t = cam_testi_base();
		$pag = isset( $_GET['pagina'] ) && isset( $t[ $_GET['pagina'] ] ) ? sanitize_key( $_GET['pagina'] ) : 'home'; // phpcs:ignore
		echo '<p style="margin-top:18px">';
		foreach ( $t as $k => $x ) {
			printf( '<a href="%s" class="button%s" style="margin:0 6px 6px 0">%s</a>', esc_url( $base . 'testi&pagina=' . $k ), $k === $pag ? ' button-primary' : '', esc_html( $x['nome'] ) );
		}
		echo '</p><p>Se svuoti un campo e salvi, torna il testo di partenza.</p>';
	}
	echo '<form method="post" action="options.php">';
	settings_fields( "cam_$tab" );
	call_user_func( "cam_scheda_$tab", $pag );
	submit_button( 'Salva' );
	echo '</form></div>';
}

function cam_scheda_dati() {
	$d = cam_dati();
	foreach ( cam_campi() as $g => $campi ) {
		echo '<h2>' . esc_html( $g ) . '</h2>';
		if ( 'Orari' === $g ) {
			echo '<p>Scrivi le ore così: 9:00. Lascia vuoto un giorno di chiusura.</p>';
		}
		echo '<table class="form-table" role="presentation">';
		foreach ( $campi as $k => $n ) {
			$id = "cam-$k";
			echo '<tr><th scope="row"><label for="' . esc_attr( 'Orari' === $g ? $id . '_da' : $id ) . '">' . esc_html( $n ) . '</label></th><td>';
			if ( 'Orari' === $g ) {
				foreach ( array( 'da' => 'dalle', 'a' => 'alle' ) as $x => $y ) {
					printf( '%s <input type="text" id="%s" name="cam_dati[%s]" value="%s" size="6" aria-label="%s"> ', esc_html( $y ), esc_attr( $id . '_' . $x ), esc_attr( $k . '_' . $x ), esc_attr( $d[ $k . '_' . $x ] ), esc_attr( "$n, $y" ) );
				}
			} elseif ( 'ingresso' === $k ) {
				cam_scegli_foto( 'cam_dati[ingresso]', $d[ $k ] );
			} else {
				cam_input( "cam_dati[$k]", $d[ $k ], $id, 'avviso_fino' === $k ? 'date' : 'text' );
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}
}
function cam_tabella( $opz, $righe, $n, $campi, $nome ) {
	for ( $i = 0; $i < $n; $i++ ) {
		$r = isset( $righe[ $i ] ) ? $righe[ $i ] : array();
		echo '<h2>' . esc_html( $nome . ' ' . ( $i + 1 ) ) . '</h2><table class="form-table" role="presentation">';
		foreach ( $campi as $k => $c ) {
			$id = "$opz-$i-$k";
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $c[0] ) . '</label></th><td>';
			$v = isset( $r[ $k ] ) ? $r[ $k ] : '';
			if ( 'foto' === $c[1] ) {
				cam_scegli_foto( "{$opz}[$i][$k]", $v );
			} else {
				cam_input( "{$opz}[$i][$k]", $v, $id, $c[1] );
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}
}
function cam_scheda_persone() {
	echo '<p>La prima persona è il dottore: senza foto resta il suo ritratto. Per gli altri, senza foto, compare un volto disegnato. Pubblica nomi e foto solo con il loro consenso.</p>';
	$p = get_option( 'cam_persone', null );
	cam_tabella( 'cam_persone', null === $p ? cam_persone() : $p, 6, array( 'nome' => array( 'Nome', 'text' ), 'ruolo' => array( 'Ruolo (in «Chi siamo»)', 'text' ), 'cosa' => array( 'Di cosa si occupa (in home)', 'text' ), 'foto' => array( 'Foto', 'foto' ) ), 'Persona' );
}
function cam_scheda_recensioni() {
	echo '<p>Solo recensioni vere, con il permesso di chi le ha scritte. La sezione compare quando ce n’è almeno una.</p>';
	cam_tabella( 'cam_recensioni', (array) get_option( 'cam_recensioni', array() ), 3, array( 'testo' => array( 'Testo, senza virgolette', 'area' ), 'nome' => array( 'Nome', 'text' ), 'fonte' => array( 'Da dove viene (es. Google · dicembre 2026)', 'text' ) ), 'Recensione' );
}
function cam_scheda_domande() {
	echo '<p>Una domanda senza risposta non compare sul sito.</p>';
	cam_tabella( 'cam_domande', cam_domande_tutte(), 8, array( 'domanda' => array( 'Domanda', 'text' ), 'risposta' => array( 'Risposta', 'area' ) ), 'Domanda' );
}
function cam_scheda_testi( $p ) {
	$b = cam_testi_base();
	echo '<table class="form-table" role="presentation">';
	$n = 0;
	foreach ( $b[ $p ]['testi'] as $k => $base ) {
		$et = array( 'seo_titolo' => 'Titolo su Google', 'seo_descrizione' => 'Descrizione su Google' );
		$id = "cam-t-$k";
		printf( '<tr><th scope="row"><label for="%s">%s</label></th><td>', esc_attr( $id ), esc_html( isset( $et[ $k ] ) ? $et[ $k ] : 'Testo ' . ( ++$n ) ) );
		cam_input( "cam_testi[$p][$k]", cam_testo( $p, $k ), $id, strlen( $base ) > 80 ? 'area' : 'text' );
		echo '</td></tr>';
	}
	echo '</table>';
}
