<?php
/**
 * Deinstallation: entfernt Plugin-Optionen sowie Rolle und Capability.
 * Fortbildungen und Anmeldungen (Inhalte) bleiben erhalten; das Löschen von
 * Inhalten ist eine separate, ausdrücklich zu autorisierende Produktentscheidung.
 *
 * @package flz_ibf_anmeldung
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) || ! defined( 'ABSPATH' ) ) {
	exit;
}

delete_option( 'flz_ibf_absender_name' );
delete_option( 'flz_ibf_absender_email' );
delete_option( 'flz_ibf_erinnerung_tage' );
delete_option( 'flz_ibf_aufbewahrung_monate' );
delete_option( 'flz_ibf_loeschlauf' );

// Mail-Templates (Betreff + Text je Mailtyp).
$mail_types = array( 'eingang', 'zusage', 'warteliste', 'platz_frei', 'fixiert', 'erinnerung' );
foreach ( $mail_types as $key ) {
	delete_option( 'flz_ibf_mail_' . $key . '_subject' );
	delete_option( 'flz_ibf_mail_' . $key . '_body' );
}

// Cron-Hook der Erinnerungs-Mail entfernen.
if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
	wp_clear_scheduled_hook( 'flz_ibf_erinnerung_cron' );
}

remove_role( 'ibf_verwalter' );
$admin = get_role( 'administrator' );
if ( $admin ) {
	$admin->remove_cap( 'ibf_verwaltung' );
}
