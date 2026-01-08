<div class="wrap fwp-migration-wrap">
    <h1><?php _e( 'Free WP Unlimited Migration', 'free-wp-unlimited-migration' ); ?></h1>
    
    <h2 class="nav-tab-wrapper">
        <a href="?page=fwp-migration&tab=export" class="nav-tab <?php echo $active_tab == 'export' ? 'nav-tab-active' : ''; ?>"><?php _e( 'Export', 'free-wp-unlimited-migration' ); ?></a>
        <a href="?page=fwp-migration&tab=import" class="nav-tab <?php echo $active_tab == 'import' ? 'nav-tab-active' : ''; ?>"><?php _e( 'Import', 'free-wp-unlimited-migration' ); ?></a>
        <a href="?page=fwp-migration&tab=settings" class="nav-tab <?php echo $active_tab == 'settings' ? 'nav-tab-active' : ''; ?>"><?php _e( 'Settings', 'free-wp-unlimited-migration' ); ?></a>
    </h2>

    <div class="fwp-tab-content">
        <?php
        if ( file_exists( FWP_MIGRATION_DIR . 'templates/' . $active_tab . '-tab.php' ) ) {
            include FWP_MIGRATION_DIR . 'templates/' . $active_tab . '-tab.php';
        } else {
            echo '<p>' . __( 'Tab not found.', 'free-wp-unlimited-migration' ) . '</p>';
        }
        ?>
    </div>
</div>
