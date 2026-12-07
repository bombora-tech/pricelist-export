/* Bombora Pricelist Export – administrace */
(function ($) {
	'use strict';

	function toggleType() {
		var type = $('input[name="type"]:checked').val() || 'table';
		$('[data-show-for]').each(function () {
			$(this).toggleClass('is-hidden', $(this).data('show-for') !== type);
		});
	}
	$(document).on('change', 'input[name="type"]', toggleType);
	$(toggleType);

	// Řazení kategorií tažením.
	$(function () {
		if ($.fn.sortable) {
			$('.bple-sortable').sortable({ handle: '.bple-handle', axis: 'y', placeholder: 'bple-ph' });
		}
	});
	$(document).on('click', '.bple-reset-order', function (e) {
		e.preventDefault();
		var $ul = $('.bple-sortable');
		$ul.children('li').sort(function (a, b) { return $(a).data('rank') - $(b).data('rank'); }).appendTo($ul);
	});

	$(document).on('click', '.bple-all', function (e) {
		e.preventDefault();
		$('.bple-catlist input').prop('checked', true);
	});
	$(document).on('click', '.bple-none', function (e) {
		e.preventDefault();
		$('.bple-catlist input').prop('checked', false);
	});

	// Při exportu PDF krátká zpráva, že se pracuje.
	$(document).on('click', '.bple-export button[name="download"]', function () {
		var $b = $(this);
		var t = $b.html();
		$b.prop('disabled', true).text('Připravuji PDF…');
		$('<input type="hidden" name="download" value="1">').appendTo($b.closest('form'));
		$b.closest('form').trigger('submit');
		setTimeout(function () { $b.prop('disabled', false).html(t); }, 8000);
		return false;
	});

	// Logo z knihovny médií.
	var frame;
	$(document).on('click', '#bple-logo-pick', function (e) {
		e.preventDefault();
		if (frame) { frame.open(); return; }
		frame = wp.media({ title: 'Logo do ceníku', library: { type: 'image' }, multiple: false, button: { text: 'Použít logo' } });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var url = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
			$('#bple-logo-id').val(a.id);
			$('.bple-logo-prev').html($('<img>').attr('src', url));
			$('#bple-logo-clear').show();
		});
		frame.open();
	});
	$(document).on('click', '#bple-logo-clear', function (e) {
		e.preventDefault();
		$('#bple-logo-id').val('0');
		$('.bple-logo-prev').html('<span>Bez loga se zobrazí název firmy.</span>');
		$(this).hide();
	});
})(jQuery);
