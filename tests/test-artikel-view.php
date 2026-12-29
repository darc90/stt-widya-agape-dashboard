<?php
require __DIR__ . '/bootstrap.php';

global $wpdb;
$t = $wpdb->prefix . 'swda_artikel';
$wpdb->data[ $t ] = [
    [ 'id' => 11, 'judul' => 'Kuliah Umum Reformatika', 'isi' => '<p>Isi satu</p>', 'penulis' => 'Tim Redaksi', 'kategori' => 'Kuliah Umum', 'status' => 'publish', 'tanggal' => '2026-10-28 14:00:00', 'created_at' => '2026-10-20 09:00:00', 'updated_at' => '2026-10-28 15:00:00', 'gambar' => 'https://stt.osm.co.id/wp-content/uploads/sampul.jpg' ],
    [ 'id' => 10, 'judul' => 'Kerja Sama Gereja', 'isi' => '<p>Isi dua</p>', 'penulis' => 'Admin', 'kategori' => 'Kerja Sama', 'status' => 'publish', 'tanggal' => '2026-10-25 09:00:00', 'created_at' => '2026-10-24 09:00:00', 'updated_at' => null, 'gambar' => '' ],
    [ 'id' => 9, 'judul' => 'Orientasi Maba', 'isi' => '<p>Draf orientasi</p>', 'penulis' => 'Tim Redaksi', 'kategori' => 'Pengumuman', 'status' => 'draft', 'tanggal' => '2026-10-20 09:00:00', 'created_at' => '2026-10-19 09:00:00', 'updated_at' => '2026-12-29 08:00:00', 'gambar' => '' ],
];
$wpdb->data[ $wpdb->prefix . 'swda_foto' ] = [
    [ 'id' => 4, 'judul' => 'Wisuda', 'file' => 'https://stt.osm.co.id/wp-content/uploads/wisuda.jpg', 'keterangan' => 'Suasana wisuda ke-10', 'uploaded_by' => 7, 'created_at' => '2026-10-01 10:00:00' ],
];

SWDATest::test( 'render_list menampilkan 4 kartu statistik, toolbar pencarian dan pil filter', function () {
    ob_start();
    SWDA_Artikel::render_list();
    $html = ob_get_clean();

    SWDATest::assertContains( 'Total Artikel', $html );
    SWDATest::assertContains( 'Sudah Terbit', $html );
    SWDATest::assertContains( 'Masih Draf', $html );
    SWDATest::assertContains( 'Terakhir Diperbarui', $html );
    SWDATest::assertContains( 'data-stat="total"', $html );
    SWDATest::assertContains( 'data-stat="publish"', $html );
    SWDATest::assertContains( 'data-stat="draft"', $html );
    SWDATest::assertContains( 'data-stat="updated"', $html );

    SWDATest::assertContains( 'id="swda-artikel-search"', $html );
    SWDATest::assertContains( 'data-filter="all"', $html );
    SWDATest::assertContains( 'data-filter="publish"', $html );
    SWDATest::assertContains( 'data-filter="draft"', $html );
    SWDATest::assertContains( 'Semua', $html );
    SWDATest::assertContains( 'Terbit', $html );
    SWDATest::assertContains( 'Draf', $html );
} );

SWDATest::test( 'render_list menampilkan baris artikel dengan kategori, inisial, status, tanggal, aksi', function () {
    ob_start();
    SWDA_Artikel::render_list();
    $html = ob_get_clean();

    SWDATest::assertContains( 'class="swda-table swda-artikel-table"', $html );
    SWDATest::assertContains( 'data-status="publish"', $html );
    SWDATest::assertContains( 'data-status="draft"', $html );
    SWDATest::assertContains( 'swda-tag-kategori', $html );
    SWDATest::assertContains( 'Kuliah Umum', $html );
    SWDATest::assertContains( 'TR', $html );
    SWDATest::assertContains( '28 Okt 2026', $html );
    SWDATest::assertContains( 'swda-status-pill is-publish', $html );
    SWDATest::assertContains( 'swda-status-pill is-draft', $html );
    SWDATest::assertContains( 'dashicons-edit', $html );
    SWDATest::assertContains( 'dashicons-trash', $html );
    SWDATest::assertContains( 'swda_form=artikel', $html );
    SWDATest::assertContains( 'name="swda_action" value="hapus_artikel"', $html );
    SWDATest::assertContains( 'swda-delete-form', $html );
    SWDATest::assertContains( 'id="swda-no-match"', $html );
    SWDATest::assertContains( 'id="swda-visible-count"', $html );
} );

SWDATest::test( 'render_list tabel kosong menampilkan ajakan menulis artikel pertama tanpa data dummy', function () {
    global $wpdb;
    $backup = $wpdb->data[ $wpdb->prefix . 'swda_artikel' ];
    $wpdb->data[ $wpdb->prefix . 'swda_artikel' ] = [];
    ob_start();
    SWDA_Artikel::render_list();
    $html = ob_get_clean();
    $wpdb->data[ $wpdb->prefix . 'swda_artikel' ] = $backup;

    SWDATest::assertContains( 'Belum ada artikel', $html );
    SWDATest::assertContains( 'Tulis Artikel', $html );
    SWDATest::assertNotContains( 'data-status="publish"', $html );
} );

SWDATest::test( 'render_list menampilkan notifikasi dari swda_msg yang dikenal saja', function () {
    $_GET['swda_msg'] = 'tersimpan';
    ob_start();
    SWDA_Artikel::render_list();
    $ok = ob_get_clean();
    SWDATest::assertContains( 'swda-notice', $ok );
    SWDATest::assertContains( 'berhasil disimpan', $ok );

    $_GET['swda_msg'] = '<script>alert(1)</script>';
    ob_start();
    SWDA_Artikel::render_list();
    $bad = ob_get_clean();
    unset( $_GET['swda_msg'] );
    SWDATest::assertNotContains( '<script>', $bad );
} );

SWDATest::test( 'render_form(null) menyiapkan form baru dengan default penulis & tanggal, TinyMCE, media picker dan tombol status', function () {
    ob_start();
    SWDA_Artikel::render_form( null );
    $html = ob_get_clean();

    SWDATest::assertContains( 'name="swda_action" value="save_artikel"', $html );
    SWDATest::assertContains( 'name="swda_id" value="0"', $html );
    SWDATest::assertContains( 'name="judul"', $html );
    SWDATest::assertContains( 'name="kategori"', $html );
    SWDATest::assertContains( 'name="penulis"', $html );
    SWDATest::assertContains( 'value="Admin"', $html );
    SWDATest::assertContains( 'name="tanggal"', $html );
    SWDATest::assertContains( 'T', $html );
    SWDATest::assertContains( 'name="isi"', $html );
    SWDATest::assertContains( 'id="swda-pilih-gambar"', $html );
    SWDATest::assertContains( 'id="swda-hapus-gambar"', $html );
    SWDATest::assertContains( 'name="gambar"', $html );
    SWDATest::assertContains( 'id="swda-gambar-preview"', $html );
    SWDATest::assertContains( 'name="swda_submit_status" value="publish"', $html );
    SWDATest::assertContains( 'name="swda_submit_status" value="draft"', $html );
    SWDATest::assertContains( 'Terbitkan', $html );
    SWDATest::assertContains( 'Simpan sebagai Draf', $html );
    SWDATest::assertContains( 'Batal', $html );
    SWDATest::assertContains( 'Kembali ke Daftar Artikel', $html );
    SWDATest::assertContains( '<datalist', $html );
    SWDATest::assertContains( 'Kuliah Umum', $html );
    SWDATest::assertContains( 'Pengumuman', $html );
} );

SWDATest::test( 'render_form(item) mengisi data artikel lama dan meng-escape nilai atribut', function () {
    $item = SWDA_Artikel::get_item( 9 );
    ob_start();
    SWDA_Artikel::render_form( $item );
    $html = ob_get_clean();
    SWDATest::assertContains( 'value="Orientasi Maba"', $html );
    SWDATest::assertContains( 'name="swda_id" value="9"', $html );
    SWDATest::assertContains( 'Draf orientasi', $html );
    SWDATest::assertContains( '2026-10-20T09:00', $html );

    $item->judul = 'Judul "quote" <b>X</b>';
    $item->gambar = 'https://stt.osm.co.id/img/sampul.jpg';
    ob_start();
    SWDA_Artikel::render_form( $item );
    $escaped = ob_get_clean();
    SWDATest::assertNotContains( '<b>X</b>', $escaped );
    SWDATest::assertContains( 'https://stt.osm.co.id/img/sampul.jpg', $escaped );
    SWDATest::assertContains( '<img', $escaped );
} );

SWDATest::test( 'SWDA_Admin::tabel memakai mapping kolom eksplisit dan mengirim whitelist key swda_table', function () {
    global $wpdb;
    ob_start();
    SWDA_Admin::tabel( $wpdb->prefix . 'swda_foto', 'Foto', [ 'judul' => 'Judul', 'file' => 'URL File', 'keterangan' => 'Keterangan' ], 'foto' );
    $html = ob_get_clean();

    SWDATest::assertContains( 'Daftar Foto', $html );
    SWDATest::assertContains( 'Keterangan', $html );
    SWDATest::assertContains( 'Suasana wisuda ke-10', $html );
    SWDATest::assertContains( 'swda-thumb-mini', $html );
    SWDATest::assertContains( 'name="swda_table" value="foto"', $html );
    SWDATest::assertContains( 'name="swda_action" value="hapus"', $html );
    SWDATest::assertContains( 'swda-delete-form', $html );
    SWDATest::assertNotContains( 'Uploaded_by', $html );
} );


SWDATest::test( 'render_form memprioritaskan old input transient lalu menghapusnya (sekali pakai)', function () {
    $key = 'swda_old_artikel_' . get_current_user_id();
    set_transient( $key, [
        'judul' => '',
        'kategori' => 'Kerja Sama',
        'isi' => '<p>Isi lama yang dipulihkan</p>',
        'penulis' => 'Redaksi Cadangan',
        'gambar' => 'https://stt.osm.co.id/img/pulih.jpg',
        'status' => 'publish',
        'tanggal' => '2026-12-30 08:15:00',
    ], 120 );

    ob_start();
    SWDA_Artikel::render_form( null );
    $html = ob_get_clean();

    SWDATest::assertContains( 'Kerja Sama', $html );
    SWDATest::assertContains( 'Isi lama yang dipulihkan', $html );
    SWDATest::assertContains( 'Redaksi Cadangan', $html );
    SWDATest::assertContains( 'https://stt.osm.co.id/img/pulih.jpg', $html );
    SWDATest::assertContains( '2026-12-30T08:15', $html );
    SWDATest::assertSame( false, get_transient( $key ), 'transient harus dihapus setelah dipakai' );
} );

SWDATest::test( 'notice hapus hanya tampil di modul yang benar (tidak bocor antar tab)', function () {
    global $wpdb;
    $_GET['swda_msg'] = 'dihapus_artikel';
    ob_start();
    SWDA_Artikel::render_list();
    $listHtml = ob_get_clean();
    SWDATest::assertContains( 'Artikel telah dihapus', $listHtml );

    ob_start();
    SWDA_Admin::tabel( $wpdb->prefix . 'swda_foto', 'Foto', [ 'judul' => 'Judul' ], 'foto' );
    $fotoHtml = ob_get_clean();
    SWDATest::assertNotContains( 'Data telah dihapus', $fotoHtml );

    $_GET['swda_msg'] = 'dihapus_foto';
    ob_start();
    SWDA_Admin::tabel( $wpdb->prefix . 'swda_foto', 'Foto', [ 'judul' => 'Judul' ], 'foto' );
    $fotoOk = ob_get_clean();
    SWDATest::assertContains( 'Data telah dihapus', $fotoOk );

    ob_start();
    SWDA_Artikel::render_list();
    $artFromFoto = ob_get_clean();
    SWDATest::assertNotContains( 'Artikel telah dihapus', $artFromFoto );
    unset( $_GET['swda_msg'] );
} );

SWDATest::finish();