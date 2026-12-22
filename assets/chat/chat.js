/* HexaAddOns - contact button: opening hours and the list of contacts. */
(function () {
	'use strict';
	var box = document.querySelector('[data-hxa-chat]');
	if (!box) { return; }

	function isOpen() {
		var now, day;
		try {
			var parts = {};
			new Intl.DateTimeFormat('en-GB', { timeZone: box.getAttribute('data-tz'), weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
				.formatToParts(new Date()).forEach(function (p) { parts[p.type] = p.value; });
			day = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].indexOf(parts.weekday) + 1;
			now = parts.hour * 60 + +parts.minute;
		} catch (e) {
			return true; // unknown time zone: better to show the button
		}
		var minutes = function (name) { var t = box.getAttribute(name).split(':'); return t[0] * 60 + +t[1]; };
		var from = minutes('data-from'), to = minutes('data-to'), last = +box.getAttribute('data-days');
		if (from <= to) { return day <= last && now >= from && now < to; }
		// Over midnight: the early hours belong to the day before.
		return (day <= last && now >= from) || ((day === 1 ? 7 : day - 1) <= last && now < to);
	}
	if (box.hasAttribute('data-days')) {
		var refresh = function () { box.hidden = !isOpen(); };
		refresh();
		setInterval(refresh, 60000);
	}

	var panel = box.querySelector('.hxa-chat__panel');
	var button = box.querySelector('button.hxa-chat__btn');
	if (!panel || !button) { return; }
	function toggle(open) {
		panel.hidden = !open;
		button.setAttribute('aria-expanded', open ? 'true' : 'false');
	}
	button.addEventListener('click', function () { toggle(panel.hidden); });
	box.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && !panel.hidden) { toggle(false); button.focus(); }
	});
	document.addEventListener('click', function (e) { if (!box.contains(e.target)) { toggle(false); } });
})();
