(function () {
	'use strict';
	var toggle = document.querySelector('.fv-nav-toggle');
	var list = document.getElementById('fv-nav-list');
	if (toggle && list) {
		toggle.addEventListener('click', function () {
			var open = list.classList.toggle('is-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	}
})();
