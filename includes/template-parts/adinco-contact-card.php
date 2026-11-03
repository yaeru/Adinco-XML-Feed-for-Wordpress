<?php
/**
 * Adinco - Tarjeta de contacto del vendedor (partial reutilizable).
 *
 * Se usa tanto en el sidebar de la ficha de propiedad como dentro del
 * modal de galería. Espera la variable $property (array con seller, title, id).
 * Opcionalmente $adinco_card_class para una clase extra en el contenedor.
 */
if (!defined('ABSPATH')) {
	exit;
}

if (empty($property)) {
	return;
}
?>
<div class="adinco-sidebar-card adinco-contact-card<?php echo isset($adinco_card_class) ? ' ' . esc_attr($adinco_card_class) : ''; ?>">
	<h3>Contactar al Vendedor</h3>

	<?php if (!empty($property['seller'])):
		$seller = $property['seller'];
		// Limpiar el teléfono para el link de WhatsApp (solo números).
		$wa_phone = isset($seller['phone']) ? preg_replace('/[^0-9]/', '', $seller['phone']) : '';
		?>
		<div class="adinco-seller-info">
			<p class="adinco-seller-name">👨‍💼 <strong><?php echo isset($seller['name']) ? esc_html($seller['name']) : ''; ?></strong></p>
			<?php if (!empty($seller['phone'])): ?>
				<p class="adinco-seller-phone">📞 <?php echo esc_html($seller['phone']); ?></p>
			<?php endif; ?>
		</div>

		<div class="adinco-contact-buttons">
			<?php if (!empty($wa_phone)): ?>
				<a href="https://wa.me/<?php echo esc_attr($wa_phone); ?>?text=Hola,%20estoy%20interesado%20en%20la%20propiedad:%20<?php echo urlencode($property['title']); ?>%20(ID:%20<?php echo esc_attr($property['id']); ?>)"
					class="adinco-btn adinco-btn-whatsapp" target="_blank" rel="noopener">
					Contactar por WhatsApp
				</a>
			<?php endif; ?>

			<?php if (!empty($seller['email'])): ?>
				<a href="mailto:<?php echo esc_attr($seller['email']); ?>?subject=Consulta%20por%20propiedad:%20<?php echo rawurlencode($property['title']); ?>%20(ID:%20<?php echo esc_attr($property['id']); ?>)"
					class="adinco-btn adinco-btn-email">
					Contactar por Email
				</a>
			<?php endif; ?>
		</div>
	<?php else: ?>
		<p>No hay información de contacto disponible para esta propiedad.</p>
	<?php endif; ?>
</div>
