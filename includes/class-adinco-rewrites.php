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
        add_action('wp_head', array(__CLASS__, 'inject_json_ld_schema'), 2);
        add_filter('pre_get_document_title', array(__CLASS__, 'modify_virtual_title'), 99);
    }

    public static function add_rewrite_rules() {
        add_rewrite_rule('^propiedad/([0-9]+)/?$', 'index.php?adinco_prop_id=$matches[1]', 'top');
        add_rewrite_rule('^propiedades/([^/]+)/([^/]+)/?$', 'index.php?pagename=propiedades&adinco_operacion=$matches[1]&adinco_tipo=$matches[2]', 'top');
        add_rewrite_rule('^propiedades/([^/]+)/?$', 'index.php?pagename=propiedades&adinco_operacion=$matches[1]', 'top');
    }

    public static function register_query_vars($vars) {
        $vars[] = 'adinco_prop_id';
        $vars[] = 'adinco_operacion';
        $vars[] = 'adinco_tipo';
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

    public static function load_agnostic_template($template) {
        $prop_id = get_query_var('adinco_prop_id');
        if ($prop_id) {
            $custom_template = ADINCO_PATH . 'templates/single-propiedad.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        return $template;
    }

    public static function modify_virtual_title($title) {
        $prop_id = get_query_var('adinco_prop_id');
        if ($prop_id) {
            $property = Adinco_Cache::get_property_by_id($prop_id);
            if ($property) {
                $prop_title = isset($property['title']) ? $property['title'] : 'Propiedad';
                $location = isset($property['city']) ? ' en ' . $property['city'] : '';
                return $prop_title . $location . ' - ' . get_bloginfo('name');
            }
        }

        if (is_page('propiedades')) {
            $op   = get_query_var('adinco_operacion');
            $tipo = get_query_var('adinco_tipo');

            if (empty($tipo) && !empty($_GET['adinco_tipo'])) {
                $tipo = $_GET['adinco_tipo'];
            }
            if (empty($op) && !empty($_GET['adinco_operacion'])) {
                $op = $_GET['adinco_operacion'];
            }

            if (is_string($op) && $op !== '' && empty($tipo)) {
                $properties = Adinco_Cache::get_properties();
                $operaciones = array_unique(array_column($properties, 'type'));
                $es_op = false;
                foreach ($operaciones as $o) {
                    if (self::slugify($o) === self::slugify($op)) {
                        $es_op = true;
                        break;
                    }
                }
                if (!$es_op) {
                    // Es un tipo: usar el valor real (no el slug) para el título.
                    foreach (array_unique(array_column($properties, 'property_type')) as $t) {
                        if (self::slugify($t) === self::slugify($op)) {
                            $tipo = $t;
                            break;
                        }
                    }
                    $op = '';
                }
            }

            $str_tipo = self::format_meta_string($tipo, true);
            $str_op   = self::format_meta_string($op, false);

            if (!empty($str_tipo) || !empty($str_op)) {
                $seo_title = '';
                if (!empty($str_tipo) && !empty($str_op)) {
                    $seo_title = "{$str_tipo} en {$str_op}";
                } elseif (!empty($str_tipo)) {
                    $seo_title = "Las mejores {$str_tipo} disponibles";
                } elseif (!empty($str_op)) {
                    $seo_title = "Propiedades en {$str_op}";
                }
                return $seo_title . ' - ' . get_bloginfo('name');
            }
        }

        return $title;
    }

    public static function inject_seo_meta_tags() {
        $prop_id = get_query_var('adinco_prop_id');
        if ($prop_id) {
            $property = Adinco_Cache::get_property_by_id($prop_id);
            if ($property) {
                $title       = esc_attr($property['title']);
                $description = esc_attr(wp_trim_words(strip_tags($property['content']), 25));
                $image       = !empty($property['pictures'][0]['url']) ? esc_url($property['pictures'][0]['url']) : '';

                echo "<meta name=\"description\" content=\"{$description}\" />\n";
                echo "<meta property=\"og:title\" content=\"{$title}\" />\n";
                echo "<meta property=\"og:description\" content=\"{$description}\" />\n";
                echo "<meta property=\"og:type\" content=\"article\" />\n";
                if ($image) {
                    echo "<meta property=\"og:image\" content=\"{$image}\" />\n";
                }
            }
            return;
        }

        if (is_page('propiedades')) {
            $op   = get_query_var('adinco_operacion');
            $tipo = get_query_var('adinco_tipo');

            if (empty($tipo) && !empty($_GET['adinco_tipo'])) {
                $tipo = $_GET['adinco_tipo'];
            }
            if (empty($op) && !empty($_GET['adinco_operacion'])) {
                $op = $_GET['adinco_operacion'];
            }

            $str_tipo = self::format_meta_string($tipo, true);
            $str_op   = self::format_meta_string($op, false);

            if (!empty($str_tipo) || !empty($str_op)) {
                $desc = "Encuentra las mejores opciones de " . (!empty($str_tipo) ? $str_tipo : 'propiedades') . (!empty($str_op) ? " en " . $str_op : '') . " disponibles en nuestro catálogo exclusivo.";
                echo "<meta name=\"description\" content=\"" . esc_attr($desc) . "\" />\n";
            }
        }
    }

    public static function inject_json_ld_schema() {
        $prop_id = get_query_var('adinco_prop_id');
        
        if ($prop_id) {
            $property = Adinco_Cache::get_property_by_id($prop_id);
            if ($property) {
                $name        = esc_attr($property['title'] ?? 'Propiedad');
                $description = esc_attr(wp_trim_words(strip_tags($property['content'] ?? ''), 35));
                $image       = !empty($property['pictures'][0]['url']) ? esc_url($property['pictures'][0]['url']) : '';
                $url         = esc_url(home_url('/propiedad/' . $prop_id . '/'));
                
                $price       = isset($property['price']['value']) ? (float)$property['price']['value'] : 0;
                $currency    = isset($property['price']['currency']) ? sanitize_text_field($property['price']['currency']) : 'USD';
                
                $address_loc = isset($property['city']) ? sanitize_text_field($property['city']) : '';
                $address_str = isset($property['address']) ? sanitize_text_field($property['address']) : '';

                // Mapeo dinámico del tipo de inmueble
                $raw_prop_type = strtolower($property['property_type'] ?? '');
                $item_type = 'Accommodation'; // Por defecto

                if (strpos($raw_prop_type, 'casa') !== false) {
                    $item_type = 'SingleFamilyResidence';
                } elseif (strpos($raw_prop_type, 'departamento') !== false || strpos($raw_prop_type, 'depto') !== false) {
                    $item_type = 'Apartment';
                } elseif (strpos($raw_prop_type, 'local') !== false) {
                    $item_type = 'Store';
                } elseif (strpos($raw_prop_type, 'oficina') !== false) {
                    $item_type = 'OfficeSpace';
                } elseif (strpos($raw_prop_type, 'terreno') !== false || strpos($raw_prop_type, 'lote') !== false || strpos($raw_prop_type, 'campo') !== false) {
                    $item_type = 'Landform';
                }

                // Construcción de la entidad física del inmueble
                $item_offered = array(
                    "@type"       => $item_type,
                    "name"        => $name,
                    "description" => $description,
                    "url"         => $url
                );

                if ($image) {
                    $item_offered["image"] = $image;
                }

                if (!empty($address_str) || !empty($address_loc)) {
                    $item_offered["address"] = array(
                        "@type"           => "PostalAddress",
                        "streetAddress"   => $address_str,
                        "addressLocality" => $address_loc,
                        "addressCountry"  => "AR"
                    );
                }

                // Si hay precio, la raíz es Offer y vincula el inmueble vía itemOffered
                if ($price > 0) {
                    $schema = array(
                        "@context"      => "https://schema.org",
                        "@type"         => "Offer",
                        "price"         => $price,
                        "priceCurrency" => $currency,
                        "availability"  => "https://schema.org/InStock",
                        "url"           => $url,
                        "itemOffered"   => $item_offered
                    );
                } else {
                    // Si no hay precio, la raíz es la entidad física directamente
                    $schema = array_merge(array("@context" => "https://schema.org"), $item_offered);
                }

                echo "\n<script type=\"application/ld+json\">\n" . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n</script>\n";
            }
            return;
        }

        // Catálogo
        if (is_page('propiedades') || get_query_var('adinco_operacion') || get_query_var('adinco_tipo')) {
            $schema = array(
                "@context" => "https://schema.org",
                "@type"    => "CollectionPage",
                "name"     => wp_get_document_title(),
                "url"      => esc_url(home_url($_SERVER['REQUEST_URI']))
            );

            echo "\n<script type=\"application/ld+json\">\n" . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n</script>\n";
        }
    }
    private static function format_meta_string($input, $pluralize = false) {
        if (empty($input)) {
            return '';
        }

        $items = is_array($input) ? $input : array($input);
        $clean_items = array();

        foreach ($items as $item) {
            $val = ucfirst(sanitize_text_field((string)$item));
            if ($pluralize) {
                if (substr($val, -1) !== 's') {
                    $val .= (in_array(substr($val, -1), array('a','e','i','o','u'), true)) ? 's' : 'es';
                }
            }
            $clean_items[] = $val;
        }

        return implode(', ', array_filter($clean_items));
    }

    /**
     * Normaliza un texto a un "slug" (minúsculas, sin acentos/ñ, guiones en
     * vez de espacios) para comparar la URL amigable con los valores reales.
     */
    private static function slugify($str) {
        $str = strtolower(trim((string) $str));
        $map = array(
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ü' => 'u', 'ñ' => 'n',
            'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u',
            'Ü' => 'u', 'Ñ' => 'n',
        );
        $str = strtr($str, $map);
        $str = preg_replace('/[^a-z0-9\s-]+/u', '', $str);
        $str = preg_replace('/[\s]+/', '-', trim($str));
        return trim($str, '-');
    }
}