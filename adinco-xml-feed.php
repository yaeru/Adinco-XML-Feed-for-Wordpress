<?php
/**
 * Plugin Name:       Adinco XML Feed Reader
 * Plugin URI:        https://quierohacertuweb.com/
 * Description:       Integración ligera de feed XML de Adinco CRM con caché JSON local, URLs virtuales compatibles y shortcode dinámico.
 * Version:           1.3.3
 * Author:            Yael Duckwen
 * Author URI:        https://quierohacertuweb.com/
 * Text Domain:       adinco-xml-feed
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ADINCO_PATH', plugin_dir_path(__FILE__));
define('ADINCO_URL', plugin_dir_url(__FILE__));

require_once ADINCO_PATH . 'includes/class-adinco-cache.php';
require_once ADINCO_PATH . 'includes/class-adinco-rewrites.php';
require_once ADINCO_PATH . 'includes/class-adinco-admin.php';
require_once ADINCO_PATH . 'includes/class-adinco-shortcode.php';
require_once ADINCO_PATH . 'includes/class-adinco-catalog.php';
require_once ADINCO_PATH . 'includes/class-adinco-block.php';

add_action('plugins_loaded', function() {
    Adinco_Cache::init();
    Adinco_Rewrites::init();
    Adinco_Admin::init();
    Adinco_Shortcode::init();
    Adinco_Catalog::init();
    Adinco_Block::init();
});

add_action('wp_enqueue_scripts', function() {
    // Versionado por fecha de modificación del archivo: así el navegador
    // refresca el CSS/JS automáticamente cada vez que se edita, sin tener
    // que tocar una versión hardcodeada.
    $css_version = filemtime(ADINCO_PATH . 'assets/css/adinco-styles.css') ?: '1.5.0';
    wp_enqueue_style('adinco-styles', ADINCO_URL . 'assets/css/adinco-styles.css', array(), $css_version);

    // Script del catálogo (dropdowns de filtros). Solo si la página lo usa.
    $adinco_catalog_js = filemtime(ADINCO_PATH . 'assets/js/adinco-catalog.js') ?: '1.5.0';
    wp_enqueue_script('adinco-catalog', ADINCO_URL . 'assets/js/adinco-catalog.js', array(), $adinco_catalog_js, true);

    // Cargar Leaflet solo si se está consultando una propiedad
    if (get_query_var('adinco_prop_id')) {
        $js_version = filemtime(ADINCO_PATH . 'assets/js/adinco-single.js') ?: '1.5.0';
        wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4');
        wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true);
        wp_enqueue_script('adinco-single', ADINCO_URL . 'assets/js/adinco-single.js', array(), $js_version, true);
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