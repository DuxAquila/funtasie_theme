/**
 * Funtasie – minimales JS (< 1 KB). Alles andere ist CSS.
 * 1. Header bekommt beim Scrollen eine Linie.
 * 2. Öffnungsstatus wird live in Hamburger Zeit berechnet,
 *    damit die statisch gecachte Seite trotzdem stimmt.
 */
(() => {
	const header = document.querySelector('.fx-header');
	if (header) {
		const io = new IntersectionObserver(([e]) => header.classList.toggle('is-scrolled', !e.isIntersecting));
		const sentinel = document.createElement('div');
		sentinel.style.cssText = 'position:absolute;top:0;height:1px;width:1px;';
		document.body.prepend(sentinel);
		io.observe(sentinel);
	}

	const parts = Object.fromEntries(
		new Intl.DateTimeFormat('en-GB', {
			timeZone: 'Europe/Berlin', weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
		}).formatToParts(new Date()).map((p) => [p.type, p.value])
	);
	const day = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].indexOf(parts.weekday) + 1; // 1 = Montag (ISO)
	const now = `${parts.hour}:${parts.minute}`;

	document.querySelectorAll('.fx-status[data-hours]').forEach((el) => {
		let hours;
		try { hours = JSON.parse(el.dataset.hours); } catch { return; }
		const today = hours[day];
		const open = Boolean(today && now >= today[0] && now < today[1]);
		el.classList.toggle('is-open', open);
		if (open) {
			el.textContent = `Jetzt geöffnet · bis ${today[1]} Uhr`;
			return;
		}
		const names = ['', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];
		let next = '';
		for (let i = 0; i < 7 && !next; i++) {
			const d = ((day - 1 + i) % 7) + 1;
			const h = hours[d];
			if (!h || (i === 0 && now >= h[0])) continue;
			next = i === 0 ? `heute ${h[0]}` : i === 1 ? `morgen ${h[0]}` : `${names[d]} ${h[0]}`;
		}
		el.textContent = next ? `Geschlossen · öffnet ${next} Uhr` : 'Gerade geschlossen';
	});

	document.querySelectorAll('.fx-hours tr[data-day]').forEach((tr) => {
		tr.classList.toggle('is-today', Number(tr.dataset.day) === day);
	});
})();
