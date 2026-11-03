<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Adinco_Sitemap_Provider extends WP_Sitemaps_Provider {

    public function __construct() {
        $this->object_type = 'adinco_property';
    }

    public function get_url_list( $page_num, $object_subtype = '' ) {
        $properties = Adinco_Cache::get_properties(); // Corregido aquí
        $url_list   = array();

        if ( empty( $properties ) || ! is_array( $properties ) ) {
            return $url_list;
        }

        $pageSize = 500;
        $offset   = ( $page_num - 1 ) * $pageSize;
        $sliced   = array_slice( $properties, $offset, $pageSize );

        foreach ( $sliced as $property ) {
            if ( empty( $property['id'] ) ) {
                continue;
            }

            $url_list[] = array(
                'loc'     => esc_url( home_url( '/propiedad/' . $property['id'] . '/' ) ),
                'lastmod' => ! empty( $property['date'] ) ? date( 'c', strtotime( $property['date'] ) ) : date( 'c' ),
            );
        }

        return $url_list;
    }

    public function get_max_num_pages( $object_subtype = '' ) {
        $properties = Adinco_Cache::get_properties(); // Corregido aquí
        
        if ( empty( $properties ) || ! is_array( $properties ) ) {
            return 1;
        }

        return (int) ceil( count( $properties ) / 500 );
    }
}