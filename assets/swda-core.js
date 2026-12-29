(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.SWDA_CORE = factory();
  }
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  var PANELS = {
    '#swda-artikel': {
      title: 'Artikel',
      sub: 'Kelola berita, kuliah umum, dan publikasi website STT Widya Agape',
      primaryLabel: '+ Tulis Artikel'
    },
    '#swda-foto': {
      title: 'Foto',
      sub: 'Kelola galeri foto kegiatan dan dokumentasi kampus',
      primaryLabel: ''
    },
    '#swda-biaya': {
      title: 'Biaya Fakultas',
      sub: 'Kelola informasi biaya pendidikan dan program studi',
      primaryLabel: ''
    },
    '#swda-jadwal-dosen': {
      title: 'Jadwal Dosen',
      sub: 'Kelola jadwal mengajar dosen dan ruangan perkuliahan',
      primaryLabel: ''
    },
    '#swda-jadwal-event': {
      title: 'Jadwal Event',
      sub: 'Kelola agenda akademik, seminar, dan acara kampus',
      primaryLabel: ''
    },
    '#swda-pengaturan': {
      title: 'Pengaturan',
      sub: 'Pengaturan identitas dan sistem dashboard',
      primaryLabel: ''
    }
  };

  function filterArtikelRows(rows, query, statusFilter) {
    var q = String(query || '').toLowerCase().replace(/^\s+|\s+$/g, '');
    var filter = statusFilter || 'all';
    var out = [];
    for (var i = 0; i < (rows ? rows.length : 0); i++) {
      var row = rows[i] || {};
      var matchStatus = (filter === 'all' || row.status === filter);
      var searchText = String(row.search || '').toLowerCase();
      var matchQuery = (q === '' || searchText.indexOf(q) !== -1);
      if (matchStatus && matchQuery) {
        out.push(i);
      }
    }
    return out;
  }

  function buildTabHref(pathname, targetHash) {
    var base = String(pathname || '/wp-admin/admin.php');
    return base + '?page=swda-dashboard' + String(targetHash || '#swda-artikel');
  }

  function panelMeta(targetHash) {
    return Object.prototype.hasOwnProperty.call(PANELS, targetHash) ? PANELS[targetHash] : null;
  }

  return {
    filterArtikelRows: filterArtikelRows,
    buildTabHref: buildTabHref,
    panelMeta: panelMeta
  };
});