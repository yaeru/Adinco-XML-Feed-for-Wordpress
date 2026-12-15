<?php
if (!defined('ABSPATH')) {
	exit;
}

get_header();

$prop_id = get_query_var('adinco_prop_id');
$property = Adinco_Cache::get_property_by_id($prop_id);
?>

<div class="adinco-single-wrap">
	<main id="main" class="site-main">
		<article>
			<?php if ($property): ?>
				<!-- 1. FOTOS: franja 2 columnas (principal + 4 tiles) con modal -->
				<?php
				if (!empty($property['pictures'])):
					/* Reordenar las fotos: la principal (featured="true") va primera. */
					$adinco_pics = $property['pictures'];
					$adinco_gallery = array();
					$adinco_featured_index = null;
					foreach ($adinco_pics as $i => $pic) {
						if (null === $adinco_featured_index && !empty($pic['featured'])) {
							$adinco_featured_index = $i;
							$adinco_gallery[] = $pic;
						}
					}
					foreach ($adinco_pics as $i => $pic) {
						if ($i !== $adinco_featured_index) {
							$adinco_gallery[] = $pic;
						}
					}
					$adinco_alt = $property['title'];
					?>
					<section class="adinco-gallery">
						<button type="button" class="adinco-gallery-item adinco-gallery-main photo" data-index="0" aria-label="<?php echo esc_attr($adinco_alt); ?> - abrir galería">
							<img src="<?php echo esc_url($adinco_gallery[0]['url']); ?>" alt="<?php echo esc_attr($adinco_alt); ?>" loading="eager">
						</button>

						<div class="adinco-gallery-side">
							<?php for ($adinco_tile = 1; $adinco_tile <= 4; $adinco_tile++): ?>
								<?php if (isset($adinco_gallery[$adinco_tile])): ?>
									<button type="button" class="adinco-gallery-item photo" data-index="<?php echo esc_attr($adinco_tile); ?>" aria-label="<?php echo esc_attr($adinco_alt); ?> - foto <?php echo esc_attr($adinco_tile + 1); ?>">
										<img src="<?php echo esc_url($adinco_gallery[$adinco_tile]['url']); ?>" alt="<?php echo esc_attr($adinco_alt); ?>" loading="lazy">
									</button>
								<?php else: ?>
									<div class="adinco-gallery-item adinco-gallery-empty" aria-hidden="true"></div>
								<?php endif; ?>
							<?php endfor; ?>
						</div>
					</section>

					<script type="text/json" id="adinco-gallery-data"><?php echo json_encode(array_map(function ($p) { return $p['url']; }, $adinco_gallery)); ?></script>
				<?php endif; ?>

				<div class="adinco-single-layout">
					<!-- COLUMNA PRINCIPAL (Izquierda) -->
					<div class="adinco-single-main-col">

						<!-- 2. TITULO, PRECIO -->
						<header class="adinco-single-header">

							<!-- <span class="adinco-card-tag"><?php echo esc_html($property['property_type']); ?> en <?php echo esc_html($property['type']); ?></span> -->


							<span class="adinco-card-tag">
								<span><?php echo esc_html($property['property_type']); ?></span> · 
								<span><?php echo esc_html($property['floor_area']); ?> m²</span> · 
								<span><?php echo esc_html($property['rooms']); ?> ambientes</span>
							</span>

							<div class="adinco-single-price">
								<?php echo esc_html($property['type']); ?>
								<?php echo esc_html($property['price']['currency']); ?> 
								<?php echo esc_html(number_format((float)$property['price']['value'], 0, ',', '.')); ?>
							</div>

							<!-- <h1><?php echo esc_html($property['title']); ?></h1> -->
							<h1><?php echo esc_html($property['address'] . ', ' . $property['neighborhood'] . ', ' .$property['city']); ?></h1>
						</header>

						<!-- 3. MAPA CON LEAFLET + OPENSTREETMAP (GRATIS Y LIVIANO) -->
						<?php if (!empty($property['latitude']) && !empty($property['longitude'])): ?>
						<section class="adinco-single-map-container adinco-single-section">
							<!-- <h3 class="adinco-single-map-title">
								📍 <?php echo esc_html($property['address'] . ', ' . $property['neighborhood'] . ', ' .$property['city']); ?>
							</h3> -->
							<div id="adinco-map" class="adinco-map-canvas"></div>
						</section>

						<script>
							document.addEventListener('DOMContentLoaded', function() {
								var lat = <?php echo floatval($property['latitude']); ?>;
								var lng = <?php echo floatval($property['longitude']); ?>;

								if (lat && lng && typeof L !== 'undefined') {
									var map = L.map('adinco-map').setView([lat, lng], 15);

									L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
										maxZoom: 19,
										attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
									}).addTo(map);

									var marker = L.marker([lat, lng]).addTo(map);
									marker.bindPopup("<b><?php echo esc_js($property['title']); ?></b><br><?php echo esc_js($property['address']); ?>");
								}
							});
						</script>
					<?php endif; ?>

					<!-- 4. Grilla iconos (Extendida) -->
					<section class="adinco-single-features-grid adinco-single-section">
						<div class="adinco-feature-item">
							<span class="adinco-icon">🏠</span>
							<span class="adinco-value"><?php echo esc_html($property['property_type']); ?></span>
							<span class="adinco-label">Tipo</span>
						</div>
						<?php if (!empty($property['rooms'])): ?>
							<div class="adinco-feature-item">
								<span class="adinco-icon">🛏️</span>
								<span class="adinco-value"><?php echo esc_html($property['rooms']); ?></span>
								<span class="adinco-label">Ambientes</span>
							</div>
						<?php endif; ?>
						<?php if (!empty($property['bathrooms'])): ?>
							<div class="adinco-feature-item">
								<span class="adinco-icon">🚿</span>
								<span class="adinco-value"><?php echo esc_html($property['bathrooms']); ?></span>
								<span class="adinco-label">Baños</span>
							</div>
						<?php endif; ?>
						<?php if (!empty($property['floor_area'])): ?>
							<div class="adinco-feature-item">
								<span class="adinco-icon">📐</span>
								<span class="adinco-value"><?php echo esc_html($property['floor_area']); ?> m²</span>
								<span class="adinco-label">Sup. Cubierta</span>
							</div>
						<?php endif; ?>
						<?php if (!empty($property['plot_area'])): ?>
							<div class="adinco-feature-item">
								<span class="adinco-icon">🌳</span>
								<span class="adinco-value"><?php echo esc_html($property['plot_area']); ?> m²</span>
								<span class="adinco-label">Sup. Terreno</span>
							</div>
						<?php endif; ?>
						<?php if (!empty($property['condition'])): ?>
							<div class="adinco-feature-item">
								<span class="adinco-icon">✨</span>
								<span class="adinco-value"><?php echo esc_html($property['condition']); ?></span>
								<span class="adinco-label">Estado</span>
							</div>
						<?php endif; ?>
					</section>

					<!-- 5. DESCRIPCION -->
					<section class="adinco-single-body adinco-single-section">
						<h3>
							<?php echo esc_html($property['title']); ?>
						</h3>
						<p><?php echo nl2br(esc_html($property['content'])); ?></p>
					</section>

					<!-- Listados adicionales -->
					<section class="adinco-extra-lists adinco-single-section">
						<!-- Amenities y Servicios -->
						<?php if (!empty($property['services'])): ?>
							<div class="adinco-list-block">
								<h4>Amenities y Servicios</h4>
								<ul class="adinco-check-list">
									<?php foreach ($property['services'] as$service): ?>
										<li><?php echo esc_html($service); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<!-- Datos adicionales -->
						<?php if (!empty($property['other_data'])): ?>
							<div class="adinco-list-block">
								<h4>Datos adicionales</h4>
								<ul class="adinco-check-list">
									<?php foreach ($property['other_data'] as$other): ?>
										<li><?php echo esc_html($other); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
					</section>
				</div>

				<!-- COLUMNA SIDEBAR (Derecha) -->
				<aside class="adinco-single-sidebar-col">
					<?php include ADINCO_PATH . 'includes/template-parts/adinco-contact-card.php'; ?>
				</aside>
			</div>

		<?php else: ?>
			<div class="adinco-single-card">
				<h1>Propiedad no encontrada</h1>
				<p>Lo sentimos, la propiedad que buscas ya no está disponible.</p>
			</div>
		<?php endif; ?>
	</article>
</main>
</div>

<?php if (!empty($property['pictures'])): ?>
<!-- MODAL GALERÍA (fotos + tarjeta de contacto) -->
<div class="adinco-modal" id="adinco-lightbox" role="dialog" aria-modal="true" aria-label="Galería de fotos de <?php echo esc_attr($property['title']); ?>" hidden>
	<div class="adinco-modal-backdrop" data-adinco-close></div>

	<div class="adinco-modal-dialog">
		<button type="button" class="adinco-modal-close" data-adinco-close aria-label="Cerrar">&times;</button>

		<div class="adinco-modal-gallery-col">
			<div class="adinco-modal-stage">
				<img class="adinco-modal-img" src="" alt="<?php echo esc_attr($property['title']); ?>">
				<button type="button" class="adinco-modal-nav adinco-modal-prev" data-adinco-prev aria-label="Foto anterior">&#10094;</button>
				<button type="button" class="adinco-modal-nav adinco-modal-next" data-adinco-next aria-label="Foto siguiente">&#10095;</button>
				<div class="adinco-modal-counter"><span class="adinco-modal-current">0</span> / <span class="adinco-modal-total">0</span></div>
			</div>
			<div class="adinco-modal-thumbs" role="listbox" aria-label="Miniaturas"></div>

			<?php if (!empty($property['videos'])): ?>
				<!-- <div class="adinco-modal-videos">
					<span class="adinco-modal-videos-title">Videos</span>
					<div class="adinco-modal-videos-list">
						<?php foreach ($property['videos'] as $video): ?>
							<?php if (!empty($video['embed_url'])): ?>
								<div class="adinco-video-item">
									<iframe src="<?php echo esc_url($video['embed_url']); ?>"
										title="Video de <?php echo esc_attr($property['title']); ?>"
										loading="lazy"
										frameborder="0"
										allowfullscreen
										allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
									</div>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
					</div> -->
				<?php endif; ?>
			</div>

			<div class="adinco-modal-contact-col">
				<?php
				$adinco_card_class = 'adinco-contact-card--modal';
				include ADINCO_PATH . 'includes/template-parts/adinco-contact-card.php';
				?>
			</div>
		</div>
	</div>
<?php endif; ?>

<?php
get_footer();
