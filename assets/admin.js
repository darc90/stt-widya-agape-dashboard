jQuery(function ($) {
  'use strict';

  var core = window.SWDA_CORE;
  var config = window.SWDA_CORE_CONFIG || {};
  var isFormMode = $('.swda-app').hasClass('swda-mode-form');
  var panelHashes = [
    '#swda-artikel',
    '#swda-foto',
    '#swda-biaya',
    '#swda-jadwal-dosen',
    '#swda-jadwal-event',
    '#swda-pengaturan'
  ];

  function isPanelHash(h) {
    return typeof h === 'string' && panelHashes.indexOf(h) !== -1;
  }

  function syncTopbar(target) {
    var meta = core ? core.panelMeta(target) : null;
    if (!meta) {
      return;
    }
    $('#swda-page-title').text(meta.title);
    $('#swda-page-sub').text(meta.sub);
    var $btn = $('#swda-primary-btn');
    if (!$btn.length) {
      return;
    }
    if (isFormMode || !meta.primaryLabel) {
      $btn.hide();
    } else {
      $btn.text(meta.primaryLabel);
      if (target === '#swda-artikel' && config.artikelFormUrl) {
        $btn.attr('href', config.artikelFormUrl);
      }
      $btn.show();
    }
  }

  function showPanel(target, updateUrl) {
    if (!isPanelHash(target)) {
      return;
    }
    if ($(target).length === 0) {
      target = '#swda-artikel';
      updateUrl = true;
    }
    $('.swda-link[href^="#swda-"]').removeClass('active');
    $('.swda-link[href="' + target + '"]').addClass('active');
    $('.swda-panel').removeClass('active');
    $(target).addClass('active');
    syncTopbar(target);
    if (updateUrl && window.history && window.history.replaceState && core) {
      window.history.replaceState(null, '', core.buildTabHref(window.location.pathname, target));
    }
  }

  $(document).on('click', '.swda-link', function (e) {
    var href = $(this).attr('href') || '';
    if (!isPanelHash(href)) {
      return;
    }
    e.preventDefault();
    if (isFormMode && core) {
      // Keluar dari URL form (?swda_form=artikel) lewat reload bersih agar daftar tampil penuh.
      window.location.href = core.buildTabHref(window.location.pathname, href);
      return;
    }
    showPanel(href, true);
  });

  window.addEventListener('hashchange', function () {
    if (!isFormMode && isPanelHash(window.location.hash)) {
      showPanel(window.location.hash, false);
    }
  });

  // Inisialisasi panel awal dari hash URL (mis. setelah redirect simpan/hapus).
  var initialHash = window.location.hash;
  if (!isFormMode && isPanelHash(initialHash)) {
    showPanel(initialHash, false);
  } else {
    var currentActive = $('.swda-panel.active').first().attr('id');
    syncTopbar(currentActive ? '#' + currentActive : '#swda-artikel');
  }

  // Hapus parameter notifikasi sekali tampil agar refresh tidak mengulang banner lama.
  (function cleanNoticeParam() {
    if (!window.history || !window.history.replaceState) {
      return;
    }
    if (window.location.search.indexOf('swda_msg=') === -1) {
      return;
    }
    var search = window.location.search
      .replace(/([?&])swda_msg=[^&]*&/, '$1')
      .replace(/[?&]swda_msg=[^&]*$/, '');
    if (search === '?') {
      search = '';
    }
    window.history.replaceState(null, '', window.location.pathname + search + window.location.hash);
  })();

  // Pencarian + filter status Artikel.
  var currentFilter = 'all';

  function applyArtikelFilter() {
    if (!core) {
      return;
    }
    var $rows = $('.swda-artikel-table tbody tr[data-status]');
    var items = [];
    $rows.each(function () {
      var $r = $(this);
      items.push({
        status: String($r.attr('data-status') || ''),
        search: String($r.attr('data-search') || '')
      });
    });
    var query = $('#swda-artikel-search').val() || '';
    var visible = core.filterArtikelRows(items, query, currentFilter);
    var visibleSet = {};
    for (var i = 0; i < visible.length; i++) {
      visibleSet[visible[i]] = true;
    }
    $rows.each(function (idx) {
      this.style.display = visibleSet[idx] ? '' : 'none';
    });
    $('#swda-visible-count').text(String(visible.length));
    var $noMatch = $('#swda-no-match');
    if ($noMatch.length) {
      $noMatch[0].style.display = (visible.length === 0 && items.length > 0) ? 'table-row' : 'none';
    }
  }

  $('#swda-artikel-search').on('input search', applyArtikelFilter);
  $(document).on('click', '.swda-filter-pill', function (e) {
    e.preventDefault();
    currentFilter = String($(this).data('filter') || 'all');
    $('.swda-filter-pill').removeClass('active');
    $(this).addClass('active');
    applyArtikelFilter();
  });

  // Cegah submit judul hanya berisi spasi tanpa reload (server tetap memvalidasi).
  $(document).on('submit', '.swda-artikel-form', function (e) {
    var $judul = $(this).find('#swda-judul');
    if ($judul.length && $.trim(String($judul.val() || '')) === '') {
      e.preventDefault();
      $judul.trigger('focus');
      window.alert('Judul artikel wajib diisi (tidak boleh hanya spasi).');
      return false;
    }
    return true;
  });

  // Konfirmasi hapus untuk semua form delete.
  $(document).on('submit', '.swda-delete-form', function (e) {
    if (!window.confirm('Yakin ingin menghapus data ini? Tindakan ini tidak bisa dibatalkan.')) {
      e.preventDefault();
      return false;
    }
    return true;
  });

  // Pemilih Gambar Sampul (WordPress Media Library).
  var mediaFrame = null;
  $('#swda-pilih-gambar').on('click', function (e) {
    e.preventDefault();
    if (typeof window.wp === 'undefined' || !window.wp.media) {
      return;
    }
    if (mediaFrame) {
      mediaFrame.open();
      return;
    }
    mediaFrame = window.wp.media({
      title: 'Pilih Gambar Sampul',
      button: { text: 'Gunakan sebagai Sampul' },
      multiple: false
    });
    mediaFrame.on('select', function () {
      var selected = mediaFrame.state().get('selection').first();
      if (!selected) {
        return;
      }
      var att = selected.toJSON();
      var previewUrl = (att.sizes && att.sizes.medium && att.sizes.medium.url) ? att.sizes.medium.url : att.url;
      $('#swda-gambar-input').val(att.url || '');
      $('#swda-gambar-preview').empty().append($('<img />', { src: previewUrl, alt: '' }));
      $('#swda-hapus-gambar').show();
      $('#swda-pilih-gambar').text('Ganti Gambar');
    });
    mediaFrame.open();
  });

  $('#swda-hapus-gambar').on('click', function (e) {
    e.preventDefault();
    $('#swda-gambar-input').val('');
    $('#swda-gambar-preview').empty();
    $(this).hide();
    $('#swda-pilih-gambar').text('Pilih Gambar');
  });

  // Salin shortcode.
  $(document).on('click', '.swda-copy-shortcode', function (e) {
    e.preventDefault();
    var $btn = $(this);
    var text = String($btn.data('shortcode') || '');
    function done() {
      $btn.text('Tersalin!');
      window.setTimeout(function () { $btn.text('Salin'); }, 1500);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done, function () {});
    } else {
      var $tmp = $('<textarea>').val(text).appendTo('body').select();
      try { document.execCommand('copy'); } catch (err) {}
      $tmp.remove();
      done();
    }
  });
});