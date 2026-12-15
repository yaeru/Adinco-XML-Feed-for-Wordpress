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
	<h3>Contactá al vendedor</h3>

	<?php if (!empty($property['seller'])):
		$seller = $property['seller'];
		/* Limpiar el teléfono para el link de WhatsApp (solo números).*/
		$wa_phone = isset($seller['phone']) ? preg_replace('/[^0-9]/', '', $seller['phone']) : '';
		?>
		<div class="adinco-seller-info">
			<h4 class="adinco-seller-name">
				<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24"><title>user</title><path fill="currentColor" d="M12 4a4 4 0 0 1 4 4a4 4 0 0 1-4 4a4 4 0 0 1-4-4a4 4 0 0 1 4-4m0 10c4.42 0 8 1.79 8 4v2H4v-2c0-2.21 3.58-4 8-4"/></svg>
				<strong><?php echo isset($seller['name']) ? esc_html($seller['name']) : ''; ?></strong>
			</h4>
			
			<?php if (!empty($seller['phone'])): ?>
				<a href="tel:+<?php echo esc_attr($wa_phone); ?>" class="adinco-btn adinco-btn-outline adinco-btn-m">
					<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24"><title>baseline-phone</title><path fill="currentColor" d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24c1.12.37 2.33.57 3.57.57c.55 0 1 .45 1 1V20c0 .55-.45 1-1 1c-9.39 0-17-7.61-17-17c0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1c0 1.25.2 2.45.57 3.57c.11.35.03.74-.25 1.02z"/></svg>
					 <?php echo esc_attr($wa_phone); ?>
				</a>
			<?php endif; ?>
		</div>

		<div class="adinco-contact-buttons">
			<?php if (!empty($wa_phone)): ?>
				<a href="https://wa.me/<?php echo esc_attr($wa_phone); ?>?text=Hola,%20estoy%20interesado%20en%20la%20propiedad:%20<?php echo urlencode($property['title']); ?>%20(ID:%20<?php echo esc_attr($property['id']); ?>)"
					class="adinco-btn adinco-btn-whatsapp adinco-btn-m" target="_blank" rel="noopener">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-whatsapp" viewBox="0 0 16 16">
						<path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
					</svg>
					WhatsApp
				</a>
			<?php endif; ?>

			<?php if (!empty($seller['email'])): ?>
				<a href="mailto:<?php echo esc_attr($seller['email']); ?>?subject=Consulta%20por%20propiedad:%20<?php echo rawurlencode($property['title']); ?>%20(ID:%20<?php echo esc_attr($property['id']); ?>)"
					class="adinco-btn adinco-btn-info adinco-btn-m">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-envelope" viewBox="0 0 16 16">
						<path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2zm2-1a1 1 0 0 0-1 1v.217l7 4.2 7-4.2V4a1 1 0 0 0-1-1zm13 2.383-4.708 2.825L15 11.105zm-.034 6.876-5.64-3.471L8 9.583l-1.326-.795-5.64 3.47A1 1 0 0 0 2 13h12a1 1 0 0 0 .966-.741M1 11.105l4.708-2.897L1 5.383z"/>
					</svg>
					Contactar
				</a>
			<?php endif; ?>
		</div>
	<?php else: ?>
		<p>No hay información de contacto disponible para esta propiedad.</p>
	<?php endif; ?>
</div>
