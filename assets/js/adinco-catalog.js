/**
 * Adinco - Dropdowns de filtros del catálogo.
 * Cierran al hacer click fuera, solo uno abierto a la vez, y el trigger
 * muestra un resumen de la selección actual. Esc cierra todo.
 */
(function () {
	'use strict';

	var form = document.getElementById('adinco-filters-form') || document.querySelector('.adinco-filters-form');
	if (!form) {
		return;
	}

	// Limpiar inputs vacíos o sin selección real antes de enviar
	form.addEventListener('submit', function (e) {
		var inputs = form.querySelectorAll('input, select');
		for (var i = 0; i < inputs.length; i++) {
			var input = inputs[i];
			if (!input) continue;

			// 1. Si es input de texto/búsqueda/número vacío
			if ((input.type === 'text' || input.type === 'search' || input.type === 'number') && input.value.trim() === '') {
				input.removeAttribute('name');
			}
			// 2. Si es un select sin valor
			else if (input.tagName === 'SELECT' && input.value === '') {
				input.removeAttribute('name');
			}
			// 3. Si es un radio o checkbox:
			// Si NO está tildado O si está tildado pero su valor es un string vacío (ej: "Todas", "Ambas")
			else if (input.type === 'radio' || input.type === 'checkbox') {
				if (!input.checked || input.value === '') {
					input.removeAttribute('name');
				}
			}
		}
	});

	var drops = Array.prototype.slice.call(form.querySelectorAll('[data-filter]'));

	function panelOf(d) { return d.querySelector('.adinco-drop-panel'); }
	function trigOf(d) { return d.querySelector('.adinco-drop-trigger'); }
	function valueOf(d) { return d.querySelector('.adinco-drop-value'); }

	function setOpen(d, open) {
		var p = panelOf(d), t = trigOf(d);
		if (p) { p.hidden = !open; }
		if (t) { t.setAttribute('aria-expanded', open ? 'true' : 'false'); }
		d.classList.toggle('is-open', open);
	}

	function closeAll(except) {
		drops.forEach(function (d) { if (d !== except) { setOpen(d, false); } });
	}

	function summarize(d) {
		var filter = d.getAttribute('data-filter');
		var panel = panelOf(d), v = valueOf(d);
		if (!panel || !v) { return; }

		var labelEl = d.querySelector('.adinco-drop-label');
		var placeholder = labelEl ? labelEl.textContent.trim() : '';

		if (filter === 'operacion') {
			var r = panel.querySelector('input[name="adinco_operacion"]:checked');
			v.textContent = r && r.value ? r.value : placeholder;

		} else if (filter === 'tipo') {
			var cs = Array.prototype.slice.call(panel.querySelectorAll('input[name="adinco_tipo[]"]:checked'));
			v.textContent = cs.length
				? cs.map(function (c) { return c.value; }).join(', ') + ' (' + cs.length + ')'
				: placeholder;

		} else if (filter === 'precio') {
			var mon = panel.querySelector('input[name="adinco_moneda"]:checked');
			var desde = panel.querySelector('[name="adinco_desde"]').value;
			var hasta = panel.querySelector('[name="adinco_hasta"]').value;
			var parts = [];
			if (mon && mon.value) { parts.push(mon.value); }
			if (desde) { parts.push('Desde ' + desde); }
			if (hasta) { parts.push('Hasta ' + hasta); }
			v.textContent = parts.length ? parts.join(' ') : placeholder;

		} else if (filter === 'more') {
			var count = 0;
			Array.prototype.forEach.call(
				panel.querySelectorAll('select, input[type="radio"]:checked, input[type="checkbox"]:checked'),
				function (el) { if (el.value && el.value !== '') { count++; } }
			);
			v.textContent = count ? 'Aplicado (' + count + ')' : placeholder;
		}
	}

	drops.forEach(function (d) {
		var t = trigOf(d), p = panelOf(d);

		t.addEventListener('click', function (e) {
			e.stopPropagation();
			if (!p.hidden) {
				setOpen(d, false);
			} else {
				closeAll(d);
				setOpen(d, true);
			}
		});

		if (p) {
			p.addEventListener('click', function (e) { e.stopPropagation(); });
			p.addEventListener('change', function () { summarize(d); });
		}

		summarize(d);
	});

	document.addEventListener('click', function (e) {
		if (!form.contains(e.target)) {
			closeAll(null);
		}
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			closeAll(null);
		}
	});

	// ---------- Envío con URL amigable ----------
	// Operación y Tipo (1 solo) van en el path (/propiedades/venta/casa/);
	// el resto de los filtros se mantienen como query string.
	function slug(str) {
		return String(str).toLowerCase()
			.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
			.replace(/[^a-z0-9\s-]/g, '')
			.replace(/\s+/g, '-')
			.trim('-');
	}

	form.addEventListener('submit', function (e) {
		var params = new URLSearchParams(new FormData(form));

		var op = params.get('adinco_operacion');
		params.delete('adinco_operacion');

		var tipos = params.getAll('adinco_tipo[]');
		params.delete('adinco_tipo[]');

		var segs = [];
		if (op && op !== '') { segs.push(slug(op)); }
		if (tipos.length === 1) { segs.push(slug(tipos[0])); }

		// Si hay más de un tipo, no entran al path; van como query.
		if (tipos.length > 1) {
			tipos.forEach(function (t) { params.append('adinco_tipo[]', t); });
		}

		var url = '/propiedades/' + segs.join('/') + '/';
		var qs = params.toString();
		window.location.href = url + (qs ? '?' + qs : '');
		e.preventDefault();
	});

	// ---------- Off-canvas móvil de filtros ----------
	var toggle = form.querySelector('.adinco-filters-toggle');
	var closeBtn = form.querySelector('.adinco-filters-close');

	function setOffcanvas(open) {
		form.classList.toggle('is-open', open);
		if (toggle) { toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); }
		document.body.style.overflow = open ? 'hidden' : '';
	}

	if (toggle) {
		toggle.addEventListener('click', function () {
			setOffcanvas(!form.classList.contains('is-open'));
		});
	}
	if (closeBtn) {
		closeBtn.addEventListener('click', function () { setOffcanvas(false); });
	}

	// Badge: cantidad de filtros activos (se actualiza en vivo).
	function countActive() {
		var n = 0;
		var v = function (sel) { var el = form.querySelector(sel); return el ? el.value : ''; };
		if (v('[name="adinco_busqueda"]').trim() !== '') { n++; }
		var op = form.querySelector('[name="adinco_operacion"]:checked');
		if (op && op.value) { n++; }
		n += form.querySelectorAll('[name="adinco_tipo[]"]:checked').length;
		var mon = form.querySelector('[name="adinco_moneda"]:checked');
		if ((mon && mon.value) || v('[name="adinco_desde"]') || v('[name="adinco_hasta"]')) { n++; }
		if (v('[name="adinco_ambientes"]')) { n++; }
		if (v('[name="adinco_banos"]')) { n++; }
		if (v('[name="adinco_condicion"]')) { n++; }
		n += form.querySelectorAll('[name="adinco_servicio[]"]:checked').length;
		var fecha = form.querySelector('[name="adinco_fecha"]:checked');
		if (fecha && fecha.value) { n++; }
		if (v('[name="adinco_antiguedad"]')) { n++; }
		return n;
	}

	function updateBadge() {
		var b = form.querySelector('.adinco-filters-badge');
		if (!b) { return; }
		var n = countActive();
		if (n > 0) { b.textContent = n; b.hidden = false; } else { b.hidden = true; }
	}

	form.addEventListener('change', updateBadge);
	updateBadge();

	// Cerrar off-canvas con Esc también.
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			setOffcanvas(false);
			closeAll(null);
		}
	});
})();