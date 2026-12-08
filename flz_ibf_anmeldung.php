<?php
/**
 * Plugin Name: IBF-Anmeldung
 * Description: Verwaltung innerbetrieblicher Fortbildungen mit öffentlicher Anmeldung ohne Login, Warteliste, Auswahlmodus nach dem Anmeldeschluss, konfigurierbaren Mail-Templates, Aufbewahrungsfrist mit automatischer Löschung und CSV-Export. Keine externen Dienste, keine Composer-Abhängigkeiten.
 * Version: 0.1.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: ambulante dienste e.V.
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: flz_ibf_anmeldung
 * Domain Path: /languages
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;

defined( 'FLZ_IBF_ANMELDUNG_VERSION' ) || define( 'FLZ_IBF_ANMELDUNG_VERSION', '0.1.0' );
defined( 'FLZ_IBF_ANMELDUNG_FILE' ) || define( 'FLZ_IBF_ANMELDUNG_FILE', __FILE__ );
defined( 'FLZ_IBF_ANMELDUNG_DIR' ) || define( 'FLZ_IBF_ANMELDUNG_DIR', plugin_dir_path( __FILE__ ) );

require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-logic.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-store.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-mailer.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-service.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-csv.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-capabilities.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-post-types.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-settings.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-frontend.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-admin.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-privacy.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-cron.php';
require_once FLZ_IBF_ANMELDUNG_DIR . 'includes/class-flz-ibf-plugin.php';

register_activation_hook( __FILE__, array( 'Flz_Ibf_Capabilities', 'activate' ) );
register_activation_hook( __FILE__, array( 'Flz_Ibf_Cron', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Flz_Ibf_Capabilities', 'deactivate' ) );
register_deactivation_hook( __FILE__, array( 'Flz_Ibf_Cron', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'Flz_Ibf_Plugin', 'boot' ) );
