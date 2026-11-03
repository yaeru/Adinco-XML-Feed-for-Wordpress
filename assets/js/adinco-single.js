/**
 * Adinco - Modal de galería de propiedad.
 * Abre al hacer click en cualquier foto de .adinco-gallery-item.photo,
 * muestra todas las fotos con miniaturas, navegación (prev/next), contador
 * y soporte de teclado (Esc, ←, →).
 */
(function () {
	'use strict';

	var modal = document.getElementById('adinco-lightbox');
	if (!modal) {
		return;
	}

	// Las URLs vienen en un <script type="text/json"> para evitar inyección.
	var dataEl = document.getElementById('adinco-gallery-data');
	var images = [];
	if (dataEl) {
		try {
			images = JSON.parse(dataEl.textContent);
		} catch (e) {
			images = [];
		}
	}
	if (!images.length) {
		return;
	}

	var imgEl = modal.querySelector('.adinco-modal-img');
	var currentEl = modal.querySelector('.adinco-modal-current');
	var totalEl = modal.querySelector('.adinco-modal-total');
	var thumbsEl = modal.querySelector('.adinco-modal-thumbs');
	var prevBtn = modal.querySelector('[data-adinco-prev]');
	var nextBtn = modal.querySelector('[data-adinco-next]');

	var current = 0;
	var lastFocused = null;

	if (totalEl) {
		totalEl.textContent = images.length;
	}

	// Construir miniaturas (todas las fotos).
	images.forEach(function (url, index) {
		var thumb = document.createElement('button');
		thumb.type = 'button';
		thumb.className = 'adinco-thumb';
		thumb.setAttribute('role', 'option');
		thumb.setAttribute('aria-label', 'Foto ' + (index + 1));

		var thumbImg = document.createElement('img');
		thumbImg.src = url;
		thumbImg.alt = 'Foto ' + (index + 1);
		thumbImg.loading = 'lazy';

		thumb.appendChild(thumbImg);
		thumb.addEventListener('click', function () {
			show(index);
		});

		if (thumbsEl) {
			thumbsEl.appendChild(thumb);
		}
	});

	function show(index) {
		current = (index + images.length) % images.length;
		imgEl.src = images[current];
		if (currentEl) {
			currentEl.textContent = current + 1;
		}

		var thumbs = thumbsEl.querySelectorAll('.adinco-thumb');
		for (var i = 0; i < thumbs.length; i++) {
			thumbs[i].classList.toggle('is-active', i === current);
		}
	}

	function open(index) {
		lastFocused = document.activeElement;
		show(index);
		modal.hidden = false;
		modal.setAttribute('aria-hidden', 'false');
		document.body.classList.add('adinco-modal-open');
		if (prevBtn) {
			prevBtn.focus();
		}
	}

	function close() {
		modal.hidden = true;
		modal.setAttribute('aria-hidden', 'true');
		document.body.classList.remove('adinco-modal-open');
		if (lastFocused && lastFocused.focus) {
			lastFocused.focus();
		}
	}

	// Abrir desde cualquier foto de la franja (principal o tiles).
	document.addEventListener('click', function (event) {
		var target = event.target;
		if (!target || !target.closest) {
			return;
		}
		var trigger = target.closest('.adinco-gallery-item.photo');
		if (!trigger) {
			return;
		}
		var index = parseInt(trigger.getAttribute('data-index'), 10);
		open(isNaN(index) ? 0 : index);
	});

	// Cerrar con el botón X o haciendo click en el fondo.
	modal.addEventListener('click', function (event) {
		if (event.target.closest('[data-adinco-close]')) {
			close();
		}
	});

	if (prevBtn) {
		prevBtn.addEventListener('click', function () {
			show(current - 1);
		});
	}
	if (nextBtn) {
		nextBtn.addEventListener('click', function () {
			show(current + 1);
		});
	}

	// Teclado: Esc cierra, ← / → navega.
	document.addEventListener('keydown', function (event) {
		if (modal.hidden) {
			return;
		}
		if (event.key === 'Escape') {
			close();
		} else if (event.key === 'ArrowRight') {
			show(current + 1);
		} else if (event.key === 'ArrowLeft') {
			show(current - 1);
		}
	});
})();
