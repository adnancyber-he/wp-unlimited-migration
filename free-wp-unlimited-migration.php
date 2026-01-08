<?php
/**
 * Plugin Name: Free WP Unlimited Migration
 * Plugin URI: https://example.com/free-wp-migration
 * Description: A 100% free migration tool supporting unlimited file sizes, chunked uploads, and full site backup/restore.
 * Version: 1.0.0
 * Author: OpenSource Contributor
 * Author URI: https://bitymite.netfly.com
 * License: GPLv2 or later
 * Text Domain: free-wp-unlimited-migration
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// Define Constants
define( 'FWP_MIGRATION_VERSION', '1.0.0' );
define( 'FWP_MIGRATION_DIR', plugin_dir_path( __FILE__ ) );
define( 'FWP_MIGRATION_URL', plugin_dir_url( __FILE__ ) );
define( 'FWP_MIGRATION_STORAGE', wp_upload_dir()['basedir'] . '/fwp-migration-backups' );

// Include Core Classes
require_once FWP_MIGRATION_DIR . 'includes/class-fwp-utils.php';
require_once FWP_MIGRATION_DIR . 'includes/class-fwp-export.php';
require_once FWP_MIGRATION_DIR . 'includes/class-fwp-import.php';
require_once FWP_MIGRATION_DIR . 'includes/class-fwp-search-replace.php';
require_once FWP_MIGRATION_DIR . 'includes/class-fwp-admin.php';

// Initialize Plugin
function fwp_migration_init() {
    $admin = new FWP_Migration_Admin();
    $admin->init();
    
    // Create storage directory if it doesn't exist
    if ( ! file_exists( FWP_MIGRATION_STORAGE ) ) {
        wp_mkdir_p( FWP_MIGRATION_STORAGE );
        // Add index.php and .htaccess to protect directory
        file_put_contents( FWP_MIGRATION_STORAGE . '/index.php', '<?php // Silence is golden' );
        file_put_contents( FWP_MIGRATION_STORAGE . '/.htaccess', 'deny from all' );
    }
}
add_action( 'plugins_loaded', 'fwp_migration_init' );

// Activation Hook
register_activation_hook( __FILE__, 'fwp_migration_activate' );
function fwp_migration_activate() {
    // Check requirements?
}
