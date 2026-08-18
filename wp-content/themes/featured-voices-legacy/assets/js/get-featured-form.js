/**
 * Get Featured - polished multi-step AJAX form. No full page refresh at any
 * step, local autosave (and best-effort server autosave once an email is
 * present), per-field upload progress, inline validation that preserves
 * answers if the network fails.
 */
(function () {
	'use strict';
	if (typeof FV_SHARED === 'undefined') return;

	var form = document.getElementById('fv-get-featured-form');
	if (!form) return;

	var steps = Array.prototype.slice.call(form.querySelectorAll('.fv-step'));
	var progress = document.getElementById('fv-gf-progress');
	var backBtn = document.getElementById('fv-gf-back');
	var nextBtn = document.getElementById('fv-gf-next');
	var submitBtn = document.getElementById('fv-gf-submit');
	var confirmation = document.getElementById('fv-gf-confirmation');
	var errorBox = document.getElementById('fv-gf-error');
	var autosaveNote = document.getElementById('fv-gf-autosave-note');
	var current = 0;
	var STORAGE_KEY = 'fv_get_featured_draft';
	var draftToken = localStorage.getItem('fv_draft_token') || ('d' + Date.now().toString(36));
	localStorage.setItem('fv_draft_token', draftToken);

	steps.forEach(function (s, i) {
		var seg = document.createElement('div');
		seg.className = 'fv-progress-seg' + (i === 0 ? ' is-current' : '');
		progress.appendChild(seg);
	});

	function updateProgress() {
		progress.querySelectorAll('.fv-progress-seg').forEach(function (seg, i) {
			seg.classList.toggle('is-done', i < current);
			seg.classList.toggle('is-current', i === current);
		});
		backBtn.style.visibility = current === 0 ? 'hidden' : 'visible';
		nextBtn.style.display = current === steps.length - 1 ? 'none' : 'inline-flex';
		submitBtn.style.display = current === steps.length - 1 ? 'inline-flex' : 'none';
	}

	function showStep(i) {
		steps.forEach(function (s, idx) { s.classList.toggle('is-active', idx === i); });
		current = i;
		updateProgress();
		window.scrollTo({ top: form.offsetTop - 40, behavior: 'smooth' });
	}

	function validateStep(i) {
		var step = steps[i];
		var required = step.querySelectorAll('[required]');
		var valid = true;
		required.forEach(function (field) {
			var wrapper = field.closest('.fv-field') || field.closest('.fv-checkbox-field');
			var ok = field.type === 'checkbox' ? field.checked : field.value.trim() !== '';
			if (field.type === 'email' && ok) ok = /.+@.+\..+/.test(field.value);
			if (wrapper) wrapper.classList.toggle('has-error', !ok);
			if (!ok) valid = false;
		});
		return valid;
	}

	nextBtn.addEventListener('click', function () {
		if (!validateStep(current)) return;
		if (current < steps.length - 1) showStep(current + 1);
	});
	backBtn.addEventListener('click', function () {
		if (current > 0) showStep(current - 1);
	});

	/* ---------------- Local + server autosave ---------------- */
	function serializeForm() {
		var data = {};
		new FormData(form).forEach(function (value, key) {
			if (value instanceof File) return;
			data[key] = data[key] ? [].concat(data[key], value) : value;
		});
		return data;
	}

	function restoreDraft() {
		try {
			var saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
			Object.keys(saved).forEach(function (key) {
				var field = form.querySelector('[name="' + key + '"]');
				if (field && field.type !== 'file') field.value = saved[key];
			});
		} catch (e) { /* ignore corrupted draft */ }
	}

	var autosaveTimer;
	function scheduleAutosave() {
		clearTimeout(autosaveTimer);
		autosaveTimer = setTimeout(function () {
			var data = serializeForm();
			localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
			autosaveNote.textContent = 'Draft saved locally.';

			if (data.email) {
				var body = new URLSearchParams(Object.assign({ draft_token: draftToken }, data));
				fetch(FV_SHARED.root + '/get-featured/autosave', {
					method: 'POST',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: body.toString()
				}).then(function () {
					autosaveNote.textContent = 'Draft saved.';
				}).catch(function () { /* local autosave already succeeded */ });
			}
		}, 900);
	}
	form.addEventListener('input', scheduleAutosave);

	/* ---------------- Uploads with per-field progress ---------------- */
	form.querySelectorAll('.fv-upload-field').forEach(function (wrapper) {
		var input = wrapper.querySelector('input[type=file]');
		input.addEventListener('change', function () {
			var names = Array.prototype.map.call(input.files, function (f) { return f.name; }).join(', ');
			wrapper.querySelector('.fv-upload-filename').textContent = names;
			wrapper.classList.toggle('is-filled', input.files.length > 0);
		});
	});

	/* ---------------- Submit ---------------- */
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		if (!validateStep(current)) return;

		submitBtn.disabled = true;
		submitBtn.textContent = 'Submitting…';
		errorBox.style.display = 'none';

		var formData = new FormData(form);

		var xhr = new XMLHttpRequest();
		xhr.open('POST', FV_SHARED.root + '/get-featured');
		xhr.setRequestHeader('X-WP-Nonce', FV_SHARED.nonce);

		xhr.upload.addEventListener('progress', function (evt) {
			if (!evt.lengthComputable) return;
			var pct = Math.round((evt.loaded / evt.total) * 100);
			form.querySelectorAll('.fv-upload-progress.is-active .fv-upload-progress-bar, .fv-upload-progress .fv-upload-progress-bar').forEach(function (bar) {
				bar.style.width = pct + '%';
			});
		});

		form.querySelectorAll('.fv-upload-progress').forEach(function (p) { p.classList.add('is-active'); });

		xhr.onload = function () {
			submitBtn.disabled = false;
			submitBtn.textContent = 'Submit for Review';
			var res;
			try { res = JSON.parse(xhr.responseText); } catch (e) { res = {}; }

			if (xhr.status >= 200 && xhr.status < 300 && res.ok) {
				localStorage.removeItem(STORAGE_KEY);
				form.style.display = 'none';
				document.getElementById('fv-gf-progress').style.display = 'none';
				confirmation.style.display = 'block';
				document.getElementById('fv-gf-confirmation-message').textContent = res.message;
				document.getElementById('fv-gf-reference').textContent = res.reference;
				if (window.FVAudio) window.FVAudio.play('verified');
			} else {
				errorBox.style.display = 'block';
				errorBox.textContent = (res && res.message) ? res.message : 'Something went wrong. Your answers are saved locally - please try again.';
			}
		};
		xhr.onerror = function () {
			submitBtn.disabled = false;
			submitBtn.textContent = 'Submit for Review';
			errorBox.style.display = 'block';
			errorBox.textContent = 'Network error. Your answers are saved locally - please try again when you are back online.';
		};
		xhr.send(formData);
	});

	restoreDraft();
	updateProgress();
})();
