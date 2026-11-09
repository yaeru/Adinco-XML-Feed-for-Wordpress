<?php
if (!defined('ABSPATH')) {
    exit;
}

class Adinco_Catalog {

    public static function init() {
        add_shortcode('adinco_catalogo', array(__CLASS__, 'render_catalog'));
    }

    public static function render_catalog($atts) {
        $atts = shortcode_atts(array(
            'por_pagina' => 6,
        ), $atts, 'adinco_catalogo');

        $properties = Adinco_Cache::get_properties();
        if (empty($properties)) {
            return '<p>No hay propiedades disponibles en este momento.</p>';
        }

        // Lógica de filtros centralizada en Adinco_Filtros (captura de estado,
        // opciones disponibles, filtrado y conteo activo).
        $ad = new Adinco_Filtros($properties);
        $filtered = $ad->get_filtered();

        $per_page = intval($atts['por_pagina']);
        $current_page = isset($_GET['paged_adinco']) ? max(1, intval($_GET['paged_adinco'])) : 1;
        $total_items = count($filtered);
        $total_pages = max(1, ceil($total_items / $per_page));

        $offset = ($current_page - 1) * $per_page;
        $paginated_properties = array_slice($filtered, $offset, $per_page, true);

        $current_url = remove_query_arg('paged_adinco');

        ob_start();
        ?>
        <div class="adinco-catalog-container">
            <?php include ADINCO_PATH . 'includes/template-parts/adinco-filters-form.php'; ?>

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
        </div>
        <?php
        return ob_get_clean();
    }
}
