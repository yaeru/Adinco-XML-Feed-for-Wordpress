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

		// "Placeholder": el text del label (que está oculto), es decir lo que
		// el usuario puede hacer. Solo cambia al seleccionar algo real.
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

		// No cerrar al hacer click dentro del panel.
		if (p) {
			p.addEventListener('click', function (e) { e.stopPropagation(); });
			p.addEventListener('change', function () { summarize(d); });
		}

		// Resumen inicial (si hay filtros ya aplicados vía URL).
		summarize(d);
	});

	// Click fuera de cualquier dropdown -> cierra todos.
	document.addEventListener('click', function (e) {
		if (!form.contains(e.target)) {
			closeAll(null);
		}
	});

	// Esc cierra.
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			closeAll(null);
		}
	});
})();
