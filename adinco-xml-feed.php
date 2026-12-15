<?php
/**
 * Plugin Name:       Adinco XML Feed Reader
 * Plugin URI:        https://quierohacertuweb.com/
 * Description:       Integración ligera de feed XML de Adinco CRM con caché JSON local, URLs virtuales compatibles y shortcode dinámico.
 * Version:           1.4.0
 * Author:            Yael Duckwen
 * Author URI:        https://quierohacertuweb.com/
 * Text Domain:       adinco-xml-feed
 */

if (!defined('ABSPATH')) {
    exit;
}

// Constantes globales del plugin
define('ADINCO_VERSION', '1.3.5');
define('ADINCO_PATH', plugin_dir_path(__FILE__));
define('ADINCO_URL', plugin_dir_url(__FILE__));

require_once ADINCO_PATH . 'includes/class-adinco-cache.php';
require_once ADINCO_PATH . 'includes/class-adinco-rewrites.php';
require_once ADINCO_PATH . 'includes/class-adinco-admin.php';
require_once ADINCO_PATH . 'includes/class-adinco-shortcode.php';
require_once ADINCO_PATH . 'includes/class-adinco-catalog.php';
require_once ADINCO_PATH . 'includes/class-adinco-filtros.php';
require_once ADINCO_PATH . 'includes/class-adinco-block.php';
require_once ADINCO_PATH . 'includes/class-adinco-sitemap-provider.php';
require_once ADINCO_PATH . 'includes/class-adinco-sitemap-endpoint.php';

add_action('plugins_loaded', function() {
    Adinco_Cache::init();
    Adinco_Rewrites::init();
    Adinco_Admin::init();
    Adinco_Shortcode::init();
    Adinco_Catalog::init();
    Adinco_Block::init();
});

// Inicializar el endpoint independiente y robots.txt
Adinco_Sitemap_Endpoint::init();

// Registrar el proveedor nativo en WordPress
add_action( 'init', function() {
    if ( function_exists( 'wp_register_sitemap_provider' ) ) {
        wp_register_sitemap_provider( 'adinco_properties', new Adinco_Sitemap_Provider() );
    }
});

add_action('wp_enqueue_scripts', function() {
    // ¿La página muestra el catálogo (necesita el mapa)?
    $is_catalog = (function_exists('is_page') && is_page('propiedades'));
    if (!$is_catalog && is_singular()) {
        $post = get_post();
        if ($post && has_shortcode($post->post_content, 'adinco_catalogo')) {
            $is_catalog = true;
        }
    }
    $is_single = (bool) get_query_var('adinco_prop_id');

    // Estilos principales
    $css_path = ADINCO_PATH . 'assets/css/adinco-styles.css';
    $css_version = file_exists($css_path) ? filemtime($css_path) : ADINCO_VERSION;
    wp_enqueue_style('adinco-styles', ADINCO_URL . 'assets/css/adinco-styles.css', array(), $css_version);

    // Leaflet (mapa) donde haga falta: catálogo o single
    if ($is_catalog || $is_single) {
        wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4');
        wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true);
    }
    // Clustering de pines: solo catálogo
    if ($is_catalog) {
        wp_enqueue_style('leaflet-mc-css', 'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css', array('leaflet-css'), '1.5.3');
        wp_enqueue_style('leaflet-mc-default-css', 'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css', array('leaflet-css'), '1.5.3');
        wp_enqueue_script('leaflet-mc', 'https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js', array('leaflet-js'), '1.5.3', true);
    }

    // Versionado dinámico para el script del catálogo
    $js_catalog_path = ADINCO_PATH . 'assets/js/adinco-catalog.js';
    $adinco_catalog_js = file_exists($js_catalog_path) ? filemtime($js_catalog_path) : ADINCO_VERSION;
    $catalog_deps = $is_catalog ? array('leaflet-js', 'leaflet-mc') : array();
    wp_enqueue_script('adinco-catalog', ADINCO_URL . 'assets/js/adinco-catalog.js', $catalog_deps, $adinco_catalog_js, true);
    wp_localize_script('adinco-catalog', 'AdincoAjax', array(
        'restUrl'  => esc_url_raw(rest_url('adinco/v1/resultados')),
        'tileUrl'  => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        'tileAttr' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    ));

    // Script del single (mapa de la propiedad)
    if ($is_single) {
        $js_single_path = ADINCO_PATH . 'assets/js/adinco-single.js';
        $js_version = file_exists($js_single_path) ? filemtime($js_single_path) : ADINCO_VERSION;
        wp_enqueue_script('adinco-single', ADINCO_URL . 'assets/js/adinco-single.js', array('leaflet-js'), $js_version, true);
    }
});

register_activation_hook(__FILE__, function() {
    Adinco_Rewrites::add_rewrite_rules();
    Adinco_Admin::schedule_cron();
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function() {
    wp_clear_scheduled_hook('adinco_cron_update_feed');
    flush_rewrite_rules();
});