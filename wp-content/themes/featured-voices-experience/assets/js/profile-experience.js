/**
 * Profile page choreography: portrait reveal, headline text reveal, and
 * scroll-triggered section reveals so the page feels interactive rather
 * than like a static blog post.
 */
(function () {
	'use strict';
	var M = window.FVXMotion;
	if (!M) return;

	document.addEventListener('DOMContentLoaded', function () {
		var portrait = document.querySelector('[data-fvx-portrait] img');
		if (portrait && M.portraitReveal) M.portraitReveal(portrait);

		document.querySelectorAll('[data-fvx-reveal]').forEach(function (el, i) {
			if (M.textReveal) M.textReveal(el, { delay: 0.15 + i * 0.08 });
		});

		if (M.hasGsap && window.ScrollTrigger) {
			document.querySelectorAll('[data-fvx-reveal-scroll]').forEach(function (el) {
				gsap.fromTo(el, { opacity: 0, y: 26 }, {
					opacity: 1, y: 0, duration: M.reduceMotion ? 0.2 : 0.8, ease: 'power2.out',
					scrollTrigger: { trigger: el, start: 'top 88%' }
				});
			});
		}
	});
})();
