/* Orari di oggi: calcolati nel browser, così restano giusti anche se la pagina è in cache. */
(function () {
	var n;
	try { n = new Intl.DateTimeFormat('en-GB', { weekday: 'short', timeZone: 'Europe/Rome' }).format(new Date()); } catch (e) { return; }
	document.querySelectorAll('[data-orari]').forEach(function (e) {
		var g; try { g = JSON.parse(e.getAttribute('data-orari')); } catch (x) { return; }
		var o = g[n === 'Sun' ? 'dom' : n === 'Sat' ? 'sab' : 'lv'];
		e.textContent = o[0] && o[1] ? 'Aperti dalle ' + o[0] + ' alle ' + o[1] + '.' : 'Oggi lo studio è chiuso.';
	});
})();
