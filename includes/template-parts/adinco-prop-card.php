<?php
/**
 * Adinco - Plantilla compartida de la tarjeta de propiedad.
 * Se incluye desde cualquier shortcode ($prop debe estar disponible).
 * Editá este archivo una sola vez y el cambio se aplica en todos lados.
 */
if (!defined('ABSPATH')) {
	exit;
}
if (empty($prop)) {
	return;
}

$link = home_url('/propiedad/' . $prop['id'] . '/');
$img = !empty($prop['pictures'][0]['url']) ? $prop['pictures'][0]['url'] : '';

// Datos del vendedor (para los botones de contacto).
$seller = isset($prop['seller']) ? $prop['seller'] : array();
$wa_phone = isset($seller['phone']) ? preg_replace('/[^0-9]/', '', $seller['phone']) : '';
?>
<div class="adinco-card">
	<?php if ($img): ?>
		<div class="adinco-card-img">
			<a href="<?php echo esc_url($link); ?>">
				<img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($prop['title']); ?>">
			</a>
		</div>
	<?php endif; ?>
	<div class="adinco-card-body">
		<span class="adinco-card-tag"><?php echo esc_html($prop['property_type']); ?> - <?php echo esc_html($prop['type']); ?></span>

		<p class="adinco-card-price">
			<?php echo esc_html($prop['price']['currency']); ?> <?php echo esc_html(number_format((float) $prop['price']['value'], 0, ',', '.')); ?>
		</p>
		<h4 class="adinco-card-title">
			<a href="<?php echo esc_url($link); ?>"><?php echo esc_html($prop['title']); ?></a>
		</h4>
		<p class="adinco-text-muted">
			<?php echo esc_html( $prop['neighborhood'] . ', ' .$prop['city']); ?>
		</p>



		<div class="adinco-card-contact-buttons adinco-contact-buttons">
			<?php if (!empty($wa_phone)): ?>
				<a href="https://wa.me/<?php echo esc_attr($wa_phone); ?>?text=Hola,%20estoy%20interesado%20en%20la%20propiedad:%20<?php echo urlencode($prop['title']); ?>%20(ID:%20<?php echo esc_attr($prop['id']); ?>)"
					class="adinco-btn adinco-btn-sm adinco-btn-whatsapp" target="_blank" rel="noopener">
					WhatsApp
				</a>
			<?php endif; ?>

			<?php if (!empty($seller['email'])): ?>
				<a href="mailto:<?php echo esc_attr($seller['email']); ?>?subject=Consulta%20por%20propiedad:%20<?php echo rawurlencode($prop['title']); ?>%20(ID:%20<?php echo esc_attr($prop['id']); ?>)"
					class="adinco-btn adinco-btn-outline adinco-btn-sm adinco-btn-email">
					Email
				</a>
			<?php endif; ?>

            <!-- <a href="<?php echo esc_url($link); ?>" class="adinco-btn">
                Ver Propiedad
            </a> -->
        </div>
    </div>
</div>
