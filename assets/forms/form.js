/* HexaAddOns - contact form: send without reloading, show errors next to fields. */
(function () {
	'use strict';
	var start = Date.now();
	// Note: the form has an input named "action" (admin-post), so form.action is that input, not the URL.
	function init(form) {
		var elapsed = form.querySelector('input[name="hxa_e"]');
		var status = form.querySelector('.hxa-form__status');
		var button = form.querySelector('[type=submit]');
		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			if (elapsed) { elapsed.value = String(Date.now() - start); }
			form.querySelectorAll('[data-invalid]').forEach(function (el) { el.removeAttribute('data-invalid'); });
			form.querySelectorAll('.hxa-form__error').forEach(function (el) { el.remove(); });
			status.textContent = '';
			status.removeAttribute('data-state');
			button.disabled = true;
			var data = new FormData(form);
			data.append('hxa_ajax', '1');
			fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-HXA-Form': '1' } })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					button.disabled = false;
					if (res && res.ok) {
						if (res.redirect) { window.location.href = res.redirect; return; }
						status.setAttribute('data-state', 'ok');
						status.textContent = res.message;
						form.reset();
						form.parentNode.classList.add('hxa-form--sent');
						form.dispatchEvent(new CustomEvent('hxa:form-sent'));
						return;
					}
					status.setAttribute('data-state', 'error');
					status.textContent = (res && res.message) || '';
					var first = null;
					Object.keys((res && res.errors) || {}).forEach(function (name) {
						// Pages saved by older versions have no data-hxa-field.
						var wrap = form.querySelector('[data-hxa-field="' + name + '"]');
						var input = name === 'consent' ? form.querySelector('[name="hxa_consent"]') : wrap ? wrap.querySelector('input,select,textarea') : form.querySelector('[name="hxa_f[' + name + ']"]');
						if (!input) { return; }
						wrap = wrap || input.closest('.hxa-form__field');
						var msg = document.createElement('span');
						msg.className = 'hxa-form__error';
						msg.id = input.id + '-error';
						msg.textContent = res.errors[name];
						wrap.setAttribute('data-invalid', '');
						wrap.appendChild(msg);
						input.setAttribute('aria-invalid', 'true');
						input.setAttribute('aria-describedby', msg.id);
						first = first || input;
					});
					if (first) {
						form.dispatchEvent(new CustomEvent('hxa:form-invalid', { detail: first }));
						first.focus();
					}
				})
				.catch(function () {
					button.disabled = false;
					status.setAttribute('data-state', 'error');
					status.textContent = form.getAttribute('data-hxa-error') || 'Error';
				});
		});
	}
	function boot() { document.querySelectorAll('form[data-hxa-form]').forEach(init); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
