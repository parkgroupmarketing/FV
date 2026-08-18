/**
 * The People intelligence interface: instant AJAX/fetch filtering,
 * FLIP-animated reorganization (no loading spinner, no page reload), and
 * editorial hover states. Talks to the same fv/v1 REST API as before.
 */
(function () {
	'use strict';
	if (typeof FVX === 'undefined') return;

	var grid = document.getElementById('fvx-people-grid');
	var meta = document.getElementById('fvx-people-meta');
	var pagination = document.getElementById('fvx-people-pagination');
	var searchInput = document.getElementById('fvx-people-search');
	var sortSelect = document.getElementById('fvx-people-sort');
	var tabs = document.getElementById('fvx-people-tabs');
	if (!grid) return;

	var M = window.FVXMotion || {};
	var cache = {};
	var state = { category: '', q: '', sort: 'featured', page: 1 };
	var debounceTimer;

	function readState() {
		var p = new URLSearchParams(window.location.search);
		state.category = p.get('category') || '';
		state.q = p.get('q') || '';
		state.sort = p.get('sort') || 'featured';
		state.page = parseInt(p.get('page') || '1', 10);
	}
	function writeState(push) {
		var p = new URLSearchParams();
		Object.keys(state).forEach(function (k) { if (state[k] && state[k] !== 'featured' && state[k] !== 1) p.set(k, state[k]); });
		var url = window.location.pathname + (p.toString() ? '?' + p.toString() : '');
		if (push) history.pushState(state, '', url); else history.replaceState(state, '', url);
	}

	function escapeHtml(s) {
		return String(s || '').replace(/[&<>"']/g, function (m) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]; });
	}

	function cardHtml(p) {
		var check = p.verification_status !== 'newly_added'
			? '<span class="fvx-person-verified"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="12" fill="#2F6FED"/><path d="M7 12.5L10.2 15.7L17 8.5" stroke="white" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/></svg></span>'
			: '';
		var tags = (p.expertise || []).slice(0, 2).map(function (t) { return '<span class="fvx-person-tag">' + escapeHtml(t) + '</span>'; }).join('');
		var portrait = p.portrait || fvxPlaceholder(p.name);
		var previewFlag = p.preview ? '<div class="fvx-preview-flag">PREVIEW · AWAITING APPROVAL</div>' : '';

		return '<a class="fvx-person-card" href="' + (p.url || '#') + '"' + (p.preview ? '' : ' data-fvx-link') + '>' +
			'<div class="fvx-person-portrait"><img src="' + portrait + '" alt="' + escapeHtml(p.name) + '" loading="lazy" />' + check +
			'<div class="fvx-person-overlay"><span class="fvx-view-profile">' + (p.preview ? 'Preview Only' : 'View Profile') + '</span></div></div>' +
			'<div class="fvx-person-meta"><div class="fvx-person-name">' + escapeHtml(p.name) + '</div>' +
			'<div class="fvx-person-role">' + escapeHtml(p.position) + (p.company ? ' · ' + escapeHtml(p.company) : '') + '</div>' +
			(tags ? '<div class="fvx-person-tags">' + tags + '</div>' : '') + previewFlag +
			'</div></a>';
	}

	var PALETTE = [['#E4D9C8', '#C7B294'], ['#D9C3AE', '#B08C68'], ['#CBBBA6', '#8C7A63'], ['#B7A88F', '#6E5C48'], ['#8F8172', '#4A3F35']];
	function fvxPlaceholder(seed) {
		var h = 0; seed = String(seed || 'fv');
		for (var i = 0; i < seed.length; i++) h = (h * 31 + seed.charCodeAt(i)) % 100000;
		var pal = PALETTE[Math.abs(h) % PALETTE.length];
		var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 250">' +
			'<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' + pal[0] + '"/><stop offset="1" stop-color="' + pal[1] + '"/></linearGradient></defs>' +
			'<rect width="200" height="250" fill="url(#g)"/>' +
			'<circle cx="100" cy="100" r="42" fill="#fff" fill-opacity="0.3"/>' +
			'<path d="M30 250c8-58 42-88 70-88s62 30 70 88" fill="#fff" fill-opacity="0.3"/>' +
			'</svg>';
		return 'data:image/svg+xml;base64,' + btoa(svg);
	}

	function sortItems(items) {
		var arr = items.slice();
		if (state.sort === 'az') arr.sort(function (a, b) { return a.name.localeCompare(b.name); });
		if (state.sort === 'featured') arr.sort(function (a, b) {
			var rank = { featured: 0, verified: 1, newly_added: 2 };
			return (rank[a.verification_status] || 2) - (rank[b.verification_status] || 2);
		});
		return arr;
	}

	function render(data) {
		var items = sortItems(data.items);
		var apply = function () {
			grid.innerHTML = items.length ? items.map(cardHtml).join('') : '<div class="fvx-empty-state"><h3>No voices match this filter yet.</h3></div>';
		};
		M.filterTransition ? M.filterTransition(grid.children.length ? Array.prototype.slice.call(grid.children) : [], apply) : apply();

		meta.textContent = data.total + (data.total === 1 ? ' Profile' : ' Profiles') + (data.preview ? ' (including preview drafts)' : '');

		pagination.innerHTML = '';
		for (var i = 1; i <= data.total_pages; i++) {
			var btn = document.createElement('button');
			btn.textContent = i;
			if (i === state.page) btn.classList.add('is-active');
			btn.addEventListener('click', function (n) { return function () { state.page = n; load(true); window.scrollTo({ top: grid.offsetTop - 140, behavior: 'smooth' }); }; }(i));
			pagination.appendChild(btn);
		}
	}

	function load(push) {
		var key = JSON.stringify(state);
		if (cache[key]) { render(cache[key]); writeState(push); return; }

		var params = new URLSearchParams();
		if (state.category) params.set('category', state.category);
		if (state.q) params.set('q', state.q);
		params.set('page', state.page);
		if (FVX.devMode) params.set('preview', '1');

		fetch(FVX.root + '/people?' + params.toString())
			.then(function (r) { return r.json(); })
			.then(function (data) { cache[key] = data; render(data); writeState(push); })
			.catch(function () { meta.textContent = 'Could not load results.'; });
	}

	searchInput.addEventListener('input', function () {
		clearTimeout(debounceTimer);
		debounceTimer = setTimeout(function () { state.q = searchInput.value.trim(); state.page = 1; load(true); }, 320);
	});
	sortSelect.addEventListener('change', function () { state.sort = sortSelect.value; render(cache[JSON.stringify(state)] || { items: [], total: 0, total_pages: 0 }); load(false); });
	tabs.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-category]');
		if (!btn) return;
		tabs.querySelectorAll('.fvx-tab').forEach(function (b) { b.classList.remove('is-active'); });
		btn.classList.add('is-active');
		state.category = btn.dataset.category;
		state.page = 1;
		load(true);
		if (window.FVXAudio) window.FVXAudio.play('filter');
	});
	window.addEventListener('popstate', function () { readState(); syncControls(); load(false); });

	function syncControls() {
		searchInput.value = state.q;
		sortSelect.value = state.sort;
		tabs.querySelectorAll('.fvx-tab').forEach(function (b) { b.classList.toggle('is-active', b.dataset.category === state.category); });
	}

	document.addEventListener('DOMContentLoaded', function () {
		if (M.textReveal) {
			document.querySelectorAll('[data-fvx-reveal]').forEach(function (el, i) { M.textReveal(el, { delay: i * 0.08 }); });
		}
	});

	readState();
	syncControls();
	load(false);
})();
