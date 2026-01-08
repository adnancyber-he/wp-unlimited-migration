<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class FWP_Migration_Admin {

    public function init() {
        add_action( 'admin_menu', array( $this, 'add_plugin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        
        // Register AJAX handlers
        add_action( 'wp_ajax_fwp_export_step', array( 'FWP_Migration_Export', 'ajax_export_step' ) );
        add_action( 'wp_ajax_fwp_import_chunk', array( 'FWP_Migration_Import', 'ajax_import_chunk' ) );
        add_action( 'wp_ajax_fwp_import_process', array( 'FWP_Migration_Import', 'ajax_import_process' ) );
        add_action( 'wp_ajax_fwp_download_file', array( $this, 'ajax_download_file' ) );
    }

    public function ajax_download_file() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }
        
        $id = isset( $_GET['id'] ) ? sanitize_text_field( $_GET['id'] ) : '';
        if ( ! $id ) wp_die( 'Invalid ID' );
        
        $file = FWP_MIGRATION_STORAGE . '/' . $id . '/archive.zip';
        if ( ! file_exists( $file ) ) wp_die( 'File not found' );
        
        header( 'Content-Type: application/zip' );
        header( 'Content-Disposition: attachment; filename="backup-' . $id . '.zip"' );
        header( 'Content-Length: ' . filesize( $file ) );
        readfile( $file );
        exit;
    }

    public function add_plugin_menu() {
        add_menu_page(
            __( 'Free WP Migration', 'free-wp-unlimited-migration' ),
            __( 'Free Migration', 'free-wp-unlimited-migration' ),
            'manage_options',
            'fwp-migration',
            array( $this, 'render_admin_page' ),
            'dashicons-upload',
            99
        );
    }

    public function enqueue_assets( $hook ) {
        if ( 'toplevel_page_fwp-migration' !== $hook ) {
            return;
        }

        wp_enqueue_style( 'fwp-migration-css', FWP_MIGRATION_URL . 'assets/css/style.css', array(), FWP_MIGRATION_VERSION );
        wp_enqueue_script( 'fwp-migration-js', FWP_MIGRATION_URL . 'assets/js/admin.js', array( 'jquery' ), FWP_MIGRATION_VERSION, true );

        wp_localize_script( 'fwp-migration-js', 'fwpData', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'fwp_migration_nonce' ),
            'strings' => array(
                'error' => __( 'An error occurred. Please try again.', 'free-wp-unlimited-migration' ),
                'uploading' => __( 'Uploading...', 'free-wp-unlimited-migration' ),
                'exporting' => __( 'Exporting...', 'free-wp-unlimited-migration' ),
                'complete' => __( 'Complete!', 'free-wp-unlimited-migration' )
            )
        ));
    }

    public function render_admin_page() {
        $active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'export';
        include FWP_MIGRATION_DIR . 'templates/admin-page.php';
    }
}
