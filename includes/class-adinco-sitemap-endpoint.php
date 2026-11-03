<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Adinco_Sitemap_Endpoint {

    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_rewrite_rule' ) );
        add_filter( 'query_vars', array( __CLASS__, 'register_query_var' ) );
        add_action( 'template_redirect', array( __CLASS__, 'render_xml' ) );
        add_filter( 'robots_txt', array( __CLASS__, 'add_to_robots' ), 10, 2 );
    }

    public static function register_rewrite_rule() {
        add_rewrite_rule( '^sitemap-propiedades\.xml$', 'index.php?adinco_sitemap=1', 'top' );
    }

    public static function register_query_var( $vars ) {
        $vars[] = 'adinco_sitemap';
        return $vars;
    }

    public static function render_xml() {
        if ( ! get_query_var( 'adinco_sitemap' ) ) {
            return;
        }

        $properties = Adinco_Cache::get_properties();

        header( 'Content-Type: application/xml; charset=utf-8' );
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        if ( ! empty( $properties ) && is_array( $properties ) ) {
            foreach ( $properties as $property ) {
                if ( empty( $property['id'] ) ) {
                    continue;
                }

                $loc     = esc_url( home_url( '/propiedad/' . $property['id'] . '/' ) );
                $lastmod = ! empty( $property['date'] ) ? date( 'Y-m-d', strtotime( $property['date'] ) ) : date( 'Y-m-d' );

                echo "  <url>\n";
                echo "    <loc>{$loc}</loc>\n";
                echo "    <lastmod>{$lastmod}</lastmod>\n";
                echo "    <changefreq>weekly</changefreq>\n";
                echo "    <priority>0.8</priority>\n";
                echo "  </url>\n";
            }
        }

        echo '</urlset>';
        exit;
    }

    public static function add_to_robots( $output, $public ) {
        if ( $public ) {
            $output .= "\nSitemap: " . home_url( '/sitemap-propiedades.xml' ) . "\n";
        }
        return $output;
    }
}