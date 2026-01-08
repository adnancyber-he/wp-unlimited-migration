<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class FWP_Migration_Search_Replace {

    public static function replace( $search, $replace, $tables = array() ) {
        global $wpdb;

        if ( empty( $tables ) ) {
            $tables = $wpdb->get_col( "SHOW TABLES" );
        }

        foreach ( $tables as $table ) {
            $columns = $wpdb->get_col( "DESCRIBE $table" );
            
            // We only look at text-based columns usually
            // Simplifying: Fetch all rows, iterate columns, update if changed.
            // This is heavy. Optimized SQL UPDATE is better for simple strings, but serialized data breaks.
            // Best approach: standard 'recursive unserialize -> replace -> serialize'.
            
            // Fetch Primary Key
            $pk = $wpdb->get_row( "SHOW KEYS FROM $table WHERE Key_name = 'PRIMARY'", ARRAY_A );
            $pk_col = $pk ? $pk['Column_name'] : null;

            if ( ! $pk_col ) continue; // Skip tables without PK for now

            $rows = $wpdb->get_results( "SELECT * FROM $table", ARRAY_A );
            foreach ( $rows as $row ) {
                $update = false;
                $new_row = array();
                
                foreach ( $row as $col => $val ) {
                    $new_val = self::recursive_replace( $search, $replace, $val );
                    if ( $new_val !== $val ) {
                        $update = true;
                        $new_row[$col] = $new_val;
                    }
                }
                
                if ( $update ) {
                    $wpdb->update( $table, $new_row, array( $pk_col => $row[$pk_col] ) );
                }
            }
        }
    }

    private static function recursive_replace( $search, $replace, $data ) {
        if ( is_string( $data ) ) {
             $unserialized = @unserialize( $data );
             if ( $unserialized !== false ) {
                 $data = self::recursive_replace( $search, $replace, $unserialized );
                 return serialize( $data );
             }
             return str_replace( $search, $replace, $data );
        }
        
        if ( is_array( $data ) ) {
            $new_data = array();
            foreach ( $data as $key => $value ) {
                $new_data[ $key ] = self::recursive_replace( $search, $replace, $value );
            }
            return $new_data;
        }

        if ( is_object( $data ) ) {
             // Basic object handling
             $vars = get_object_vars( $data );
             foreach ( $vars as $key => $value ) {
                 $data->$key = self::recursive_replace( $search, $replace, $value );
             }
             return $data;
        }

        return $data;
    }
}
