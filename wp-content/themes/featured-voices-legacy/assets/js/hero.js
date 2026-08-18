/**
 * Featured Voices homepage live filtration engine.
 *
 * Story: many raw profile signals continuously enter from the left, move
 * toward the central screening node, and a smaller number emerge on the
 * right as sharper, verified cards. Runs as a seamless infinity loop with
 * controlled randomized timings (no visible restart), recycling a small
 * pool of DOM nodes for performance, animating only transform/opacity.
 */
(function () {
	'use strict';

	var stage = document.getElementById('fv-hero');
	if (!stage) return;

	var streamEl = document.getElementById('fv-hero-stream');
	var outputEl = document.getElementById('fv-hero-output');
	var centerMark = document.getElementById('fv-hero-mark');
	var scanLine = document.getElementById('fv-hero-scan-line');
	var liveRegion = document.getElementById('fv-hero-live');

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var STREAM_NODE_COUNT = reduceMotion ? 6 : 16;
	var POOL_MIN = 20, POOL_MAX = 40;
	var CENTER_X = 0.47; // fraction of stage width
	var STREAM_START_X = -0.08;

	function outputSlotCount() {
		var w = window.innerWidth;
		if (w < 640) return 3;
		if (w < 1000) return 4;
		return 6;
	}

	function lerp(a, b, t) { return a + (b - a) * t; }
	function easeOutQuad(t) { return t * (2 - t); }
	function rand(min, max) { return Math.random() * (max - min) + min; }
	function pick(arr) { return arr[Math.floor(Math.random() * arr.length)]; }

	var DUMMY_NAMES = ['A. Karim', 'S. Haddad', 'L. Novak', 'R. Fernandes', 'M. Osei', 'J. Park', 'D. Ibrahim', 'T. Alvarez', 'N. Petrova', 'F. Rahman', 'C. Duarte', 'E. Mensah', 'H. Suleiman', 'V. Rossi', 'K. Andersson', 'B. Okoye'];
	var DUMMY_ROLES = ['Sales Director', 'Leasing Manager', 'Investment Advisor', 'Marketing Lead', 'Founder', 'PropTech Lead', 'Legal Counsel', 'HR Director'];
	var DUMMY_COMPANIES = ['Dubai Realty Group', 'Palm Advisory', 'Marina Capital', 'Skyline Partners', 'Bluewaters Homes', 'Al Noor Estates'];

	function buildDummyPool(n) {
		var out = [];
		for (var i = 0; i < n; i++) {
			out.push({
				id: 'dummy-' + i,
				name: pick(DUMMY_NAMES),
				role: pick(DUMMY_ROLES),
				company: pick(DUMMY_COMPANIES),
				portrait: '',
				url: '#',
				dummy: true
			});
		}
		return out;
	}

	var dataPool = buildDummyPool(POOL_MIN);
	var poolCursor = 0;
	function nextProfile() {
		poolCursor = (poolCursor + 1) % dataPool.length;
		return dataPool[poolCursor];
	}

	function loadRealPool() {
		if (typeof FV_SHARED === 'undefined') return;
		fetch(FV_SHARED.root + '/hero-pool')
			.then(function (r) { return r.json(); })
			.then(function (data) {
				if (data && data.is_live && data.selected && data.selected.length) {
					dataPool = data.selected;
				}
			})
			.catch(function () { /* keep dummy pool - homepage must stay alive regardless */ });
	}

	/* ---------------- Stream (incoming/screening) nodes ---------------- */
	var streamNodes = [];

	function makeStreamNode() {
		var el = document.createElement('div');
		el.className = 'fv-node';
		el.innerHTML = '<div class="fv-node-portrait fv-node-silhouette"></div>';
		streamEl.appendChild(el);
		var node = {
			el: el,
			portraitEl: el.querySelector('.fv-node-portrait'),
			progress: 1, // start "finished" so init() staggers everyone
			speed: 0,
			lane: 0,
			willBeSelected: false,
			delay: 0
		};
		resetStreamNode(node, true);
		return node;
	}

	function resetStreamNode(node, initial) {
		node.progress = 0;
		node.speed = rand(0.09, 0.16); // progress units per second - randomized so the loop never feels fixed-length
		node.lane = rand(6, 94); // vertical position, %
		node.scale = rand(0.75, 1.15);
		node.willBeSelected = Math.random() < 0.3;
		node.delay = initial ? rand(0, 6) : rand(0, 1.4);
		node.screenedFired = false;
		node.el.classList.remove('is-screened');
		node.el.style.opacity = '0';
		node.el.style.top = node.lane + '%';
	}

	function initStream() {
		for (var i = 0; i < STREAM_NODE_COUNT; i++) {
			streamNodes.push(makeStreamNode());
		}
	}

	function updateStreamNode(node, dt) {
		if (node.delay > 0) {
			node.delay -= dt;
			return;
		}
		node.progress += node.speed * dt;

		if (node.progress >= 1) {
			if (node.willBeSelected) {
				graduate(node);
			}
			resetStreamNode(node, false);
			return;
		}

		var eased = easeOutQuad(Math.min(node.progress, 1));
		var x = lerp(STREAM_START_X, CENTER_X, eased) * 100;
		var opacity = node.progress < 0.12 ? node.progress / 0.12 : 1;
		if (node.progress > 0.9) opacity *= 1 - (node.progress - 0.9) / 0.1;

		node.el.style.transform = 'translate3d(' + x + 'vw,' + 0 + 'px,0) scale(' + node.scale + ')';
		node.el.style.opacity = String(Math.max(0, opacity));

		if (node.willBeSelected && node.progress > 0.78 && !node.screenedFired) {
			node.screenedFired = true;
			node.el.classList.add('is-screened');
			triggerScan();
			if (window.FVAudio) window.FVAudio.play('screening');
		} else if (!node.willBeSelected && node.progress > 0.55 && node.progress < 0.6 && window.FVAudio) {
			window.FVAudio.play('approach');
		}
	}

	function triggerScan() {
		if (!centerMark) return;
		centerMark.classList.remove('is-active');
		void centerMark.offsetWidth;
		centerMark.classList.add('is-active');
		if (scanLine) {
			scanLine.classList.remove('is-scanning');
			void scanLine.offsetWidth;
			scanLine.classList.add('is-scanning');
		}
	}

	/* ---------------- Output slots (selected + verified) ---------------- */
	var outputSlots = [];

	function buildOutputSlots() {
		outputEl.innerHTML = '';
		outputSlots = [];
		var count = outputSlotCount();
		for (var i = 0; i < count; i++) {
			var a = document.createElement('a');
			a.className = 'fv-output-card';
			a.href = '#';
			a.innerHTML =
				'<span class="fv-output-portrait"></span>' +
				'<span class="fv-output-info">' +
				'<span class="fv-output-name"></span>' +
				'<span class="fv-output-role"></span>' +
				'</span>';
			outputEl.appendChild(a);
			var slot = { el: a, nextAt: rand(1, 6) + i * 0.6 };
			outputSlots.push(slot);
			fillSlot(slot, nextProfile(), false);
		}
	}

	function fillSlot(slot, profile, animate) {
		var el = slot.el;
		if (animate) el.classList.remove('is-visible');
		var apply = function () {
			el.href = profile.url || '#';
			el.querySelector('.fv-output-portrait').style.backgroundImage = profile.portrait ? 'url(' + profile.portrait + ')' : 'none';
			el.querySelector('.fv-output-name').textContent = profile.name;
			el.querySelector('.fv-output-role').textContent = (profile.role || '') + (profile.company ? ' · ' + profile.company : '');
			var nameEl = el.querySelector('.fv-output-name');
			if (!el.querySelector('.fv-output-check')) {
				var check = document.createElement('span');
				check.className = 'fv-output-check';
				check.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#1a73e8"/><path d="M7 12.5L10.2 15.7L17 8.5" stroke="white" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
				nameEl.appendChild(check);
			}
			requestAnimationFrame(function () { el.classList.add('is-visible'); });
		};
		if (animate) { setTimeout(apply, 350); } else { apply(); }
	}

	function graduate(node) {
		var profile = nextProfile();
		// Find the slot least recently updated (simple round robin via nextAt already elapsed).
		var slot = outputSlots.reduce(function (a, b) { return a.nextAt < b.nextAt ? a : b; });
		fillSlot(slot, profile, true);
		slot.nextAt = rand(5, 11);
		if (window.FVAudio) window.FVAudio.play('verified');
		if (liveRegion) liveRegion.textContent = profile.name + ' featured by Featured Voices.';
	}

	function updateOutputIdle(dt) {
		outputSlots.forEach(function (slot) {
			slot.nextAt -= dt;
			if (slot.nextAt <= 0) {
				fillSlot(slot, nextProfile(), true);
				slot.nextAt = rand(6, 13);
				if (window.FVAudio) window.FVAudio.play('exit');
			}
		});
	}

	/* ---------------- Main loop ---------------- */
	var running = true;
	var lastTs = null;

	function tick(ts) {
		if (!running) return;
		if (lastTs === null) lastTs = ts;
		var dt = Math.min((ts - lastTs) / 1000, 0.1);
		lastTs = ts;

		streamNodes.forEach(function (node) { updateStreamNode(node, dt); });
		updateOutputIdle(dt);

		requestAnimationFrame(tick);
	}

	document.addEventListener('visibilitychange', function () {
		running = !document.hidden;
		lastTs = null;
		if (running) requestAnimationFrame(tick);
	});

	window.addEventListener('resize', debounce(function () {
		buildOutputSlots();
	}, 400));

	function debounce(fn, wait) {
		var t;
		return function () {
			clearTimeout(t);
			var args = arguments;
			t = setTimeout(function () { fn.apply(null, args); }, wait);
		};
	}

	loadRealPool();
	initStream();
	buildOutputSlots();
	requestAnimationFrame(tick);
})();
