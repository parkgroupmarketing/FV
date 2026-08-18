/**
 * Instant AJAX/fetch filtering for the People directory. No full page
 * reload, debounced search, response caching, and URL query-string state
 * so back/forward navigation and shared links preserve filters.
 */
(function () {
	'use strict';
	if (typeof FV_SHARED === 'undefined') return;

	var grid = document.getElementById('fv-people-grid');
	var meta = document.getElementById('fv-people-meta');
	var pagination = document.getElementById('fv-people-pagination');
	var searchInput = document.getElementById('fv-people-search');
	var companySelect = document.getElementById('fv-people-company');
	var statusSelect = document.getElementById('fv-people-status');
	var categoryGroup = document.getElementById('fv-people-categories');
	var expertiseGroup = document.getElementById('fv-people-expertise');
	if (!grid) return;

	var cache = {};
	var state = { category: '', company: '', status: '', expertise: '', q: '', page: 1 };
	var debounceTimer;

	function readStateFromUrl() {
		var params = new URLSearchParams(window.location.search);
		state.category = params.get('category') || '';
		state.company = params.get('company') || '';
		state.status = params.get('status') || '';
		state.expertise = params.get('expertise') || '';
		state.q = params.get('q') || '';
		state.page = parseInt(params.get('page') || '1', 10);
	}

	function writeStateToUrl(push) {
		var params = new URLSearchParams();
		Object.keys(state).forEach(function (k) {
			if (state[k]) params.set(k, state[k]);
		});
		var qs = params.toString();
		var url = window.location.pathname + (qs ? '?' + qs : '');
		if (push) window.history.pushState(state, '', url);
		else window.history.replaceState(state, '', url);
	}

	function cacheKey() { return JSON.stringify(state); }

	function fetchFacets() {
		fetch(FV_SHARED.root + '/facets/people').then(function (r) { return r.json(); }).then(function (data) {
			(data.companies || []).forEach(function (c) {
				var opt = document.createElement('option');
				opt.value = c.id;
				opt.textContent = c.name;
				companySelect.appendChild(opt);
			});
			if (state.company) companySelect.value = state.company;

			(data.expertise || []).slice(0, 14).forEach(function (t) {
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'fv-chip-btn';
				btn.dataset.expertise = t.slug;
				btn.textContent = t.name;
				if (state.expertise === t.slug) btn.classList.add('is-active');
				expertiseGroup.appendChild(btn);
			});
		}).catch(function () {});
	}

	function escapeHtml(str) {
		return (str || '').toString().replace(/[&<>"']/g, function (m) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
		});
	}

	function cardHtml(p) {
		var badge = p.verification_status === 'newly_added'
			? '<span class="fv-chip fv-chip-new">Newly Added</span>'
			: '<span class="fv-verified-badge"><svg class="fv-check" width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#1a73e8"/><path d="M7 12.5L10.2 15.7L17 8.5" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>' + (p.verification_status === 'featured' ? 'Featured' : 'Verified') + '</span></span>';

		var tags = (p.expertise || []).slice(0, 4).map(function (t) { return '<span class="fv-card-tag">' + escapeHtml(t) + '</span>'; }).join('');

		return '<a class="fv-card-person" href="' + p.url + '">' +
			'<div class="fv-card-top">' +
			'<span class="fv-card-portrait" style="' + (p.portrait ? 'background-image:url(' + p.portrait + ')' : '') + '"></span>' +
			'<div><h3 class="fv-card-name">' + escapeHtml(p.name) + '</h3>' +
			'<div class="fv-card-role">' + escapeHtml(p.position) + (p.company ? ' · ' + escapeHtml(p.company) : '') + '</div>' +
			badge + '</div></div>' +
			(p.summary ? '<p class="fv-card-summary">' + escapeHtml(p.summary.split(' ').slice(0, 22).join(' ')) + '…</p>' : '') +
			(tags ? '<div class="fv-card-tags">' + tags + '</div>' : '') +
			'</a>';
	}

	function render(data) {
		if (!data.items.length) {
			grid.innerHTML = '<div class="fv-empty-state"><p>No profiles match these filters yet.</p></div>';
		} else {
			grid.innerHTML = data.items.map(cardHtml).join('');
		}
		meta.textContent = data.total + (data.total === 1 ? ' profile' : ' profiles') + (state.q ? ' for "' + state.q + '"' : '');

		pagination.innerHTML = '';
		if (data.total_pages > 1) {
			for (var i = 1; i <= data.total_pages; i++) {
				var btn = document.createElement('button');
				btn.textContent = i;
				if (i === state.page) btn.classList.add('is-active');
				btn.addEventListener('click', function (pageNum) {
					return function () { state.page = pageNum; load(true); window.scrollTo({ top: grid.offsetTop - 100, behavior: 'smooth' }); };
				}(i));
				pagination.appendChild(btn);
			}
		}
	}

	function load(pushUrl) {
		var key = cacheKey();
		grid.classList.add('is-loading');
		meta.classList.add('is-loading');

		if (cache[key]) {
			render(cache[key]);
			grid.classList.remove('is-loading');
			meta.classList.remove('is-loading');
			writeStateToUrl(pushUrl);
			return;
		}

		var params = new URLSearchParams();
		if (state.category) params.set('category', state.category);
		if (state.company) params.set('company', state.company);
		if (state.status) params.set('status', state.status);
		if (state.expertise) params.set('expertise', state.expertise);
		if (state.q) params.set('q', state.q);
		params.set('page', state.page);

		fetch(FV_SHARED.root + '/people?' + params.toString())
			.then(function (r) { return r.json(); })
			.then(function (data) {
				cache[key] = data;
				render(data);
				writeStateToUrl(pushUrl);
			})
			.catch(function () {
				meta.textContent = 'Could not load results. Please try again.';
			})
			.finally(function () {
				grid.classList.remove('is-loading');
				meta.classList.remove('is-loading');
			});
	}

	searchInput.addEventListener('input', function () {
		clearTimeout(debounceTimer);
		debounceTimer = setTimeout(function () {
			state.q = searchInput.value.trim();
			state.page = 1;
			load(true);
		}, 350);
	});

	companySelect.addEventListener('change', function () {
		state.company = companySelect.value;
		state.page = 1;
		load(true);
		if (window.FVAudio) window.FVAudio.play('filterChange');
	});

	statusSelect.addEventListener('change', function () {
		state.status = statusSelect.value;
		state.page = 1;
		load(true);
		if (window.FVAudio) window.FVAudio.play('filterChange');
	});

	categoryGroup.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-category]');
		if (!btn) return;
		categoryGroup.querySelectorAll('.fv-chip-btn').forEach(function (b) { b.classList.remove('is-active'); });
		btn.classList.add('is-active');
		state.category = btn.dataset.category;
		state.page = 1;
		load(true);
		if (window.FVAudio) window.FVAudio.play('filterChange');
	});

	expertiseGroup.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-expertise]');
		if (!btn) return;
		var already = btn.classList.contains('is-active');
		expertiseGroup.querySelectorAll('.fv-chip-btn').forEach(function (b) { b.classList.remove('is-active'); });
		btn.classList.toggle('is-active', !already);
		state.expertise = already ? '' : btn.dataset.expertise;
		state.page = 1;
		load(true);
		if (window.FVAudio) window.FVAudio.play('filterChange');
	});

	window.addEventListener('popstate', function () {
		readStateFromUrl();
		syncControls();
		load(false);
	});

	function syncControls() {
		searchInput.value = state.q;
		companySelect.value = state.company;
		statusSelect.value = state.status;
		categoryGroup.querySelectorAll('.fv-chip-btn').forEach(function (b) {
			b.classList.toggle('is-active', b.dataset.category === state.category);
		});
	}

	readStateFromUrl();
	syncControls();
	fetchFacets();
	load(false);
})();
