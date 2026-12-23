/* HexaAddOns - copy an element to another site (HexaBuilder editor).
 * Uses HexaBuilder's own copy and paste (Ctrl+C / Ctrl+V and its clipboard in localStorage). */
(function () {
	'use strict';
	var T = window.hxaTransfer, S = T.strings, CLIP = 'hexa_clipboard';
	var config = JSON.parse(document.getElementById('hxb-config').textContent);
	var known = {};
	config.widgets.forEach(function (w) { known[w.id] = true; });

	function el(tag, props, children) {
		var e = Object.assign(document.createElement(tag), props || {});
		(children || []).forEach(function (c) { e.appendChild(c); });
		return e;
	}
	document.head.appendChild(el('style', { textContent: T.css }));
	var open = el('button', { type: 'button', className: 'hxa-tr__open', textContent: '⇄ ' + S.button });
	var copy = el('button', { type: 'button', textContent: S.copy });
	var area = el('textarea', { spellcheck: false });
	area.setAttribute('aria-label', S.pasteHelp);
	var insert = el('button', { type: 'button', textContent: S.insert });
	var status = el('p', { className: 'hxa-tr__status' });
	status.setAttribute('role', 'status');
	var close = el('button', { type: 'button', className: 'hxa-tr__x', textContent: '✕' });
	close.setAttribute('aria-label', S.close);
	var title = el('h2', { id: 'hxa-tr-title', textContent: S.title });
	var dialog = el('dialog', { className: 'hxa-tr' }, [
		close, title,
		el('h3', { textContent: S.copyHead }), el('p', { textContent: S.copyHelp }), copy,
		el('h3', { textContent: S.pasteHead }), el('p', { textContent: S.pasteHelp }), area, insert, status
	]);
	dialog.setAttribute('aria-labelledby', 'hxa-tr-title');
	var inMenu = (config.menu || []).some(function (m) { return m.event === 'hxa-transfer-open'; });
	if (!inMenu) { document.body.appendChild(open); }
	document.body.appendChild(dialog);

	function key(k) { document.dispatchEvent(new KeyboardEvent('keydown', { key: k, ctrlKey: true, bubbles: true, cancelable: true })); }
	function post(path, body) {
		return fetch(T.rest + path, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': T.nonce }, body: JSON.stringify(body) })
			.then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw new Error(j.message || S.error); } return j; }); });
	}
	function busy(on) { copy.disabled = insert.disabled = on; }

	function show() { status.textContent = ''; area.value = ''; dialog.showModal(); }
	open.addEventListener('click', show);
	document.addEventListener('hxa-transfer-open', show);
	close.addEventListener('click', function () { dialog.close(); });
	// Typing in the dialog must not reach the shortcuts of the editor.
	dialog.addEventListener('keydown', function (e) { e.stopPropagation(); });

	/** The selected element: HexaBuilder copies it, we read its clipboard. */
	function selected() {
		var before = localStorage.getItem(CLIP), text;
		localStorage.removeItem(CLIP);
		key('c');
		text = localStorage.getItem(CLIP);
		if (!text) {
			if (before) { localStorage.setItem(CLIP, before); }
			return null;
		}
		return JSON.parse(text).node;
	}

	copy.addEventListener('click', function () {
		var node = selected();
		if (!node) { status.textContent = S.none; return; }
		busy(true);
		var text = post('export', { node: node }).then(function (p) { return JSON.stringify(p); });
		text.then(function (t) {
			return navigator.clipboard.writeText(t).then(function () { status.textContent = S.copied; }, function () {
				area.value = t;
				area.select();
				status.textContent = S.manual;
			});
		}).catch(function (e) { status.textContent = e.message; }).then(function () { busy(false); });
	});

	function strings(value, fn) {
		if (typeof value === 'string') { return fn(value); }
		if (Array.isArray(value)) { return value.map(function (v) { return strings(v, fn); }); }
		if (value && typeof value === 'object') {
			var out = {};
			Object.keys(value).forEach(function (k) { out[k] = strings(value[k], fn); });
			return out;
		}
		return value;
	}
	/** Widgets of this element that this site does not have. */
	function unknown(node, found) {
		// A global element exists only on its own site.
		if (node.type === 'widget' && (!known[node.widget] || node.widget === 'hexa/global')) { found[node.widget] = true; }
		(node.children || []).forEach(function (c) { unknown(c, found); });
		return found;
	}

	function run() {
		var data;
		try { data = JSON.parse(area.value.trim()); } catch (e) { data = null; }
		if (!data || data.hexa !== 1 || !data.node || typeof data.node !== 'object') { status.textContent = S.bad; return; }
		busy(true);
		var media = Array.isArray(data.media) ? data.media : [], map = {}, failed = 0;
		var chain = Promise.resolve();
		media.forEach(function (m, i) {
			chain = chain.then(function () {
				status.textContent = S.media.replace('%1$s', i + 1).replace('%2$s', media.length);
				return post('media', { url: m.url, alt: m.alt, title: m.title }).then(function (r) { map[m.n] = r; }, function () { failed++; });
			});
		});
		chain.then(function () {
			var node = strings(data.node, function (s) {
				// One picture, or the comma-separated pictures of a gallery.
				if (/^hxa-media:\d+(,hxa-media:\d+)*$/.test(s)) {
					return s.split(',').map(function (m) { var got = map[m.slice(10)]; return got ? String(got.id) : ''; }).filter(Boolean).join(',');
				}
				return s.replace(/hxa-media-url:(\d+):/g, function (all, n) { return map[n] ? map[n].url : ''; });
			});
			var lost = data.site === T.site ? [] : Object.keys(unknown(node, {}));
			localStorage.setItem(CLIP, JSON.stringify({ v: 1, node: node }));
			key('v');
			area.value = '';
			status.textContent = (failed ? S.missing.replace('%s', failed) : S.done) + (lost.length ? ' ' + S.widgets.replace('%s', lost.join(', ')) : '');
		}).catch(function (e) { status.textContent = e.message || S.error; }).then(function () { busy(false); });
	}
	insert.addEventListener('click', run);
	area.addEventListener('paste', function () { setTimeout(run, 0); });
})();
