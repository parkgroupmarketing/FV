/**
 * Global chrome behaviour: nav toggle, header solidify-on-scroll, and the
 * shared page-transition veil for internal navigation, so moving between
 * WordPress-rendered documents still feels like one continuous product.
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		if (window.FVXMotion) window.FVXMotion.revealOnLoad();

		var toggle = document.getElementById('fvx-nav-toggle');
		var list = document.getElementById('fvx-nav-list');
		if (toggle && list) {
			toggle.addEventListener('click', function () {
				var open = list.classList.toggle('is-open');
				toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
			list.querySelectorAll('a').forEach(function (a) {
				a.addEventListener('click', function () { list.classList.remove('is-open'); });
			});
		}

		var header = document.getElementById('fvx-header');
		if (header) {
			var onScroll = function () {
				header.classList.toggle('is-solid', window.scrollY > 40);
			};
			onScroll();
			window.addEventListener('scroll', onScroll, { passive: true });
		}

		document.querySelectorAll('a[data-fvx-link]').forEach(function (a) {
			a.addEventListener('click', function (e) {
				var href = a.getAttribute('href');
				if (!href || href.charAt(0) === '#' || a.target === '_blank' || e.metaKey || e.ctrlKey) return;
				e.preventDefault();
				if (window.FVXMotion) window.FVXMotion.pageTransition(href);
				else window.location.href = href;
			});
		});

		document.querySelectorAll('.fvx-btn, .fvx-nav-cta').forEach(function (btn) {
			if (window.FVXMotion) window.FVXMotion.magneticCTA(btn, 0.25);
		});

		document.addEventListener('visibilitychange', function () {
			document.body.classList.toggle('fvx-tab-hidden', document.hidden);
		});
	});
})();
