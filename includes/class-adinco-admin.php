<?php
if (!defined('ABSPATH')) {
    exit;
}

class Adinco_Admin {

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_settings_menu'));
        add_action('admin_init', array(__CLASS__, 'register_settings'));
    }

    public static function add_settings_menu() {
        add_options_page(
            'Adinco Feed Configuración',
            'Adinco Feed',
            'manage_options',
            'adinco-feed-settings',
            array(__CLASS__, 'settings_page_html')
        );
    }

    public static function register_settings() {
        register_setting('adinco_options_group', 'adinco_xml_url', 'sanitize_text_field');
        register_setting('adinco_options_group', 'adinco_cache_interval', 'sanitize_text_field');
        
        add_settings_section(
            'adinco_main_section',
            'Parámetros de Conexión',
            array(__CLASS__, 'section_callback'),
            'adinco-feed-settings'
        );

        add_settings_field(
            'adinco_xml_url_field',
            'URL del XML',
            array(__CLASS__, 'url_field_callback'),
            'adinco-feed-settings',
            'adinco_main_section'
        );

        add_settings_field(
            'adinco_cache_interval_field',
            'Frecuencia de Actualización',
            array(__CLASS__, 'interval_field_callback'),
            'adinco-feed-settings',
            'adinco_main_section'
        );
    }

    public static function section_callback() {
        echo '<p>Configura la procedencia de los datos y el tiempo de sincronización automática.</p>';
    }

    public static function url_field_callback() {
        $url = get_option('adinco_xml_url', '');
        echo '<input type="url" name="adinco_xml_url" value="' . esc_attr($url) . '" style="width: 100%; max-width: 400px;" />';
        echo '<p class="description">Enlace provisto por Adinco CRM para tu sitio web.</p>';
    }

    public static function interval_field_callback() {
        $interval = get_option('adinco_cache_interval', 'hourly');
        $options = array(
            'hourly'     => 'Cada 1 hora (Recomendado)',
            'twicedaily' => 'Cada 12 horas',
            'daily'      => 'Una vez al día'
        );
        echo '<select name="adinco_cache_interval">';
        foreach ($options as $key => $label) {
            $selected = selected($interval, $key, false);
            echo "<option value=\"{$key}\" {$selected}>{$label}</option>";
        }
        echo '</select>';
        echo '<p class="description">Define cada cuánto tiempo WordPress descargará el XML para refrescar el JSON local y reflejar altas/bajas de propiedades.</p>';
    }

    public static function schedule_cron() {
        wp_clear_scheduled_hook('adinco_cron_update_feed');
        $interval = get_option('adinco_cache_interval', 'hourly');
        if (!wp_next_scheduled('adinco_cron_update_feed')) {
            wp_schedule_event(time(), $interval, 'adinco_cron_update_feed');
        }
    }

    public static function settings_page_html() {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (isset($_POST['adinco_refresh_now']) && check_admin_referer('adinco_refresh_nonce')) {
            Adinco_Cache::refresh_cache();
            echo '<div class="updated notice"><p><strong>¡Caché sincronizada con éxito!</strong></p></div>';
        }

        self::schedule_cron();
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields('adinco_options_group');
                do_settings_sections('adinco-feed-settings');
                submit_button('Guardar Cambios');
                ?>
            </form>
            <hr style="margin: 30px 0;">
            <h2>Sincronización Manual</h2>
            <form method="post">
                <?php wp_nonce_field('adinco_refresh_nonce'); ?>
                <input type="hidden" name="adinco_refresh_now" value="1">
                <?php submit_button('Forzar Descarga del XML Ahora', 'secondary', 'submit', false); ?>
            </form>
        </div>
        <?php
    }
}