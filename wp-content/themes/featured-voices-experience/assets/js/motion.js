/**
 * FVXMotion - the shared, reusable Featured Voices motion system.
 *
 * Every screen (homepage engine, People directory, profile page, page
 * navigation) calls into these named primitives rather than scattering
 * one-off CSS transitions/GSAP calls across template-specific files.
 */
(function (global) {
	'use strict';

	var hasGsap = typeof window.gsap !== 'undefined';
	if (hasGsap && window.ScrollTrigger) {
		gsap.registerPlugin(ScrollTrigger);
	}
	if (hasGsap && window.Flip) {
		gsap.registerPlugin(Flip);
	}

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function tween(target, vars) {
		if (!hasGsap) return;
		if (reduceMotion) {
			vars = Object.assign({}, vars, { duration: Math.min(vars.duration || 0.3, 0.15) });
		}
		return gsap.to(target, vars);
	}

	/* ---------------- Text reveal ---------------- */
	function splitWords(el) {
		if (el.dataset.fvxSplit) return el.querySelectorAll('.fvx-word');
		var text = el.textContent;
		el.innerHTML = '';
		text.split(/(\s+)/).forEach(function (chunk) {
			if (/^\s+$/.test(chunk)) {
				el.appendChild(document.createTextNode(chunk));
			} else if (chunk.length) {
				var span = document.createElement('span');
				span.className = 'fvx-word';
				span.style.display = 'inline-block';
				span.style.willChange = 'transform, opacity';
				span.textContent = chunk;
				el.appendChild(span);
			}
		});
		el.dataset.fvxSplit = '1';
		return el.querySelectorAll('.fvx-word');
	}

	function textReveal(el, opts) {
		opts = opts || {};
		if (!el) return;
		var words = splitWords(el);
		if (!hasGsap) { el.style.opacity = 1; return; }
		gsap.set(words, { yPercent: 110, opacity: 0 });
		gsap.to(words, {
			yPercent: 0,
			opacity: 1,
			duration: reduceMotion ? 0.2 : 0.9,
			ease: 'expo.out',
			stagger: reduceMotion ? 0 : 0.035,
			delay: opts.delay || 0
		});
	}

	/* ---------------- Portrait reveal ---------------- */
	function portraitReveal(el, opts) {
		opts = opts || {};
		if (!el || !hasGsap) return;
		gsap.fromTo(el,
			{ clipPath: 'inset(100% 0% 0% 0%)', scale: 1.08 },
			{ clipPath: 'inset(0% 0% 0% 0%)', scale: 1, duration: reduceMotion ? 0.2 : 1.1, ease: 'expo.out', delay: opts.delay || 0 }
		);
	}

	/* ---------------- Hero node lifecycle ---------------- */
	function profileEnter(el, opts) {
		opts = opts || {};
		if (!hasGsap) return gsap === undefined ? null : null;
		return gsap.fromTo(el, { opacity: 0, scale: opts.scale ? opts.scale * 0.7 : 0.7 }, { opacity: opts.opacity || 0.55, scale: opts.scale || 1, duration: 0.6, ease: 'power2.out' });
	}
	function profileScreen(el) {
		if (!hasGsap) return;
		var tl = gsap.timeline();
		tl.to(el, { scale: 1.08, duration: 0.22, ease: 'power2.out' });
		tl.to(el, { scale: 1, duration: 0.3, ease: 'power2.inOut' });
		return tl;
	}
	function profileVerify(el) {
		if (!hasGsap) return;
		return gsap.fromTo(el,
			{ opacity: 0, scale: 0.85, y: 14 },
			{ opacity: 1, scale: 1, y: 0, duration: 0.75, ease: 'back.out(1.6)' }
		);
	}
	function profileExit(el, opts) {
		opts = opts || {};
		if (!hasGsap) return;
		return gsap.to(el, { opacity: 0, scale: opts.scale || 0.9, duration: 0.5, ease: 'power1.in' });
	}

	/* ---------------- FLIP-based filter transitions ---------------- */
	function filterTransition(items, applyDomChanges) {
		if (!hasGsap || !window.Flip) {
			applyDomChanges();
			return;
		}
		var state = Flip.getState(items);
		applyDomChanges();
		Flip.from(state, {
			duration: reduceMotion ? 0.2 : 0.7,
			ease: 'power3.inOut',
			stagger: reduceMotion ? 0 : 0.02,
			absolute: true,
			onEnter: function (elements) {
				return gsap.fromTo(elements, { opacity: 0, scale: 0.92, y: 16 }, { opacity: 1, scale: 1, y: 0, duration: 0.5, ease: 'power2.out', stagger: 0.03 });
			},
			onLeave: function (elements) {
				return gsap.to(elements, { opacity: 0, scale: 0.92, y: -10, duration: 0.35, ease: 'power1.in' });
			}
		});
	}

	/* ---------------- Magnetic CTA ---------------- */
	function magneticCTA(el, strength) {
		if (!el || reduceMotion) return;
		strength = strength || 0.35;
		var bounds;
		el.addEventListener('mouseenter', function () { bounds = el.getBoundingClientRect(); });
		el.addEventListener('mousemove', function (e) {
			if (!bounds) bounds = el.getBoundingClientRect();
			var x = (e.clientX - bounds.left - bounds.width / 2) * strength;
			var y = (e.clientY - bounds.top - bounds.height / 2) * strength;
			tween(el, { x: x, y: y, duration: 0.4, ease: 'power2.out' });
		});
		el.addEventListener('mouseleave', function () {
			tween(el, { x: 0, y: 0, duration: 0.5, ease: 'elastic.out(1, 0.4)' });
		});
	}

	/* ---------------- Page transition veil ----------------
	 * The veil lives permanently off-screen (translateY(100%) via CSS with
	 * no JS required) and is only ever animated UP-and-over when the
	 * visitor actively navigates. It must never be the thing responsible
	 * for hiding the page on a fresh load - if GSAP fails to load or this
	 * script errors for any reason, the page must still be fully visible.
	 * A safety timeout also force-navigates if the tween ever stalls.
	 */
	function pageTransition(href) {
		var veil = document.getElementById('fvx-transition-veil');
		if (!hasGsap || !veil) {
			window.location.href = href;
			return;
		}
		var navigated = false;
		var go = function () {
			if (navigated) return;
			navigated = true;
			window.location.href = href;
		};
		gsap.set(veil, { display: 'block', yPercent: 100 });
		gsap.to(veil, {
			yPercent: 0,
			duration: reduceMotion ? 0.15 : 0.5,
			ease: 'power3.inOut',
			onComplete: go
		});
		setTimeout(go, 900); // safety net: never let a stalled tween block navigation
	}

	function revealOnLoad() {
		// Intentionally a no-op: the veil starts off-screen via CSS alone,
		// so there is nothing to "reveal" on load and nothing that can get
		// stuck covering the page before any JS has run.
	}

	global.FVXMotion = {
		hasGsap: hasGsap,
		reduceMotion: reduceMotion,
		textReveal: textReveal,
		portraitReveal: portraitReveal,
		profileEnter: profileEnter,
		profileScreen: profileScreen,
		profileVerify: profileVerify,
		profileExit: profileExit,
		filterTransition: filterTransition,
		magneticCTA: magneticCTA,
		pageTransition: pageTransition,
		revealOnLoad: revealOnLoad
	};
})(window);
