/**
 * Adinco - Filtros del catálogo.
 *  - Dropdowns (uno abierto a la vez, cierre al click fuera/Esc, resumen en el trigger).
 *  - Off-canvas móvil + badge de filtros activos.
 *  - Filtrado instantáneo por AJAX (sin recargar): reemplaza sólo los resultados.
 *    Mantiene el envío normal como fallback si no hay resultados en la página.
 */
(function () {
	'use strict';

	var form = document.getElementById('adinco-filters-form') || document.querySelector('.adinco-filters-form');
	if (!form) {
		return;
	}

	// Contenedor de resultados (sólo existe en la página del catálogo).
	var resultsEl = document.getElementById('adinco-results');
	var perPage = (resultsEl && resultsEl.dataset && parseInt(resultsEl.dataset.perPage, 10)) || 6;
	var restUrl = (window.AdincoAjax && window.AdincoAjax.restUrl)
		? window.AdincoAjax.restUrl
		: (location.origin + '/wp-json/adinco/v1/resultados');

	// ---------- Mapa: referencias y estado ----------
	var mapEl = document.getElementById('adinco-map');
	var mapWrap = document.getElementById('adinco-map-wrap');
	var catalogContainer = form.closest ? form.closest('.adinco-catalog-container') : null;
	var tileUrl = (window.AdincoAjax && window.AdincoAjax.tileUrl) ? window.AdincoAjax.tileUrl : 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
	var tileAttr = (window.AdincoAjax && window.AdincoAjax.tileAttr) ? window.AdincoAjax.tileAttr : '&copy; OpenStreetMap';
	var latestMarkers = [];
	try {
		latestMarkers = (mapEl && mapEl.dataset && mapEl.dataset.markers) ? JSON.parse(mapEl.dataset.markers) : [];
	} catch (e) { latestMarkers = []; }
	var leafletMap = null;
	var clusterGroup = null;

	// ---------- Dropdowns ----------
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

	// ---------- Precio: switch de moneda del rango (radios) <-> moneda general ----------
	var pricePanel = form.querySelector('.adinco-price-panel');
	var switchRadios = pricePanel ? Array.prototype.slice.call(pricePanel.querySelectorAll('input[name="adinco_moneda_rango"]')) : [];
	var generalMoneda = form.querySelectorAll('input[name="adinco_moneda"]');

	function syncSwitch() {
		var g = form.querySelector('input[name="adinco_moneda"]:checked');
		var val = g ? g.value : '';
		if (val !== 'ARS' && val !== 'USD') { val = 'ARS'; }
		switchRadios.forEach(function (r) { r.checked = (r.value === val); });
	}

	switchRadios.forEach(function (r) {
		r.addEventListener('click', function () {
			Array.prototype.forEach.call(generalMoneda, function (g) { g.checked = (g.value === r.value); });
			updateBadge();
			if (resultsEl) { fetchResults(1); }
		});
	});

	Array.prototype.forEach.call(generalMoneda, function (g) {
		g.addEventListener('change', syncSwitch);
	});

	syncSwitch();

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

	// ---------- Off-canvas móvil ----------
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

	// ---------- Badge de filtros activos ----------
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
		var n = countActive();
		if (b) {
			if (n > 0) { b.textContent = n; b.hidden = false; } else { b.hidden = true; }
		}
		// Mostrar/ocultar Limpiar según haya filtros activos.
		Array.prototype.forEach.call(form.querySelectorAll('.adinco-btn-reset'), function (btn) {
			btn.hidden = (n === 0);
		});
		form.classList.toggle('has-active-filters', n > 0);
	}

	// ---------- URLs amigables ----------
	function slug(str) {
		return String(str).toLowerCase()
			.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
			.replace(/[^a-z0-9\s-]/g, '')
			.replace(/\s+/g, '-')
			.trim('-');
	}

	// Pares [name, value] de sólo los filtros con valor (sin mutar el DOM).
	function collectParams() {
		var out = [];
		var els = form.querySelectorAll('input, select');
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			if (!el.name || el.disabled || el.name === 'adinco_moneda_rango') { continue; }
			if (el.type === 'checkbox' || el.type === 'radio') {
				if (el.checked && el.value !== '') { out.push([el.name, el.value]); }
			} else if (el.tagName === 'SELECT') {
				if (el.value !== '') { out.push([el.name, el.value]); }
			} else if ((el.value || '').trim() !== '') {
				out.push([el.name, el.value]);
			}
		}
		return out;
	}

	// Construye la URL amigable (/propiedades/op/tipo/?resto=...).
	function buildFriendlyUrl(pairs, paged) {
		var op = '', tipos = [], rest = [];
		pairs.forEach(function (p) {
			if (p[0] === 'adinco_operacion') { op = p[1]; }
			else if (p[0] === 'adinco_tipo[]') { tipos.push(p[1]); }
			else { rest.push(p); }
		});

		var segs = [];
		if (op) { segs.push(slug(op)); }
		if (tipos.length === 1) { segs.push(slug(tipos[0])); }
		if (tipos.length > 1) { tipos.forEach(function (t) { rest.push(['adinco_tipo[]', t]); }); }
		if (paged && paged > 1) { rest.push(['paged_adinco', paged]); }

		var path = '/propiedades/' + (segs.length ? segs.join('/') + '/' : '');
		var q = new URLSearchParams();
		rest.forEach(function (p) { q.append(p[0], p[1]); });
		var qs = q.toString();
		return path + (qs ? '?' + qs : '');
	}

	// ---------- AJAX: filtrado instantáneo ----------
	var currentReq = null;

	function setLoading(on) {
		if (!resultsEl) { return; }
		resultsEl.style.opacity = on ? '0.5' : '';
		resultsEl.style.pointerEvents = on ? 'none' : '';
	}

	function fetchResults(paged) {
		if (!resultsEl) { return; }

		var params = new URLSearchParams();
		collectParams().forEach(function (p) { params.append(p[0], p[1]); });
		params.set('adinco_per_page', perPage);
		if (paged && paged > 1) { params.set('paged_adinco', paged); }

		var url = restUrl + (restUrl.indexOf('?') > -1 ? '&' : '?') + params.toString();

		if (currentReq) { currentReq.abort(); }
		var ctrl = (typeof AbortController !== 'undefined') ? new AbortController() : null;
		currentReq = ctrl;
		setLoading(true);

		fetch(url, {
			signal: ctrl ? ctrl.signal : undefined,
			headers: { 'Accept': 'application/json' }
		})
			.then(function (r) {
				if (!r.ok) { throw new Error('HTTP ' + r.status); }
				return r.json();
			})
			.then(function (data) {
				resultsEl.innerHTML = data.html;
				if (typeof data.found !== 'undefined') {
					var cnt = catalogContainer ? catalogContainer.querySelector('.adinco-count strong') : null;
					if (cnt) { cnt.textContent = data.found; }
				}
				if (data.markers) {
					latestMarkers = data.markers;
					if (leafletMap) { renderMarkers(latestMarkers); }
				}
				updateBadge();
				try {
					history.pushState({ paged: paged || 1 }, '', buildFriendlyUrl(collectParams(), paged));
				} catch (err) { /* pushState puede fallar en some contexts */ }
			})
			.catch(function (err) {
				if (err && err.name === 'AbortError') { return; }
				// Fallback: navegación normal si falla la petición.
				window.location.href = buildFriendlyUrl(collectParams(), paged);
			})
			.finally(function () { if (ctrl === currentReq) { setLoading(false); } });
	}

	// Paginación AJAX (delegado: los links se regeneran en cada resultado).
	if (resultsEl) {
		resultsEl.addEventListener('click', function (e) {
			var a = e.target.closest ? e.target.closest('a.adinco-page-num') : null;
			if (!a) { return; }
			e.preventDefault();
			var href = a.getAttribute('href') || '';
			var m = /[?&]paged_adinco=([0-9]+)/.exec(href);
			fetchResults(m ? parseInt(m[1], 10) : 1);
			if (resultsEl.scrollIntoView) { resultsEl.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		});
	}

	// ---------- Mapa (Leaflet + clustering) ----------
	function escapeHtml(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function popupHtml(m) {
		var thumb = m.thumb ? '<img class="adinco-pop-thumb" src="' + escapeHtml(m.thumb) + '" alt="" loading="lazy">' : '';
		var addr = [m.address, m.city].filter(Boolean).join(', ');
		return '<div class="adinco-pop">'
			+ thumb
			+ '<div class="adinco-pop-body">'
			+ '<span class="adinco-pop-price">' + escapeHtml(m.price) + '</span>'
			+ '<strong class="adinco-pop-title">' + escapeHtml(m.title) + '</strong>'
			+ (addr ? '<span class="adinco-pop-addr">' + escapeHtml(addr) + '</span>' : '')
			+ '<a class="adinco-btn" href="' + escapeHtml(m.url) + '">Ver propiedad</a>'
			+ '</div></div>';
	}

	function renderMarkers(markers) {
		if (!leafletMap) { return; }
		if (clusterGroup) { leafletMap.removeLayer(clusterGroup); }
		clusterGroup = (typeof L.markerClusterGroup === 'function')
			? L.markerClusterGroup({ showCoverageOnHover: false, maxClusterRadius: 50 })
			: L.layerGroup();
		var bounds = [];
		(markers || []).forEach(function (m) {
			if (!m.lat || !m.lng) { return; }
			var mk = L.marker([m.lat, m.lng]);
			mk.bindPopup(popupHtml(m), { maxWidth: 260, minWidth: 210 });
			clusterGroup.addLayer(mk);
			bounds.push([m.lat, m.lng]);
		});
		leafletMap.addLayer(clusterGroup);
		if (bounds.length === 1) { leafletMap.setView(bounds[0], 14); }
		else if (bounds.length > 1) { leafletMap.fitBounds(bounds, { padding: [30, 30] }); }
	}

	function initMap() {
		if (leafletMap || !mapEl || typeof L === 'undefined') { return; }
		leafletMap = L.map(mapEl, { scrollWheelZoom: true }).setView([-34.6, -58.4], 11);
		// La rueda hace zoom sólo tras hacer click en el mapa (no secuestra el scroll de la página).
		leafletMap.scrollWheelZoom.disable();
		L.tileLayer(tileUrl, { attribution: tileAttr, maxZoom: 19 }).addTo(leafletMap);
		var ph = mapEl.querySelector('.adinco-map-loading');
		if (ph && ph.parentNode) { ph.parentNode.removeChild(ph); }
		// Aviso de zoom
		var hint = document.createElement('div');
		hint.className = 'adinco-map-hint';
		hint.textContent = 'Hacé click en el mapa para zoom con la rueda';
		leafletMap.getContainer().appendChild(hint);
		mapEl.addEventListener('click', function () {
			leafletMap.scrollWheelZoom.enable();
			hint.style.display = 'none';
		});
		mapEl.addEventListener('mouseleave', function () {
			leafletMap.scrollWheelZoom.disable();
		});
		renderMarkers(latestMarkers);
		setTimeout(function () { leafletMap.invalidateSize(); }, 120);
	}

	function showView(view) {
		if (!catalogContainer) { return; }
		var isMap = (view === 'map');
		catalogContainer.setAttribute('data-view', view);
		if (resultsEl) { resultsEl.hidden = isMap; }
		if (mapWrap) { mapWrap.hidden = !isMap; }
		document.body.classList.toggle('adinco-vista-mapa', isMap);
		try { window.localStorage.setItem('adinco-vista', view); } catch (e) {}
		Array.prototype.forEach.call(document.querySelectorAll('.adinco-view-btn'), function (b) {
			var on = b.getAttribute('data-view') === view;
			b.classList.toggle('is-active', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
		if (isMap) {
			initMap();
			if (leafletMap) {
				setTimeout(function () { leafletMap.invalidateSize(); renderMarkers(latestMarkers); }, 80);
			}
		}
	}

	Array.prototype.forEach.call(document.querySelectorAll('.adinco-view-btn'), function (btn) {
		btn.addEventListener('click', function () { showView(btn.getAttribute('data-view')); });
	});

	// Restaurar la vista (lista/mapa) entre recargas.
	var savedView = 'list';
	try { savedView = window.localStorage.getItem('adinco-vista') || 'list'; } catch (e) {}
	if (savedView === 'map' && mapEl && catalogContainer) {
		showView('map');
	}

	// Al volver atrás/adelante, recargamos para reflejar la URL.
	window.addEventListener('popstate', function () { window.location.reload(); });

	// ---------- Interacción ----------
	// Envío: AJAX si hay resultados; si no (p.ej. bloque del home), navegación normal.
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		if (resultsEl) {
			if (form.classList.contains('is-open')) { setOffcanvas(false); }
			updateBadge();
			fetchResults(1);
		} else {
			window.location.href = buildFriendlyUrl(collectParams(), 1);
		}
	});

	// Texto/número: filtra al escribir (con debounce).
	var typeTimer = null;
	form.addEventListener('input', function (e) {
		var el = e.target;
		if (!el || (el.type !== 'search' && el.type !== 'text' && el.type !== 'number')) { return; }
		updateBadge();
		if (!resultsEl) { return; }
		clearTimeout(typeTimer);
		typeTimer = setTimeout(function () { fetchResults(1); }, 400);
	});

	// Selects / radios / checkboxes: al cambiar.
	form.addEventListener('change', function (e) {
		var el = e.target;
		if (!el) { return; }
		updateBadge();
		if (!resultsEl) { return; }
		if (el.tagName === 'SELECT' || el.type === 'radio' || el.type === 'checkbox') {
			fetchResults(1);
		}
	});

	// ---------- Limpiar: resetea los filtros y vuelve a buscar sin recargar ----------
	function resetFilters() {
		var fields = form.querySelectorAll('input, select');
		for (var i = 0; i < fields.length; i++) {
			var el = fields[i];
			if (el.type === 'checkbox' || el.type === 'radio') {
				el.checked = (el.value === '');
			} else if (el.tagName === 'SELECT') {
				el.selectedIndex = 0;
			} else {
				el.value = '';
			}
		}
		drops.forEach(function (d) { summarize(d); });
		closeAll(null);
		syncSwitch();
		updateBadge();
		if (resultsEl) { fetchResults(1); }
		else { window.location.href = buildFriendlyUrl([], 1); }
	}
	Array.prototype.forEach.call(form.querySelectorAll('.adinco-btn-reset'), function (b) {
		b.addEventListener('click', function (e) { e.preventDefault(); resetFilters(); });
	});

	updateBadge();

	// Esc cierra off-canvas.
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			setOffcanvas(false);
			closeAll(null);
		}
	});
})();
