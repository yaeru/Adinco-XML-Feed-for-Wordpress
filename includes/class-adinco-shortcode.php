<?php
if (!defined('ABSPATH')) {
    exit;
}

class Adinco_Shortcode {

    public static function init() {
        add_shortcode('adinco_propiedades', array(__CLASS__, 'render_shortcode'));
    }

    public static function render_shortcode($atts) {
        $atts = shortcode_atts(array(
            'cantidad'  => 6,
            'columnas'  => 3,
        ), $atts, 'adinco_propiedades');

        $properties = Adinco_Cache::get_properties();
        if (empty($properties)) {
            return '<p>No hay propiedades disponibles en este momento.</p>';
        }

        $properties = array_slice($properties, 0, intval($atts['cantidad']), true);
        $columns = intval($atts['columnas']);

        ob_start();
        ?>
        <div class="adinco-grid" style="--adinco-cols: <?php echo esc_attr($columns); ?>;">
            <?php foreach ($properties as $prop): ?>
                <?php include ADINCO_PATH . 'includes/template-parts/adinco-prop-card.php'; ?>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}