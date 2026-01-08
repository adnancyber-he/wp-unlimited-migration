        if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class FWP_Migration_Import {

    private static function check_auth( $data = array() ) {
        $token_file = FWP_MIGRATION_STORAGE . '/active_import_token';
        $provided_token = isset( $_POST['import_token'] ) ? $_POST['import_token'] : ( isset( $data['import_token'] ) ? $data['import_token'] : '' );
        
        if ( $provided_token && file_exists( $token_file ) ) {
            $stored_token = file_get_contents( $token_file );
            if ( hash_equals( $stored_token, $provided_token ) ) {
                return true;
            }
        }
        
        if ( check_ajax_referer( 'fwp_migration_nonce', 'nonce', false ) && current_user_can( 'manage_options' ) ) {
            return true;
        }
        
        return false;
    }

    public static function ajax_import_chunk() {
        if ( ! self::check_auth() ) {
            wp_send_json_error( array( 'message' => 'Permission denied' ) );
        }

        $file_name = isset( $_POST['file_name'] ) ? sanitize_file_name( $_POST['file_name'] ) : 'backup.zip';
        $chunk_index = isset( $_POST['chunk_index'] ) ? intval( $_POST['chunk_index'] ) : 0;
        
        $upload_dir = FWP_MIGRATION_STORAGE . '/temp_import';
        if ( ! file_exists( $upload_dir ) ) {
            wp_mkdir_p( $upload_dir );
        }
        
        $target_file = $upload_dir . '/' . $file_name;

        if ( isset( $_FILES['chunk'] ) ) {
            $chunk = file_get_contents( $_FILES['chunk']['tmp_name'] );
            if ( $chunk_index == 0 ) {
                file_put_contents( $target_file, $chunk );
            } else {
                file_put_contents( $target_file, $chunk, FILE_APPEND );
            }
            wp_send_json_success( array( 'message' => 'Chunk uploaded' ) );
        } else {
            wp_send_json_error( array( 'message' => 'No chunk received' ) );
        }
    }

    public static function ajax_import_process() {
        $data = isset( $_POST['data'] ) ? json_decode( stripslashes( $_POST['data'] ), true ) : array();

        if ( ! self::check_auth( $data ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied' ) );
        }
        
        $step = isset( $_POST['step'] ) ? sanitize_text_field( $_POST['step'] ) : 'init';
        $file_name = isset( $_POST['file_name'] ) ? sanitize_file_name( $_POST['file_name'] ) : '';

        $upload_dir = FWP_MIGRATION_STORAGE . '/temp_import';
        $zip_file = $upload_dir . '/' . $file_name;
        $extract_path = $upload_dir . '/extracted_' . md5( $file_name );

        switch ( $step ) {
            case 'init':
                if ( ! file_exists( $zip_file ) ) {
                    wp_send_json_error( array( 'message' => 'File not found.' ) );
                }
                
                // Create Security Token
                $token = wp_generate_password( 32, false );
                file_put_contents( FWP_MIGRATION_STORAGE . '/active_import_token', $token );
                
                // Save target URL
                $target_url = home_url();
                
                wp_send_json_success( array(
                    'next_step' => 'extract',
                    'file_name' => $file_name,
                    'import_token' => $token,
                    'target_url' => $target_url,
                    'message' => 'Starting extraction...',
                    'percent' => 5
                ) );
                break;

            case 'extract':
                $zip = new ZipArchive;
                if ( $zip->open( $zip_file ) === TRUE ) {
                    if ( ! file_exists( $extract_path ) ) wp_mkdir_p( $extract_path );
                    
                    $files_count = $zip->numFiles;
                    $offset = isset( $data['offset'] ) ? intval( $data['offset'] ) : 0;
                    $batch = 200;
                    
                    for ( $i = $offset; $i < min( $offset + $batch, $files_count ); $i++ ) {
                         $zip->extractTo( $extract_path, array( $zip->getNameIndex( $i ) ) );
                    }
                    $zip->close();
                    
                    if ( $offset + $batch < $files_count ) {
                         wp_send_json_success( array(
                            'next_step' => 'extract',
                            'file_name' => $file_name,
                            'import_token' => $data['import_token'],
                            'target_url' => $data['target_url'],
                            'offset' => $offset + $batch,
                            'total' => $files_count,
                            'message' => 'Extracting files (' . ($offset + $batch) . "/$files_count)...",
                            'percent' => 10 + ( ($offset/$files_count) * 40 )
                        ) );
                    } else {
                        wp_send_json_success( array(
                            'next_step' => 'db',
                            'file_name' => $file_name,
                            'import_token' => $data['import_token'],
                            'target_url' => $data['target_url'],
                            'message' => 'Extraction complete. Restoring database...',
                            'percent' => 50
                        ) );
                    }
                } else {
                    wp_send_json_error( array( 'message' => 'Invalid Zip file.' ) );
                }
                break;

            case 'db':
                $sql_file = $extract_path . '/database.sql';
                if ( file_exists( $sql_file ) ) {
                     $offset = isset( $data['offset'] ) ? intval( $data['offset'] ) : 0;
                     $handle = fopen( $sql_file, 'r' );
                     if ( $offset > 0 ) fseek( $handle, $offset );
                     
                     global $wpdb;
                     $query = '';
                     $start_time = time();
                     
                     while ( ($line = fgets( $handle )) !== false ) {
                        if ( substr( $line, 0, 2 ) == '--' || $line == '' ) continue;
                        $query .= $line;
                        if ( substr( trim( $line ), -1, 1 ) == ';' ) {
                            $wpdb->query( $query );
                            $query = '';
                        }
                        if ( time() - $start_time > 4 ) {
                             $new_offset = ftell( $handle );
                             fclose( $handle );
                             wp_send_json_success( array(
                                'next_step' => 'db',
                                'file_name' => $file_name,
                                'import_token' => $data['import_token'],
                                'target_url' => $data['target_url'],
                                'offset' => $new_offset,
                                'message' => 'Restoring database...',
                                'percent' => 60
                            ) );
                            exit;
                        }
                     }
                     fclose( $handle );
                     
                     wp_send_json_success( array(
                        'next_step' => 'files_move',
                        'file_name' => $file_name,
                        'import_token' => $data['import_token'],
                        'target_url' => $data['target_url'],
                        'message' => 'Database restored. Moving files...',
                        'percent' => 70
                    ) );

                } else {
                     wp_send_json_success( array(
                        'next_step' => 'files_move',
                        'file_name' => $file_name,
                        'import_token' => $data['import_token'],
                        'target_url' => $data['target_url'],
                        'message' => 'No database file found, skipping...',
                        'percent' => 70
                    ) );
                }
                break;
                
            case 'files_move':
                $files = FWP_Migration_Utils::get_recursive_file_list( $extract_path );
                $offset = isset( $data['offset'] ) ? intval( $data['offset'] ) : 0;
                
                $batch = 200;
                $total = count( $files );
                
                for ( $i = $offset; $i < min( $offset + $batch, $total ); $i++ ) {
                     $source = $files[$i];
                     $rel = str_replace( $extract_path, '', $source );
                     $rel = ltrim( $rel, '/\\' );
                     if ( $rel == 'database.sql' ) continue;
                     
                     $dest = ABSPATH . $rel;
                     $dest_dir = dirname( $dest );
                     if ( ! file_exists( $dest_dir ) ) wp_mkdir_p( $dest_dir );
                     rename( $source, $dest );
                }

                if ( $offset + $batch < $total ) {
                    wp_send_json_success( array(
                        'next_step' => 'files_move',
                        'file_name' => $file_name,
                        'import_token' => $data['import_token'],
                        'target_url' => $data['target_url'],
                        'offset' => $offset + $batch,
                        'message' => 'Moving files (' . ($offset+$batch) . "/$total)...",
                        'percent' => 70 + ( ($offset/$total) * 20 )
                    ) );
                } else {
                    wp_send_json_success( array(
                        'next_step' => 'replace_url',
                        'file_name' => $file_name,
                        'import_token' => $data['import_token'],
                        'target_url' => $data['target_url'],
                        'message' => 'Replacing URLs...',
                        'percent' => 90
                    ) );
                }
                break;

            case 'replace_url':
                // Get old URL from the DB we just imported
                $old_url = get_option( 'siteurl' );
                $target_url = isset( $data['target_url'] ) ? $data['target_url'] : $old_url;
                
                // Only replace if different
                if ( $old_url && $target_url && $old_url !== $target_url ) {
                    FWP_Migration_Search_Replace::replace( $old_url, $target_url );
                    
                    // Update options specifically
                    update_option( 'siteurl', $target_url );
                    update_option( 'home', $target_url );
                }
                
                wp_send_json_success( array(
                    'next_step' => 'cleanup',
                    'file_name' => $file_name,
                    'import_token' => $data['import_token'],
                    'message' => 'Cleaning up...',
                    'percent' => 95
                ) );
                break;
                
            case 'cleanup':
                self::rrmdir( $extract_path );
                unlink( $zip_file );
                unlink( FWP_MIGRATION_STORAGE . '/active_import_token' );
                
                wp_send_json_success( array(
                    'next_step' => 'done',
                    'message' => 'Import Complete! Please login again.',
                    'percent' => 100
                ) );
                break;
        }
    }
    
    private static function rrmdir( $dir ) {
        if ( is_dir( $dir ) ) { 
            $objects = scandir( $dir ); 
            foreach ( $objects as $object ) { 
                if ( $object != "." && $object != ".." ) { 
                    if ( is_dir( $dir. "/" . $object ) && !is_link( $dir."/".$object ) )
                        self::rrmdir( $dir. "/" . $object );
                    else
                        unlink( $dir. "/" . $object ); 
                } 
            }
            rmdir( $dir ); 
        } 
    }
}
