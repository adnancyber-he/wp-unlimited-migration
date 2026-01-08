<div class="fwp-card">
    <h3><?php _e( 'Import Site', 'free-wp-unlimited-migration' ); ?></h3>
    <p><?php _e( 'Drag and drop your backup file here to restore.', 'free-wp-unlimited-migration' ); ?></p>
    
    <div id="fwp-drop-zone">
        <p><?php _e( 'Drop file here or click to upload', 'free-wp-unlimited-migration' ); ?></p>
        <input type="file" id="fwp-import-file" style="display:none;" />
    </div>

    <div id="fwp-import-progress" style="display:none; margin-top: 20px;">
        <div class="fwp-progress-bar">
            <div class="fwp-progress-fill" style="width: 0%;"></div>
        </div>
        <p class="fwp-progress-text"><?php _e( 'Waiting...', 'free-wp-unlimited-migration' ); ?></p>
    </div>
</div>
