<?php
/**
 * Plugin Name: STT Widya Agape Dashboard
 * Plugin URI:  https://github.com/darc90/stt-widya-agape-dashboard
 * Description: Dashboard universitas untuk mengelola artikel, foto, biaya fakultas, jadwal dosen dan jadwal event.
 * Version:     1.1.0
 * Author:      Tim STT Widya Agape
 * Text Domain: swda
 * Update URI:  https://github.com/darc90/stt-widya-agape-dashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SWDA_VERSION', '1.1.0' );
define( 'SWDA_DIR', plugin_dir_path( __FILE__ ) );
define( 'SWDA_URL', plugin_dir_url( __FILE__ ) );
define( 'SWDA_SLUG', 'stt-widya-agape-dashboard' );

require_once SWDA_DIR . 'includes/class-swda-db.php';
require_once SWDA_DIR . 'includes/class-swda-artikel.php';
require_once SWDA_DIR . 'includes/class-swda-admin.php';
require_once SWDA_DIR . 'includes/class-swda-public.php';

add_action( 'plugins_loaded', function() {
    SWDA_DB::maybe_install();
    new SWDA_Admin();
    new SWDA_Public();
} );

register_activation_hook( __FILE__, 'swda_activate' );
function swda_activate() {
    SWDA_DB::install();
    add_option( 'swda_db_version', SWDA_VERSION );
}

register_deactivation_hook( __FILE__, 'swda_deactivate' );
function swda_deactivate() {
    // Sengaja tidak hapus tabel saat nonaktifkan agar data aman.
}

// Auto-update dari GitHub Releases (Plugin Update Checker v5.6).
require_once SWDA_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';

$swda_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
    'https://github.com/darc90/stt-widya-agape-dashboard/',
    __FILE__,
    SWDA_SLUG
);

$swda_update_checker->setBranch( 'main' );
$swda_update_checker->getVcsApi()->enableReleaseAssets( '/\.zip$/i' );
