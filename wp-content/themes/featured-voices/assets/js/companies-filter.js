/**
 * Instant AJAX/fetch filtering for the Companies directory.
 */
(function () {
	'use strict';
	if (typeof FV_SHARED === 'undefined') return;

	var grid = document.getElementById('fv-companies-grid');
	var meta = document.getElementById('fv-companies-meta');
	var pagination = document.getElementById('fv-companies-pagination');
	var searchInput = document.getElementById('fv-companies-search');
	var typeGroup = document.getElementById('fv-companies-types');
	if (!grid) return;

	var cache = {};
	var state = { type: '', q: '', page: 1 };
	var debounceTimer;

	function readStateFromUrl() {
		var params = new URLSearchParams(window.location.search);
		state.type = params.get('type') || '';
		state.q = params.get('q') || '';
		state.page = parseInt(params.get('page') || '1', 10);
	}

	function writeStateToUrl(push) {
		var params = new URLSearchParams();
		Object.keys(state).forEach(function (k) { if (state[k]) params.set(k, state[k]); });
		var qs = params.toString();
		var url = window.location.pathname + (qs ? '?' + qs : '');
		if (push) window.history.pushState(state, '', url); else window.history.replaceState(state, '', url);
	}

	function escapeHtml(str) {
		return (str || '').toString().replace(/[&<>"']/g, function (m) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
		});
	}

	function cardHtml(c) {
		var tags = (c.types || []).map(function (t) { return '<span class="fv-card-tag">' + escapeHtml(t) + '</span>'; }).join('');
		return '<a class="fv-card-company" href="' + c.url + '">' +
			'<div class="fv-card-top">' +
			'<span class="fv-card-logo" style="' + (c.logo ? 'background-image:url(' + c.logo + ')' : '') + '"></span>' +
			'<div><h3 class="fv-card-name">' + escapeHtml(c.name) + '</h3>' +
			'<div class="fv-card-role">' + c.people_count + (c.people_count === 1 ? ' featured person' : ' featured people') + '</div></div></div>' +
			(tags ? '<div class="fv-card-tags">' + tags + '</div>' : '') +
			'</a>';
	}

	function render(data) {
		grid.innerHTML = data.items.length ? data.items.map(cardHtml).join('') : '<div class="fv-empty-state"><p>No companies match these filters yet.</p></div>';
		meta.textContent = data.total + (data.total === 1 ? ' company' : ' companies');
		pagination.innerHTML = '';
		for (var i = 1; i <= data.total_pages; i++) {
			var btn = document.createElement('button');
			btn.textContent = i;
			if (i === state.page) btn.classList.add('is-active');
			btn.addEventListener('click', function (n) { return function () { state.page = n; load(true); }; }(i));
			pagination.appendChild(btn);
		}
	}

	function load(pushUrl) {
		var key = JSON.stringify(state);
		grid.classList.add('is-loading');
		if (cache[key]) { render(cache[key]); grid.classList.remove('is-loading'); writeStateToUrl(pushUrl); return; }

		var params = new URLSearchParams();
		if (state.type) params.set('type', state.type);
		if (state.q) params.set('q', state.q);
		params.set('page', state.page);

		fetch(FV_SHARED.root + '/companies?' + params.toString())
			.then(function (r) { return r.json(); })
			.then(function (data) { cache[key] = data; render(data); writeStateToUrl(pushUrl); })
			.catch(function () { meta.textContent = 'Could not load results.'; })
			.finally(function () { grid.classList.remove('is-loading'); });
	}

	searchInput.addEventListener('input', function () {
		clearTimeout(debounceTimer);
		debounceTimer = setTimeout(function () { state.q = searchInput.value.trim(); state.page = 1; load(true); }, 350);
	});

	typeGroup.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-type]');
		if (!btn) return;
		typeGroup.querySelectorAll('.fv-chip-btn').forEach(function (b) { b.classList.remove('is-active'); });
		btn.classList.add('is-active');
		state.type = btn.dataset.type;
		state.page = 1;
		load(true);
		if (window.FVAudio) window.FVAudio.play('filterChange');
	});

	window.addEventListener('popstate', function () { readStateFromUrl(); load(false); });

	readStateFromUrl();
	load(false);
})();
