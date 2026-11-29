/**
 * Funtasie Medienordner – Ordnerfilter für die Rasteransicht und jeden Medien-Dialog,
 * plus Bedienung der Ordnerleiste in Medien → Mediathek.
 */
(function ($) {
	'use strict';
	if (!window.wp || !wp.media || !wp.media.view || !window.fmfData) {
		return;
	}

	var data = window.fmfData;

	// Upload-Ziel speichern (Mediathek: „Neue Uploads landen in …“)
	function saveUploadTarget(folder) {
		return $.post(data.ajax, { action: 'fmf_set_upload_folder', nonce: data.nonce, folder: folder });
	}

	// --- Ordner-Dropdown in der Werkzeugleiste ---------------------------
	var FolderFilter = wp.media.view.AttachmentFilters.extend({
		id: 'fmf-folder-filter',
		className: 'attachment-filters fmf-grid-filter',

		createFilters: function () {
			var filters = {
				all: { text: 'Alle Ordner', props: { media_folder: '' }, priority: 10 },
				none: { text: 'Ohne Ordner', props: { media_folder: data.none }, priority: 15 }
			};
			$.each(data.folders, function (i, f) {
				filters['f-' + f.slug] = { text: f.label, props: { media_folder: f.slug }, priority: 20 + i };
			});
			this.filters = filters;
		}
	});

	var Browser = wp.media.view.AttachmentsBrowser;
	wp.media.view.AttachmentsBrowser = Browser.extend({
		createToolbar: function () {
			Browser.prototype.createToolbar.apply(this, arguments);
			this.toolbar.set('fmfFolderLabel', new wp.media.view.Label({
				value: 'Nach Ordner filtern',
				attributes: { 'for': 'fmf-folder-filter' },
				priority: -76
			}).render());
			this.toolbar.set('fmfFolder', new FolderFilter({
				controller: this.controller,
				model: this.collection.props,
				priority: -75
			}).render());
		}
	});

	// --- Ordnerleiste (nur Medien → Mediathek) ----------------------------
	$(function () {
		var $bar = $('.fmf-bar');
		if (!$bar.length) {
			return;
		}

		// Leiste unter die Überschrift der Mediathek setzen
		var $anchor = $('.wrap .wp-header-end').first();
		if ($anchor.length) {
			$bar.insertAfter($anchor);
		}

		$('#fmf-upload-target').on('change', function () {
			saveUploadTarget(this.value);
		});

		// Listenansicht: geöffneter Ordner wird Upload-Ziel
		var currentSlug = $bar.find('.fmf-folder.is-current').data('slug');
		if ($bar.data('mode') === 'list' && currentSlug) {
			syncUploadTarget(currentSlug);
		}

		// Rasteransicht: Klick auf Ordner filtert ohne Neuladen und setzt das Upload-Ziel mit
		if ($bar.data('mode') === 'grid') {
			$bar.on('click', '.fmf-folder', function (e) {
				var slug = $(this).data('slug') || '';
				var $select = $('#fmf-folder-filter');
				if (!$select.length) {
					return; // Fallback: normaler Link
				}
				e.preventDefault();
				var key = slug === '' ? 'all' : (slug === data.none ? 'none' : 'f-' + slug);
				$select.val(key).trigger('change');
				$bar.find('.fmf-folder').removeClass('is-current');
				$(this).addClass('is-current');
				syncUploadTarget(slug);
			});

			$(document).on('change', '#fmf-folder-filter', function () {
				var key = this.value || 'all';
				var slug = key === 'all' ? '' : (key === 'none' ? data.none : key.replace(/^f-/, ''));
				$bar.find('.fmf-folder').removeClass('is-current').filter(function () {
					return ($(this).data('slug') || '') === slug;
				}).addClass('is-current');
				syncUploadTarget(slug);
			});
		}

		// Wer einen Ordner öffnet, will meistens auch dort hochladen
		function syncUploadTarget(slug) {
			if (!slug || slug === data.none) {
				return;
			}
			var $opt = $('#fmf-upload-target option').filter(function () {
				return $(this).data('slug') === slug;
			});
			if ($opt.length) {
				$('#fmf-upload-target').val($opt.val());
			}
			saveUploadTarget(slug);
		}
	});
})(jQuery);
