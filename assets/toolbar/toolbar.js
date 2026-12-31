/* HexaAddOns - accessibility toolbar: the choice stays in the browser (localStorage). */
(function () {
	var KEY = 'hxaTb', html = document.documentElement;
	function load() { try { return JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { return {}; } }
	function save(s) { try { localStorage.setItem(KEY, JSON.stringify(s)); } catch (e) { /* private mode */ } }
	function apply(s) {
		['text', 'contrast', 'links', 'font', 'motion'].forEach(function (k) { html.classList.toggle('hxa-tb-' + k, !!s[k]); });
		html.classList.toggle('hxa-tb-text-2', s.text === 2);
		document.querySelectorAll('[data-hxa-tb]').forEach(function (b) { b.setAttribute('aria-pressed', s[b.dataset.hxaTb] ? 'true' : 'false'); });
	}
	var state = load();
	apply(state);
	function init() {
		apply(state);
		document.querySelectorAll('[data-hxa-tb-root]:not([data-ready])').forEach(function (root) {
			root.dataset.ready = '1';
			var open = root.querySelector('.hxa-tb__open'), panel = root.querySelector('.hxa-tb__panel');
			if (open) {
				open.addEventListener('click', function () { var h = panel.hidden; panel.hidden = !h; open.setAttribute('aria-expanded', h ? 'true' : 'false'); });
				root.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { panel.hidden = true; open.setAttribute('aria-expanded', 'false'); open.focus(); } });
			}
			root.addEventListener('click', function (e) {
				var b = e.target.closest('[data-hxa-tb],[data-hxa-tb-reset]');
				if (!b) { return; }
				if (b.hasAttribute('data-hxa-tb-reset')) { state = {}; } else {
					var k = b.dataset.hxaTb;
					state[k] = k === 'text' ? ((state[k] || 0) + 1) % 3 : !state[k];
				}
				save(state);
				apply(state);
			});
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
