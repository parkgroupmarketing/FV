(function () {
	'use strict';

	if (typeof FV_ADMIN === 'undefined') return;

	function api(path, options) {
		options = options || {};
		var headers = Object.assign({ 'X-WP-Nonce': FV_ADMIN.nonce }, options.headers || {});
		var opts = Object.assign({}, options, { headers: headers, credentials: 'same-origin' });
		if (opts.body && typeof opts.body !== 'string' && !(opts.body instanceof FormData)) {
			opts.body = JSON.stringify(opts.body);
			headers['Content-Type'] = 'application/json';
		}
		return fetch(FV_ADMIN.root + path, opts).then(function (r) {
			return r.json().then(function (data) {
				if (!r.ok) { throw (data && data.message) ? data : { message: 'Request failed' }; }
				return data;
			});
		});
	}

	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		attrs = attrs || {};
		Object.keys(attrs).forEach(function (k) {
			if (k === 'html') node.innerHTML = attrs[k];
			else if (k.indexOf('on') === 0) node.addEventListener(k.slice(2).toLowerCase(), attrs[k]);
			else node.setAttribute(k, attrs[k]);
		});
		(children || []).forEach(function (c) {
			if (typeof c === 'string') node.appendChild(document.createTextNode(c));
			else if (c) node.appendChild(c);
		});
		return node;
	}

	function badge(status) {
		return '<span class="fv-badge fv-badge-' + status + '">' + status.replace(/_/g, ' ') + '</span>';
	}

	function riskClass(risk) {
		return 'fv-risk-' + (risk || 'medium');
	}

	function qs(name) {
		var params = new URLSearchParams(window.location.search);
		return params.get(name);
	}

	/* ---------------- Dashboard ---------------- */
	function renderDashboard(mount) {
		Promise.all([
			api('/submissions'),
			api('/profile-updates')
		]).then(function (results) {
			var submissions = results[0], updates = results[1];
			var counts = {
				new: submissions.filter(function (s) { return s.status === 'new'; }).length,
				ai_processing: submissions.filter(function (s) { return s.status === 'ai_processing'; }).length,
				needs_review: submissions.filter(function (s) { return s.status === 'needs_review'; }).length,
				ready: submissions.filter(function (s) { return ['needs_review', 'ready_for_approval'].indexOf(s.status) !== -1; }).length,
				published: submissions.filter(function (s) { return s.status === 'published'; }).length,
				updates_pending: updates.filter(function (u) { return u.status !== 'approved' && u.status !== 'rejected'; }).length
			};

			mount.innerHTML =
				'<div class="fv-grid">' +
				card('New Submissions', counts.new, 'Profiles waiting for AI processing', 'admin.php?page=fv-submissions') +
				card('AI Processing', counts.ai_processing, 'Jobs currently running or failed', 'admin.php?page=fv-ai-processing') +
				card('Needs Review', counts.needs_review, 'Missing information, conflicts or verification flags', 'admin.php?page=fv-submissions') +
				card('Ready for Approval', counts.ready, 'Complete packages waiting for a final decision', 'admin.php?page=fv-final-approval') +
				card('Profile Updates', counts.updates_pending, 'Requested changes to existing public profiles', 'admin.php?page=fv-profile-updates') +
				card('Published (total)', counts.published, 'Live Featured Voices profiles', 'edit.php?post_type=fv_person') +
				'</div>' +
				'<div class="fv-panel"><h2>Recent submissions</h2>' + submissionsTable(submissions.slice(0, 8)) + '</div>';
		}).catch(renderError(mount));
	}

	function card(title, num, desc, href) {
		return '<div class="fv-card"><a href="' + FV_ADMIN.adminUrl + href + '"><h3>' + title + '</h3><div class="fv-num">' + num + '</div><p>' + desc + '</p></a></div>';
	}

	function submissionsTable(items) {
		if (!items.length) return '<p class="fv-empty">No submissions yet.</p>';
		var rows = items.map(function (s) {
			return '<tr>' +
				'<td>' + escapeHtml(s.full_name || '(no name)') + '<br/><small>' + escapeHtml(s.reference || '') + '</small></td>' +
				'<td>' + escapeHtml(s.title || '') + '</td>' +
				'<td>' + escapeHtml(s.company || '') + '</td>' +
				'<td>' + badge(s.status) + '</td>' +
				'<td>' + (s.completeness != null ? s.completeness + '%' : '—') + '</td>' +
				'<td class="' + riskClass(s.risk) + '">' + (s.risk || '—') + '</td>' +
				'<td><a href="' + FV_ADMIN.adminUrl + 'admin.php?page=fv-final-approval&id=' + s.id + '">Review</a></td>' +
				'</tr>';
		}).join('');
		return '<table class="fv-table"><thead><tr><th>Name</th><th>Title</th><th>Company</th><th>Status</th><th>Completeness</th><th>Risk</th><th></th></tr></thead><tbody>' + rows + '</tbody></table>';
	}

	function escapeHtml(str) {
		return (str || '').toString().replace(/[&<>"']/g, function (m) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
		});
	}

	function renderError(mount) {
		return function (err) {
			mount.innerHTML = '<div class="notice notice-error"><p>' + escapeHtml(err && err.message ? err.message : 'Something went wrong.') + '</p></div>';
		};
	}

	/* ---------------- Submissions list ---------------- */
	function renderSubmissions(mount) {
		api('/submissions').then(function (items) {
			mount.innerHTML = '<div class="fv-panel">' + submissionsTable(items) + '</div>';
		}).catch(renderError(mount));
	}

	/* ---------------- AI Processing ---------------- */
	function renderAiProcessing(mount) {
		api('/submissions').then(function (items) {
			var active = items.filter(function (s) { return ['new', 'ai_processing', 'needs_review'].indexOf(s.status) !== -1; });
			mount.innerHTML = '<div class="fv-panel"><p>Submissions currently in the AI pipeline. Use Final Approval to review the generated package, or reprocess below.</p>' + submissionsTable(active) + '</div>';
			mount.querySelectorAll('a[href*="fv-final-approval"]').forEach(function (a) {
				var id = new URLSearchParams(a.href.split('?')[1]).get('id');
				var btn = el('button', { class: 'button', style: 'margin-left:8px;', onClick: function (e) {
					e.preventDefault();
					btn.textContent = 'Reprocessing…';
					api('/ai/reprocess/' + id, { method: 'POST' }).then(function () {
						renderAiProcessing(mount);
					}).catch(function (err) { alert(err.message || 'Failed'); });
				} }, ['Reprocess']);
				a.parentNode.appendChild(btn);
			});
		}).catch(renderError(mount));
	}

	/* ---------------- Final Approval ---------------- */
	function renderFinalApproval(mount) {
		var id = qs('id');
		api('/submissions').then(function (items) {
			if (!id) {
				var reviewable = items.filter(function (s) { return ['needs_review', 'ready_for_approval'].indexOf(s.status) !== -1; });
				mount.innerHTML = '<div class="fv-panel"><h2>Queue</h2>' + submissionsTable(reviewable.length ? reviewable : items) + '</div>';
				return;
			}
			api('/submissions/' + id).then(function (submission) {
				renderApprovalDetail(mount, submission);
			});
		}).catch(renderError(mount));
	}

	function renderApprovalDetail(mount, s) {
		var pkg = s.ai_result || {};
		var answers = s.answers || {};
		var quotes = (pkg.quotes || []).map(function (q) { return '<div class="fv-quote">"' + escapeHtml(q) + '"</div>'; }).join('');
		var achievements = (pkg.key_achievements || []).map(function (a) { return '<li>' + escapeHtml(a) + '</li>'; }).join('');
		var timeline = (pkg.career_timeline || []).map(function (t) { return '<li>' + escapeHtml(t) + '</li>'; }).join('');
		var headlineOptions = (pkg.headline_options || []).map(function (h) { return '<li>' + escapeHtml(h) + '</li>'; }).join('');
		var missing = (pkg.missing_items || []).map(function (m) { return '<span class="fv-tag">' + escapeHtml(m) + '</span>'; }).join('');
		var dupes = (pkg.duplicate_candidates || []).map(function (d) { return '<span class="fv-tag">' + escapeHtml(d.title) + ' (' + d.match + '%)</span>'; }).join('');

		mount.innerHTML =
			'<p><a href="' + FV_ADMIN.adminUrl + 'admin.php?page=fv-final-approval">&larr; Back to queue</a></p>' +
			'<div class="fv-approval-layout">' +
			'<div>' +
			'<div class="fv-panel">' +
			'<h2>' + escapeHtml(answers.full_name || s.full_name) + ' ' + badge(s.status) + '</h2>' +
			'<p>' + escapeHtml(answers.title || '') + (answers.company ? ' at ' + escapeHtml(answers.company) : '') + '</p>' +
			'<div class="fv-field-label">Recommended Headline</div><p>' + escapeHtml(pkg.recommended_headline || '') + '</p>' +
			'<div class="fv-field-label">Alternative Headlines</div><ul>' + headlineOptions + '</ul>' +
			'<div class="fv-field-label">Profile Summary</div><p>' + escapeHtml(pkg.profile_summary || '') + '</p>' +
			'<div class="fv-field-label">Long-form Article</div><div>' + (pkg.article_body || '').split('\n\n').map(function (p) { return '<p>' + escapeHtml(p) + '</p>'; }).join('') + '</div>' +
			'<div class="fv-field-label">Key Achievements</div><ul>' + achievements + '</ul>' +
			'<div class="fv-field-label">Career Timeline</div><ul>' + timeline + '</ul>' +
			'<div class="fv-field-label">Quotes</div>' + quotes +
			'<div class="fv-field-label">Social Captions</div><p><strong>IG:</strong> ' + escapeHtml(pkg.instagram_caption || '') + '</p><p><strong>LinkedIn:</strong> ' + escapeHtml(pkg.linkedin_caption || '') + '</p>' +
			'<div class="fv-field-label">SEO</div><p>' + escapeHtml(pkg.seo_title || '') + ' — ' + escapeHtml(pkg.seo_description || '') + '</p>' +
			'</div>' +
			'</div>' +
			'<div>' +
			'<div class="fv-panel">' +
			'<h3>Quality Control</h3>' +
			'<p>Completeness: <strong>' + (pkg.completeness_score != null ? pkg.completeness_score + '%' : '—') + '</strong></p>' +
			'<p>Editorial strength: <strong>' + escapeHtml(pkg.editorial_strength || '—') + '</strong></p>' +
			'<p>Verification risk: <strong class="' + riskClass(pkg.verification_risk) + '">' + escapeHtml(pkg.verification_risk || '—') + '</strong></p>' +
			'<p>Missing items:</p><p>' + (missing || '<em>None</em>') + '</p>' +
			'<p>Possible duplicates:</p><p>' + (dupes || '<em>None found</em>') + '</p>' +
			'<p><small>Generated by: ' + escapeHtml(pkg.provider_label || pkg.provider || 'unknown') + '</small></p>' +
			'</div>' +
			'<div class="fv-panel" id="fv-approval-actions">' +
			'<h3>Decision</h3>' +
			'<div class="fv-btn-row">' +
			'<a class="button" target="_blank" href="' + (s.person_id ? FV_ADMIN.adminUrl + 'post.php?post=' + s.person_id + '&action=edit' : '#') + '">Preview / Edit</a>' +
			'<button class="button" id="fv-btn-revise">Request AI Revision</button>' +
			'<button class="button" id="fv-btn-approve">Approve</button>' +
			'<button class="button button-primary" id="fv-btn-publish">Approve &amp; Publish</button>' +
			'<button class="button" id="fv-btn-schedule">Schedule</button>' +
			'<button class="button" id="fv-btn-reject" style="color:#b32d2e;">Reject</button>' +
			'</div>' +
			'</div>' +
			'</div>' +
			'</div>';

		document.getElementById('fv-btn-revise').addEventListener('click', function () {
			var notes = prompt('Notes for the AI revision (what should change)?') || '';
			api('/approval/' + s.id + '/request-revision', { method: 'POST', body: { notes: notes } }).then(function () {
				renderFinalApproval(mount);
			}).catch(function (err) { alert(err.message); });
		});
		document.getElementById('fv-btn-approve').addEventListener('click', function () {
			api('/approval/' + s.id + '/approve', { method: 'POST' }).then(function () { renderFinalApproval(mount); }).catch(function (err) { alert(err.message); });
		});
		document.getElementById('fv-btn-publish').addEventListener('click', function () {
			if (!confirm('Publish this profile and article live on Featured Voices?')) return;
			api('/approval/' + s.id + '/approve-publish', { method: 'POST', body: { overrides: { homepage_eligible: true } } }).then(function (res) {
				alert('Published! Live URL: ' + (res.person_url || ''));
				renderFinalApproval(mount);
			}).catch(function (err) { alert(err.message); });
		});
		document.getElementById('fv-btn-schedule').addEventListener('click', function () {
			var when = prompt('Schedule publish date/time (YYYY-MM-DD HH:MM, server time)?');
			if (!when) return;
			var ts = Math.floor(new Date(when).getTime() / 1000);
			if (!ts) { alert('Could not parse that date.'); return; }
			api('/approval/' + s.id + '/schedule', { method: 'POST', body: { timestamp: ts } }).then(function () { renderFinalApproval(mount); }).catch(function (err) { alert(err.message); });
		});
		document.getElementById('fv-btn-reject').addEventListener('click', function () {
			var reason = prompt('Reason for rejection?') || '';
			api('/approval/' + s.id + '/reject', { method: 'POST', body: { reason: reason } }).then(function () { renderFinalApproval(mount); }).catch(function (err) { alert(err.message); });
		});
	}

	/* ---------------- Profile Updates ---------------- */
	function renderProfileUpdates(mount) {
		api('/profile-updates').then(function (items) {
			if (!items.length) {
				mount.innerHTML = '<p class="fv-empty">No profile update requests yet.</p>';
				return;
			}
			var rows = items.map(function (u) {
				var diffRows = Object.keys(u.diff || {}).map(function (k) {
					var d = u.diff[k];
					return '<li><strong>' + escapeHtml(k) + ':</strong> "' + escapeHtml(d.current) + '" &rarr; "' + escapeHtml(d.proposed) + '" ' + (d.has_evidence ? '' : '<span class="fv-risk-high">(no evidence)</span>') + '</li>';
				}).join('');
				return '<div class="fv-panel">' +
					'<h3>' + escapeHtml(u.person_name || 'Unmatched profile') + ' ' + badge(u.status) + '</h3>' +
					'<p><small>' + escapeHtml(u.reference) + '</small></p>' +
					'<ul>' + (diffRows || '<li><em>No structured diff detected.</em></li>') + '</ul>' +
					(u.status !== 'approved' && u.status !== 'rejected' ? '<div class="fv-btn-row"><button class="button button-primary" data-approve="' + u.id + '">Approve</button><button class="button" data-reject="' + u.id + '">Reject</button></div>' : '') +
					'</div>';
			}).join('');
			mount.innerHTML = rows;
			mount.querySelectorAll('[data-approve]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					api('/profile-updates/' + btn.dataset.approve + '/approve', { method: 'POST' }).then(function () { renderProfileUpdates(mount); }).catch(function (err) { alert(err.message); });
				});
			});
			mount.querySelectorAll('[data-reject]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					api('/profile-updates/' + btn.dataset.reject + '/reject', { method: 'POST' }).then(function () { renderProfileUpdates(mount); }).catch(function (err) { alert(err.message); });
				});
			});
		}).catch(renderError(mount));
	}

	/* ---------------- Audit Log ---------------- */
	function renderAuditLog(mount) {
		mount.innerHTML = '<p class="fv-empty">Audit log viewer uses the WordPress database directly. See Settings for a raw export, or query the <code>wp_fv_audit_log</code> table.</p>';
	}

	/* ---------------- Settings ---------------- */
	function renderSettings(mount) {
		api('/ai/settings').then(function (settings) {
			var prompts = settings.prompts || {};
			var promptFields = Object.keys(prompts).map(function (key) {
				return '<div class="fv-field-label">' + escapeHtml(key) + '</div><textarea class="fv-textarea" rows="3" data-prompt="' + escapeHtml(key) + '">' + escapeHtml(prompts[key]) + '</textarea>';
			}).join('');

			mount.innerHTML = '<div class="fv-panel">' +
				'<h2>AI Provider</h2>' +
				'<p>Current provider: <strong>' + escapeHtml(settings.provider) + '</strong> (' + (settings.has_key ? 'API key configured' : 'no API key - offline rules engine will be used') + ')</p>' +
				'<label>Provider: <select id="fv-provider"><option value="mock"' + (settings.provider === 'mock' ? ' selected' : '') + '>Offline rules engine (default, no invented facts)</option><option value="openai"' + (settings.provider === 'openai' ? ' selected' : '') + '>OpenAI (requires API key)</option></select></label><br/><br/>' +
				'<label>API Key (server-side only, never exposed to the browser): <input type="password" id="fv-api-key" class="fv-input" placeholder="sk-..." /></label>' +
				'</div>' +
				'<div class="fv-panel"><h2>Editorial Prompts</h2><p>Edit the Featured Voices editorial voice without code changes.</p>' + promptFields + '<div class="fv-btn-row"><button class="button button-primary" id="fv-save-settings">Save Settings</button></div></div>';

			document.getElementById('fv-save-settings').addEventListener('click', function () {
				var promptsOut = {};
				mount.querySelectorAll('[data-prompt]').forEach(function (t) { promptsOut[t.dataset.prompt] = t.value; });
				var body = { provider: document.getElementById('fv-provider').value, prompts: promptsOut };
				var key = document.getElementById('fv-api-key').value;
				if (key) body.api_key = key;
				api('/ai/settings', { method: 'POST', body: body }).then(function () {
					alert('Saved.');
				}).catch(function (err) { alert(err.message); });
			});
		}).catch(renderError(mount));
	}

	/* ---------------- Router ---------------- */
	document.addEventListener('DOMContentLoaded', function () {
		var routes = {
			'fv-app-dashboard': renderDashboard,
			'fv-app-submissions': renderSubmissions,
			'fv-app-final-approval': renderFinalApproval,
			'fv-app-profile-updates': renderProfileUpdates,
			'fv-app-ai-processing': renderAiProcessing,
			'fv-app-audit-log': renderAuditLog,
			'fv-app-automation': function (mount) { mount.innerHTML = '<p class="fv-empty">Homepage pool size and AI settings live under Settings. Cron-based scheduling runs via WP-Cron.</p>'; },
			'fv-app-settings': renderSettings
		};
		Object.keys(routes).forEach(function (id) {
			var mount = document.getElementById(id);
			if (mount) routes[id](mount);
		});
	});
})();
