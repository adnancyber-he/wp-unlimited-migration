<div class="fwp-card">
    <h3><?php _e( 'Export Site', 'free-wp-unlimited-migration' ); ?></h3>
    <p><?php _e( 'Create a backup of your website including database and files.', 'free-wp-unlimited-migration' ); ?></p>
    
    <div id="fwp-export-controls">
        <button id="fwp-start-export" class="button button-primary button-hero">
            <?php _e( 'Export To File', 'free-wp-unlimited-migration' ); ?>
        </button>
    </div>

    <div id="fwp-export-progress" style="display:none; margin-top: 20px;">
        <div class="fwp-progress-bar">
            <div class="fwp-progress-fill" style="width: 0%;"></div>
        </div>
        <p class="fwp-progress-text"><?php _e( 'Initializing...', 'free-wp-unlimited-migration' ); ?></p>
    </div>
    
    <div id="fwp-export-result" style="display:none; margin-top: 20px;">
        <p class="success-message"><?php _e( 'Export Complete!', 'free-wp-unlimited-migration' ); ?><br>
        <a href="#" id="fwp-download-link" class="button button-primary"><?php _e( 'Download', 'free-wp-unlimited-migration' ); ?></a></p>
    </div>
</div>
