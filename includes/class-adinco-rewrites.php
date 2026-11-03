<?php
if (!defined('ABSPATH')) {
    exit;
}

class Adinco_Rewrites {

    public static function init() {
        add_action('init', array(__CLASS__, 'add_rewrite_rules'));
        add_filter('query_vars', array(__CLASS__, 'register_query_vars'));
        add_action('template_redirect', array(__CLASS__, 'intercept_virtual_property'));
        add_filter('template_include', array(__CLASS__, 'load_agnostic_template'));
        add_action('wp_head', array(__CLASS__, 'inject_seo_meta_tags'), 1);
        add_filter('pre_get_document_title', array(__CLASS__, 'modify_virtual_title'), 99);
    }

    public static function add_rewrite_rules() {
        // Ficha individual
        add_rewrite_rule('^propiedad/([0-9]+)/?$', 'index.php?adinco_prop_id=$matches[1]', 'top');

        // Catálogo amigable: /propiedades/[operacion]/[tipo]/
        add_rewrite_rule('^propiedades/([^/]+)/([^/]+)/?$', 'index.php?pagename=propiedades&adinco_operacion=$matches[1]&adinco_tipo=$matches[2]', 'top');

        // Catálogo amigable: /propiedades/[operacion-o-tipo]/
        add_rewrite_rule('^propiedades/([^/]+)/?$', 'index.php?pagename=propiedades&adinco_operacion=$matches[1]', 'top');
    }

    public static function register_query_vars($vars) {$vars[] = 'adinco_prop_id';
        $vars[] = 'adinco_operacion';$vars[] = 'adinco_tipo';
        return $vars;
    }

    public static function intercept_virtual_property() {
        $prop_id = get_query_var('adinco_prop_id');
        if ($prop_id) {
            $property = Adinco_Cache::get_property_by_id($prop_id);
            if (!$property) {
                global $wp_query;
                $wp_query->set_404();
                status_header(404);
                nocache_headers();
            }
        }
    }

    public static function load_agnostic_template($template) {$prop_id = get_query_var('adinco_prop_id');
        if ($prop_id) {$custom_template = ADINCO_PATH . 'templates/single-propiedad.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        return $template;
    }

    public static function modify_virtual_title($title) {$prop_id = get_query_var('adinco_prop_id');
        if ($prop_id) {
            $property = Adinco_Cache::get_property_by_id($prop_id);
            if ($property) {
                return $property['title'] . ' - ' . get_bloginfo('name');
            }
        }
        return $title;
    }

    public static function inject_seo_meta_tags() {
        $prop_id = get_query_var('adinco_prop_id');
        if ($prop_id) {
            $property = Adinco_Cache::get_property_by_id($prop_id);
            if ($property) {$title = esc_attr($property['title']);$description = esc_attr(wp_trim_words($property['content'], 25));$image = !empty($property['pictures'][0]['url']) ? esc_url($property['pictures'][0]['url']) : '';

                echo "<meta name=\"description\" content=\"{$description}\" />\n";
                echo "<meta property=\"og:title\" content=\"{$title}\" />\n";
                echo "<meta property=\"og:description\" content=\"{$description}\" />\n";
                if ($image) {
                    echo "<meta property=\"og:image\" content=\"{$image}\" />\n";
                }
            }
        }
    }
}