jQuery(function ($) {
  var titles = {
    '#swda-artikel': 'Artikel',
    '#swda-foto': 'Foto',
    '#swda-biaya': 'Biaya Fakultas',
    '#swda-jadwal-dosen': 'Jadwal Dosen',
    '#swda-jadwal-event': 'Jadwal Event',
    '#swda-pengaturan': 'Pengaturan'
  };

  function showPanel(target) {
    $('.swda-link').removeClass('active');
    $('.swda-link[href="' + target + '"]').addClass('active');
    $('.swda-panel').removeClass('active');
    $(target).addClass('active');
    if (titles[target]) {
      $('#swda-page-title').text(titles[target]);
    }
    if (window.location.hash !== target) {
      history.replaceState(null, '', target);
    }
  }

  $('.swda-link[href^="#"]').on('click', function (e) {
    e.preventDefault();
    showPanel($(this).attr('href'));
  });

  // Buka panel dari hash (mis. setelah redirect).
  var initial = window.location.hash;
  if (initial && $(initial).length) {
    showPanel(initial);
  }
});
