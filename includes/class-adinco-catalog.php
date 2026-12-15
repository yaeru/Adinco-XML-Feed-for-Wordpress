<?php
if (!defined('ABSPATH')) {
    exit;
}

class Adinco_Catalog {

    public static function init() {
        add_shortcode('adinco_catalogo', array(__CLASS__, 'render_catalog'));
        add_action('rest_api_init', array(__CLASS__, 'register_rest_routes'));
    }

    /**
     * Endpoint para el filtrado instantáneo (AJAX): devuelve sólo el HTML de
     * resultados (contador + grilla + paginación) para reemplazar en el front.
     */
    public static function register_rest_routes() {
        register_rest_route('adinco/v1', '/resultados', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'rest_results'),
            'permission_callback' => '__return_true',
        ));
    }

    public static function rest_results($request) {
        $properties = Adinco_Cache::get_properties();
        if (empty($properties)) {
            return new WP_REST_Response(array(
                'html'  => '<p class="adinco-no-results">No hay propiedades disponibles en este momento.</p>',
                'found' => 0,
            ), 200);
        }

        $params = $request->get_params();
        $ad = new Adinco_Filtros($properties, $params);
        $filtered = $ad->get_filtered();

        $per_page = isset($params['adinco_per_page']) ? max(1, intval($params['adinco_per_page'])) : 6;
        $current_page = isset($params['paged_adinco']) ? max(1, intval($params['paged_adinco'])) : 1;

        // URL base (fallback sin JS) para los links de paginación.
        $qs = $params;
        unset($qs['paged_adinco'], $qs['adinco_per_page'], $qs['_']);
        $current_url = add_query_arg($qs, home_url('/propiedades/'));

        $html = self::build_results_html($filtered, $per_page, $current_page, $current_url);

        return new WP_REST_Response(array(
            'html'            => $html,
            'found'           => count($filtered),
            'filtros_activos' => $ad->filtros_activos,
        ), 200);
    }

    public static function render_catalog($atts) {
        $atts = shortcode_atts(array(
            'por_pagina' => 6,
        ), $atts, 'adinco_catalogo');

        $properties = Adinco_Cache::get_properties();
        if (empty($properties)) {
            return '<p>No hay propiedades disponibles en este momento.</p>';
        }

        // Lógica de filtros centralizada en Adinco_Filtros.
        $ad = new Adinco_Filtros($properties);
        $filtered = $ad->get_filtered();

        $per_page = intval($atts['por_pagina']);
        $current_page = isset($_GET['paged_adinco']) ? max(1, intval($_GET['paged_adinco'])) : 1;
        $current_url = remove_query_arg('paged_adinco');

        ob_start();
        ?>
        <div class="adinco-catalog-container">
            <?php include ADINCO_PATH . 'includes/template-parts/adinco-filters-form.php'; ?>

            <div class="adinco-results" id="adinco-results" data-per-page="<?php echo (int) $per_page; ?>">
                <?php echo self::build_results_html($filtered, $per_page, $current_page, $current_url); ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * HTML de resultados: contador + grilla (o aviso) + paginación.
     * Reutilizado por el shortcode y por el endpoint REST.
     */
    public static function build_results_html($filtered, $per_page, $current_page, $current_url) {
        $per_page = max(1, (int) $per_page);
        $total_items = count($filtered);
        $total_pages = max(1, (int) ceil($total_items / $per_page));
        $current_page = min(max(1, (int) $current_page), $total_pages);

        $offset = ($current_page - 1) * $per_page;
        $paginated_properties = array_slice($filtered, $offset, $per_page, true);

        ob_start();
        ?>
        <div class="adinco-results-count">
            <p>Se encontraron <strong><?php echo $total_items; ?></strong> propiedades.</p>
        </div>

        <?php if (empty($paginated_properties)): ?>
            <p class="adinco-no-results">No se encontraron propiedades con los filtros seleccionados.</p>
        <?php else: ?>
            <div class="adinco-grid" style="--adinco-cols: 3;">
                <?php foreach ($paginated_properties as $prop): ?>
                    <?php include ADINCO_PATH . 'includes/template-parts/adinco-prop-card.php'; ?>
                <?php endforeach; ?>
            </div>

            <!-- Paginación Inteligente -->
            <?php if ($total_pages > 1): ?>
                <div class="adinco-pagination">
                    <?php
                    $range = 2;
                    $show_dots = false;

                    if ($current_page > 1): ?>
                        <a href="<?php echo esc_url(add_query_arg('paged_adinco', $current_page - 1, $current_url)); ?>" class="adinco-page-num prev">&laquo;</a>
                    <?php endif;

                    for ($i = 1; $i <= $total_pages; $i++):
                        if ($i == 1 || $i == $total_pages || ($i >= $current_page - $range && $i <= $current_page + $range)):
                            $active_class = ($i === $current_page) ? 'active' : '';
                            $page_url = add_query_arg('paged_adinco', $i, $current_url);
                            ?>
                            <a href="<?php echo esc_url($page_url); ?>" class="adinco-page-num <?php echo $active_class; ?>">
                                <?php echo $i; ?>
                            </a>
                            <?php
                            $show_dots = true;
                        elseif ($show_dots):
                            echo '<span class="adinco-page-dots">...</span>';
                            $show_dots = false;
                        endif;
                    endfor;

                    if ($current_page < $total_pages): ?>
                        <a href="<?php echo esc_url(add_query_arg('paged_adinco', $current_page + 1, $current_url)); ?>" class="adinco-page-num next">&raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
        <?php
        return ob_get_clean();
    }
}
