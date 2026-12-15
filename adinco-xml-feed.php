<?php
/**
 * Plugin Name:       Adinco XML Feed Reader
 * Plugin URI:        https://quierohacertuweb.com/
 * Description:       Integración ligera de feed XML de Adinco CRM con caché JSON local, URLs virtuales compatibles y shortcode dinámico.
 * Version:           1.3.6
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
    // 1. Cargar primero el archivo de variables y raíz
    $root_path = ADINCO_PATH . 'assets/css/adinco-root.css';
    $root_version = file_exists($root_path) ? filemtime($root_path) : ADINCO_VERSION;
    wp_enqueue_style('adinco-root', ADINCO_URL . 'assets/css/adinco-root.css', array(), $root_version);

    // 2. Cargar estilos principales dependiendo de 'adinco-root'
    $css_path = ADINCO_PATH . 'assets/css/adinco-styles.css';
    $css_version = file_exists($css_path) ? filemtime($css_path) : ADINCO_VERSION;
    wp_enqueue_style('adinco-styles', ADINCO_URL . 'assets/css/adinco-styles.css', array('adinco-root'), $css_version);

    // Versionado dinámico para el script del catálogo
    $js_catalog_path = ADINCO_PATH . 'assets/js/adinco-catalog.js';
    $adinco_catalog_js = file_exists($js_catalog_path) ? filemtime($js_catalog_path) : ADINCO_VERSION;
    wp_enqueue_script('adinco-catalog', ADINCO_URL . 'assets/js/adinco-catalog.js', array(), $adinco_catalog_js, true);
    wp_localize_script('adinco-catalog', 'AdincoAjax', array(
        'restUrl' => esc_url_raw(rest_url('adinco/v1/resultados')),
    ));

    // Cargar Leaflet y script de single solo si se está consultando una propiedad
    if (get_query_var('adinco_prop_id')) {
        $js_single_path = ADINCO_PATH . 'assets/js/adinco-single.js';
        $js_version = file_exists($js_single_path) ? filemtime($js_single_path) : ADINCO_VERSION;

        wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4');
        wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true);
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