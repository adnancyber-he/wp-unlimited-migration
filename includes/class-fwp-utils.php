<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class FWP_Migration_Utils {

    public static function format_size( $bytes ) {
        $units = array( 'B', 'KB', 'MB', 'GB', 'TB' );
        $bytes = max( $bytes, 0 );
        $pow = floor( ( $bytes ? log( $bytes ) : 0 ) / log( 1024 ) );
        $pow = min( $pow, count( $units ) - 1 );
        $bytes /= pow( 1024, $pow );
        return round( $bytes, 2 ) . ' ' . $units[$pow];
    }

    public static function get_recursive_file_list( $dir, $exclude = array() ) {
        $files = array();
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator( $dir, RecursiveDirectoryIterator::SKIP_DOTS ),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ( $iterator as $file ) {
            $path = $file->getPathname();
            // Check excludes
            $is_excluded = false;
            foreach ( $exclude as $ex ) {
                if ( strpos( $path, $ex ) !== false ) {
                    $is_excluded = true;
                    break;
                }
            }
            if ( ! $is_excluded ) {
                $files[] = $path;
            }
        }
        return $files;
    }
}
