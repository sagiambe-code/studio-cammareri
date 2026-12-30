/* Scelta delle foto dalla libreria. */
jQuery(function ($) {
	$('.cam-foto').each(function () {
		var b = $(this), i = b.find('input'), v = b.find('img'), t = b.find('.cam-togli');
		b.find('.cam-scegli').on('click', function () {
			var f = wp.media({ title: 'Scegli la foto', library: { type: 'image' }, multiple: false, button: { text: 'Usa questa foto' } });
			f.on('select', function () { var a = f.state().get('selection').first().toJSON(); i.val(a.id); v.attr('src', (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail : a).url).show(); t.show(); });
			f.open();
		});
		t.on('click', function () { i.val(''); v.hide(); t.hide(); });
	});
});
