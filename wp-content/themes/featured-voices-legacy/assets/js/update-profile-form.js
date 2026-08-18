/**
 * Update Profile - single AJAX submission, preserves entered data on error.
 */
(function () {
	'use strict';
	if (typeof FV_SHARED === 'undefined') return;

	var form = document.getElementById('fv-update-profile-form');
	if (!form) return;

	var errorBox = document.getElementById('fv-up-error');
	var confirmation = document.getElementById('fv-up-confirmation');
	var submitBtn = document.getElementById('fv-up-submit');
	var STORAGE_KEY = 'fv_update_profile_draft';

	function restoreDraft() {
		try {
			var saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
			Object.keys(saved).forEach(function (key) {
				var field = form.querySelector('[name="' + key + '"]');
				if (field && field.type !== 'file' && !field.value) field.value = saved[key];
			});
		} catch (e) {}
	}

	form.addEventListener('input', function () {
		var data = {};
		new FormData(form).forEach(function (v, k) { if (!(v instanceof File)) data[k] = v; });
		localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
	});

	function validate() {
		var valid = true;
		form.querySelectorAll('[required]').forEach(function (field) {
			var wrapper = field.closest('.fv-field');
			var ok = field.value.trim() !== '';
			if (field.type === 'email' && ok) ok = /.+@.+\..+/.test(field.value);
			if (wrapper) wrapper.classList.toggle('has-error', !ok);
			if (!ok) valid = false;
		});
		return valid;
	}

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		if (!validate()) return;

		submitBtn.disabled = true;
		submitBtn.textContent = 'Submitting…';
		errorBox.style.display = 'none';

		var xhr = new XMLHttpRequest();
		xhr.open('POST', FV_SHARED.root + '/update-profile');
		xhr.setRequestHeader('X-WP-Nonce', FV_SHARED.nonce);

		xhr.upload.addEventListener('progress', function (evt) {
			if (!evt.lengthComputable) return;
			var pct = Math.round((evt.loaded / evt.total) * 100);
			form.querySelectorAll('.fv-upload-progress').forEach(function (p) {
				p.classList.add('is-active');
				p.querySelector('.fv-upload-progress-bar').style.width = pct + '%';
			});
		});

		xhr.onload = function () {
			submitBtn.disabled = false;
			submitBtn.textContent = 'Submit Update Request';
			var res;
			try { res = JSON.parse(xhr.responseText); } catch (e) { res = {}; }

			if (xhr.status >= 200 && xhr.status < 300 && res.ok) {
				localStorage.removeItem(STORAGE_KEY);
				form.style.display = 'none';
				confirmation.style.display = 'block';
				document.getElementById('fv-up-confirmation-message').textContent = res.message;
				document.getElementById('fv-up-reference').textContent = res.reference;
			} else {
				errorBox.style.display = 'block';
				errorBox.textContent = (res && res.message) ? res.message : 'Something went wrong. Please try again.';
			}
		};
		xhr.onerror = function () {
			submitBtn.disabled = false;
			submitBtn.textContent = 'Submit Update Request';
			errorBox.style.display = 'block';
			errorBox.textContent = 'Network error. Your answers are preserved - please try again.';
		};
		xhr.send(new FormData(form));
	});

	form.querySelectorAll('.fv-upload-field input[type=file]').forEach(function (input) {
		input.addEventListener('change', function () {
			var wrapper = input.closest('.fv-upload-field');
			wrapper.querySelector('.fv-upload-filename').textContent = input.files[0] ? input.files[0].name : '';
			wrapper.classList.toggle('is-filled', input.files.length > 0);
		});
	});

	restoreDraft();
})();
