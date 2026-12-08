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

remove_role( 'ibf_verwalter' );
$admin = get_role( 'administrator' );
if ( $admin ) {
	$admin->remove_cap( 'ibf_verwaltung' );
}
