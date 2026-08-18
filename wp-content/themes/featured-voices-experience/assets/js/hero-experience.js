/**
 * The Featured Voices homepage screening engine.
 *
 * Real choreography, not a CSS orbit: every incoming signal follows an
 * individually-timed multi-waypoint curve toward the editorial core. A
 * small share are screened through into premium output cards; the rest
 * recede. Output cards have independent lifecycles (they are not a
 * permanent static row). Runs as a continuous, non-repeating-looking loop
 * and pauses automatically when the tab is hidden.
 */
(function () {
	'use strict';

	var stage = document.getElementById('fvx-hero-stage');
	if (!stage) return;

	var field = document.getElementById('fvx-hero-field');
	var outputEl = document.getElementById('fvx-hero-output');
	var coreMark = document.getElementById('fvx-core-mark');
	var scanLine = document.getElementById('fvx-core-scan');
	var pulses = stage.querySelectorAll('.fvx-core-pulse');
	var statSignals = document.getElementById('fvx-stat-signals');
	var statSelected = document.getElementById('fvx-stat-selected');
	var liveRegion = document.getElementById('fvx-hero-live');

	var M = window.FVXMotion || {};
	var hasGsap = !!window.gsap;
	var reduceMotion = M.reduceMotion || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	var isMobile = window.innerWidth < 900;

	var SIGNAL_COUNT = reduceMotion ? 6 : (isMobile ? 9 : 16);
	var GRADUATE_CHANCE = 0.24;
	var signalsSeenTotal = 24; // seed the counter so it doesn't start at 0

	function rand(a, b) { return Math.random() * (b - a) + a; }
	function pick(arr) { return arr[Math.floor(Math.random() * arr.length)]; }

	/* ---------------- Placeholder avatar generator ---------------- */
	var PALETTE = [
		['#E4D9C8', '#C7B294'], ['#D9C3AE', '#B08C68'], ['#CBBBA6', '#8C7A63'],
		['#B7A88F', '#6E5C48'], ['#8F8172', '#4A3F35'], ['#6B6053', '#332A22']
	];
	function seedHash(seed) {
		var h = 0; seed = String(seed);
		for (var i = 0; i < seed.length; i++) h = (h * 31 + seed.charCodeAt(i)) % 100000;
		return Math.abs(h);
	}
	function avatarUri(seed, variant) {
		var pal = PALETTE[seedHash(seed) % PALETTE.length];
		var op = variant === 'muted' ? 0.4 : 1;
		var filterDef = variant === 'muted' ? '<filter id="d"><feColorMatrix type="saturate" values="0.12"/></filter>' : '';
		var filterAttr = variant === 'muted' ? 'filter="url(#d)"' : '';
		var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200">' +
			'<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' + pal[0] + '"/><stop offset="1" stop-color="' + pal[1] + '"/></linearGradient>' + filterDef + '</defs>' +
			'<g opacity="' + op + '" ' + filterAttr + '>' +
			'<rect width="200" height="200" fill="url(#g)"/>' +
			'<circle cx="100" cy="82" r="34" fill="#fff" fill-opacity="0.28"/>' +
			'<path d="M40 190c6-46 34-70 60-70s54 24 60 70" fill="#fff" fill-opacity="0.28"/>' +
			'</g></svg>';
		return 'data:image/svg+xml;base64,' + btoa(svg);
	}

	/* ---------------- Data ---------------- */
	// Last-resort fallback only if the live REST call fails outright - real,
	// already-published Featured Voices profiles, never invented names.
	var FALLBACK_REAL_NAMES = [
		{ name: 'Farhan Ali', role: 'Chairman & Founder', company: 'EverNest Real Estate' },
		{ name: 'Tahir Majithia', role: 'Founder', company: 'Prime Capital Real Estate' },
		{ name: 'Faiz Riza', role: 'Vice President, Sales', company: 'DAMAC Properties' },
		{ name: 'Khaldoun A. Shindi', role: 'General Manager', company: 'Real Estate Masters' },
		{ name: 'Vinay Patel', role: 'Co-Founder & COO', company: 'Nestwood Realty' },
		{ name: 'Jodi Thompson', role: 'Recruitment Director', company: 'White & Co.' },
		{ name: 'Muhammad Ather Khawaja', role: 'Founder & CEO', company: 'Footprint Real Estate' },
		{ name: 'Fabio Lombardi', role: 'Director, Global Affiliates', company: 'Betterhomes' }
	];

	var outputPool = [];
	var poolCursor = -1;
	function nextOutputProfile() {
		poolCursor = (poolCursor + 1) % outputPool.length;
		return outputPool[poolCursor];
	}

	function loadPool() {
		if (typeof FVX === 'undefined') return Promise.resolve(FALLBACK_REAL_NAMES);
		var url = FVX.root + '/hero-pool' + (FVX.devMode ? '?preview=1' : '');
		return fetch(url).then(function (r) { return r.json(); }).then(function (data) {
			if (data && data.selected && data.selected.length) {
				return data.selected.map(function (p) {
					return { name: p.name, role: p.role, company: p.company, portrait: p.portrait, url: p.url, preview: !!p.preview };
				});
			}
			return FALLBACK_REAL_NAMES;
		}).catch(function () { return FALLBACK_REAL_NAMES; });
	}

	/* ---------------- Layout geometry ---------------- */
	function centerPoint() {
		var r = stage.getBoundingClientRect();
		return isMobile ? { x: r.width * 0.5, y: r.height * 0.34 } : { x: r.width * 0.47, y: r.height * 0.5 };
	}
	function entryPoint() {
		var r = stage.getBoundingClientRect();
		if (isMobile) {
			return { x: rand(r.width * 0.1, r.width * 0.9), y: -60 };
		}
		return { x: -60, y: rand(r.height * 0.08, r.height * 0.92) };
	}

	/* ---------------- Signal nodes (recycled pool) ---------------- */
	var signals = [];

	function makeSignal() {
		var el = document.createElement('div');
		el.className = 'fvx-signal';
		var img = document.createElement('img');
		img.alt = '';
		img.setAttribute('aria-hidden', 'true');
		el.appendChild(img);
		field.appendChild(el);
		var signal = { el: el, img: img, busy: false };
		spawn(signal, true);
		return signal;
	}

	function spawn(signal, initial) {
		signal.busy = false;
		signal.depth = rand(0.55, 1.25);
		signal.willGraduate = Math.random() < GRADUATE_CHANCE;
		var variant = Math.random() < 0.45 ? 'muted' : 'muted';
		signal.img.src = avatarUri(signal.el.dataset.seed || Math.random(), variant);
		signal.el.dataset.seed = String(Math.random());
		signal.el.classList.remove('is-screened');

		var size = 56 * signal.depth;
		signal.el.style.width = size + 'px';
		signal.el.style.height = size + 'px';
		signal.el.style.zIndex = String(Math.round(signal.depth * 10));

		var start = entryPoint();
		var end = centerPoint();
		var mid1 = isMobile
			? { x: start.x + rand(-40, 40), y: end.y * rand(0.3, 0.6) }
			: { x: start.x + (end.x - start.x) * rand(0.35, 0.5), y: start.y + rand(-90, 90) };
		var mid2 = isMobile
			? { x: end.x + rand(-30, 30), y: end.y * rand(0.7, 0.92) }
			: { x: start.x + (end.x - start.x) * rand(0.72, 0.86), y: start.y + (end.y - start.y) * rand(0.6, 0.9) };

		if (!hasGsap) return;

		var duration = rand(6.5, 11.5);
		var delay = initial ? rand(0, 7) : rand(0, 1.2);

		// A hand-built multi-waypoint curve (no MotionPath/Bezier plugin
		// required): chained segments with easing that decelerates into
		// each waypoint, reading as one continuous converging path.
		gsap.set(signal.el, { x: start.x, y: start.y, opacity: 0, scale: signal.depth * 0.7 });

		signal.timeline = gsap.timeline({ delay: delay, onComplete: function () { onArrive(signal); } });
		signal.timeline.to(signal.el, { opacity: rand(0.3, 0.6), duration: duration * 0.12, ease: 'power1.out' }, 0);
		signal.timeline.to(signal.el, { x: mid1.x, y: mid1.y, scale: signal.depth * 0.85, duration: duration * 0.4, ease: 'sine.inOut' }, 0);
		signal.timeline.to(signal.el, {
			x: mid2.x, y: mid2.y, scale: signal.depth,
			duration: duration * 0.38, ease: 'sine.inOut',
			onStart: function () { if (window.FVXAudio && Math.random() < 0.5) window.FVXAudio.play('incoming'); }
		});
		signal.timeline.to(signal.el, {
			x: end.x, y: end.y, duration: duration * 0.22, ease: 'power2.in',
			onStart: function () { if (window.FVXAudio) window.FVXAudio.play('approach'); }
		});
		signal.timeline.to(signal.el, { opacity: 0, duration: duration * 0.1, ease: 'power1.in' }, '-=' + (duration * 0.08));

		signalsSeenTotal++;
		updateStats();
	}

	function onArrive(signal) {
		if (signal.willGraduate && canGraduate()) {
			graduate(signal);
		}
		spawn(signal, false);
	}

	/* ---------------- Screening core ---------------- */
	function pulseCore() {
		if (!hasGsap) return;
		gsap.fromTo(pulses, { scale: 0.7, opacity: 0.5 }, { scale: 2.4, opacity: 0, duration: 1.1, ease: 'power2.out', stagger: 0.12 });
		gsap.fromTo(scanLine, { opacity: 0, y: -46 }, { opacity: 1, y: 46, duration: 0.85, ease: 'power1.inOut', onComplete: function () { gsap.set(scanLine, { opacity: 0 }); } });
		if (M.profileScreen) M.profileScreen(coreMark);
		if (window.FVXAudio) window.FVXAudio.play('screening');
	}

	/* ---------------- Output slots ---------------- */
	var slots = [];
	var activeCount = 0;
	var MAX_CONCURRENT = isMobile ? 3 : 5;

	function buildSlots() {
		outputEl.innerHTML = '';
		slots = [];
		activeCount = 0;
		var count = isMobile ? 3 : Math.min(5, Math.max(3, Math.round(window.innerHeight / 220)));
		for (var i = 0; i < count; i++) {
			var a = document.createElement('a');
			a.className = 'fvx-output-card';
			a.href = '#';
			a.innerHTML = '<span class="fvx-output-portrait"><img alt="" /></span>' +
				'<span><span class="fvx-output-name"></span><br/><span class="fvx-output-role"></span></span>';
			outputEl.appendChild(a);
			slots.push({ el: a, filled: false, dwell: 0 });
		}
	}

	function canGraduate() {
		return activeCount < MAX_CONCURRENT;
	}

	function graduate(signal) {
		signal.el.classList.add('is-screened');
		pulseCore();

		var slot = slots.find(function (s) { return !s.filled; }) || slots[0];
		var profile = nextOutputProfile();

		setTimeout(function () {
			fillSlot(slot, profile);
		}, 420);
	}

	function fillSlot(slot, profile) {
		if (slot.filled && hasGsap) {
			gsap.to(slot.el, { opacity: 0, y: -8, duration: 0.35, onComplete: apply });
		} else {
			apply();
		}
		function apply() {
			slot.el.href = profile.url || '#';
			slot.el.querySelector('img').src = profile.portrait || avatarUri(profile.name, 'rich');
			slot.el.querySelector('.fvx-output-name').innerHTML = escapeHtml(profile.name) + (profile.preview ? ' <span style="color:#B3272D;font-size:9px;letter-spacing:.08em;">PREVIEW</span>' : '');
			slot.el.querySelector('.fvx-output-role').textContent = (profile.role || '') + (profile.company ? ' · ' + profile.company : '');
			slot.dwell = rand(9, 17);
			if (!slot.filled) { slot.filled = true; activeCount++; updateStats(); }
			if (M.profileVerify) M.profileVerify(slot.el);
			if (window.FVXAudio) window.FVXAudio.play('verified');
			if (liveRegion) liveRegion.textContent = profile.name + ' featured by Featured Voices.';
		}
	}

	function emptySlot(slot) {
		if (!hasGsap) { slot.filled = false; activeCount--; updateStats(); return; }
		gsap.to(slot.el, {
			opacity: 0, y: 10, duration: 0.5, ease: 'power1.in', onComplete: function () {
				slot.filled = false; activeCount--; updateStats();
			}
		});
		if (window.FVXAudio) window.FVXAudio.play('selected');
	}

	function escapeHtml(s) {
		return String(s || '').replace(/[&<>"']/g, function (m) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]; });
	}

	function updateStats() {
		activeCount = Math.max(0, activeCount);
		if (statSignals) statSignals.textContent = signalsSeenTotal;
		if (statSelected) statSelected.textContent = String(activeCount).padStart(2, '0');
	}

	/* ---------------- Main tick: handles output slot dwell timers ---------------- */
	var lastTs = null;
	var running = true;
	function tick(ts) {
		if (!running) return;
		if (lastTs === null) lastTs = ts;
		var dt = Math.min((ts - lastTs) / 1000, 0.25);
		lastTs = ts;

		slots.forEach(function (slot) {
			if (!slot.filled) return;
			slot.dwell -= dt;
			if (slot.dwell <= 0) emptySlot(slot);
		});

		requestAnimationFrame(tick);
	}

	document.addEventListener('visibilitychange', function () {
		running = !document.hidden;
		lastTs = null;
		if (running) requestAnimationFrame(tick);
		if (hasGsap) {
			if (document.hidden) gsap.globalTimeline.pause();
			else gsap.globalTimeline.resume();
		}
	});

	window.addEventListener('resize', debounce(function () {
		isMobile = window.innerWidth < 900;
		buildSlots();
	}, 400));

	function debounce(fn, wait) {
		var t;
		return function () { clearTimeout(t); var a = arguments; t = setTimeout(function () { fn.apply(null, a); }, wait); };
	}

	/* ---------------- Boot ---------------- */
	loadPool().then(function (pool) {
		outputPool = pool;
		buildSlots();
		for (var i = 0; i < SIGNAL_COUNT; i++) signals.push(makeSignal());

		if (hasGsap) {
			gsap.to(coreMark, { scale: 1.045, duration: 4.2, repeat: -1, yoyo: true, ease: 'sine.inOut' });
		}

		requestAnimationFrame(tick);

		// Seed one immediate graduation so the output side never looks empty
		// while the visitor is still reading the page for the first time.
		setTimeout(function () {
			if (activeCount === 0 && slots.length) fillSlot(slots[0], nextOutputProfile());
		}, 1600);
	});
})();
