<?php
require __DIR__ . '/bootstrap.php';

global $wpdb;
$wpdb->data[ $wpdb->prefix . 'swda_artikel' ] = [
    [ 'id' => 2, 'judul' => 'Artikel Satu', 'isi' => '<p>A</p>', 'penulis' => 'Admin', 'kategori' => 'Berita', 'status' => 'publish', 'tanggal' => '2026-12-01 10:00:00', 'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00' ],
    [ 'id' => 1, 'judul' => 'Draf Dua', 'isi' => '<p>B</p>', 'penulis' => 'Budi', 'kategori' => '', 'status' => 'draft', 'tanggal' => '2026-11-20 10:00:00', 'created_at' => '2026-11-20 10:00:00', 'updated_at' => null ],
];
$wpdb->data[ $wpdb->prefix . 'swda_foto' ] = [
    [ 'id' => 1, 'judul' => 'Foto Kampus', 'file' => 'https://stt.osm.co.id/f.jpg', 'keterangan' => 'Gedung', 'uploaded_by' => 7, 'created_at' => '2026-11-01 10:00:00' ],
];

function renderSwdaShell( array $getParams, array $caps ) {
    $_GET = $getParams;
    $GLOBALS['swda_caps'] = $caps;
    $admin = new SWDA_Admin();
    ob_start();
    $admin->render();
    $html = ob_get_clean();
    $_GET = [];
    return $html;
}

SWDATest::test( 'shell default: brand logo, Portal Admin, badge count, topbar, panel & shortcode lengkap', function () {
    $html = renderSwdaShell( [], [ 'edit_pages' => true, 'manage_options' => true ] );
    SWDATest::assertContains( 'swda-brand-logo', $html );
    SWDATest::assertContains( 'assets/img/logo.png', $html );
    SWDATest::assertContains( 'Portal Admin', $html );
    SWDATest::assertContains( 'MENU UTAMA', $html );
    SWDATest::assertContains( 'SISTEM', $html );
    SWDATest::assertContains( 'swda-menu-count', $html );
    SWDATest::assertContains( '<span class="swda-menu-count">2</span>', $html, 'badge jumlah artikel = 2' );
    SWDATest::assertContains( 'WP Admin (Asli)', $html );
    SWDATest::assertContains( 'index.php', $html );
    SWDATest::assertContains( 'Keluar', $html );
    SWDATest::assertContains( 'Administrator', $html );

    SWDATest::assertContains( 'id="swda-page-title"', $html );
    SWDATest::assertContains( 'id="swda-page-sub"', $html );
    SWDATest::assertContains( 'id="swda-primary-btn"', $html );
    SWDATest::assertContains( '+ Tulis Artikel', $html );
    SWDATest::assertContains( 'Lihat Website', $html );
    SWDATest::assertContains( '<section id="swda-artikel" class="swda-panel active">', $html );

    foreach ( [ '[swda_artikel]', '[swda_foto]', '[swda_biaya_fakultas]', '[swda_jadwal_dosen]', '[swda_jadwal_event]' ] as $sc ) {
        SWDATest::assertContains( $sc, $html );
    }
    SWDATest::assertContains( 'swda-shortcode-box', $html );
    SWDATest::assertContains( 'swda-copy-shortcode', $html );
    SWDATest::assertNotContains( 'options.php', $html );
    SWDATest::assertContains( 'name="swda_action" value="simpan_pengaturan"', $html );
    SWDATest::assertNotContains( 'Mode develop', $html );
    SWDATest::assertNotContains( 'Poppins', $html );
    SWDATest::assertNotContains( 'fonts.googleapis', $html );
} );

SWDATest::test( 'shell mode form edit: merender form item yang diminta, tanpa tabel daftar, tombol primer disembunyikan', function () {
    $html = renderSwdaShell( [ 'swda_form' => 'artikel', 'id' => '1' ], [ 'edit_pages' => true, 'manage_options' => true ] );
    SWDATest::assertContains( 'swda-mode-form', $html );
    SWDATest::assertContains( 'name="swda_id" value="1"', $html );
    SWDATest::assertContains( 'value="Draf Dua"', $html );
    SWDATest::assertNotContains( 'swda-artikel-table', $html );

    preg_match( '/<a[^>]*id="swda-primary-btn"[^>]*>.*<\/a>/s', $html, $m );
    SWDATest::assertTrue( ! empty( $m[0] ), 'tombol primary ditemukan' );
    SWDATest::assertContains( 'display:none', str_replace( ' ', '', $m[0] ) );
} );

SWDATest::test( 'shell mode form baru (tanpa id) merender form kosong id=0', function () {
    $html = renderSwdaShell( [ 'swda_form' => 'artikel' ], [ 'edit_pages' => true, 'manage_options' => true ] );
    SWDATest::assertContains( 'name="swda_id" value="0"', $html );
    SWDATest::assertNotContains( 'swda-artikel-table', $html );
} );

SWDATest::test( 'shell non-admin tidak melihat link WP Admin (Asli) dan role tampil Pengelola', function () {
    $html = renderSwdaShell( [], [ 'edit_pages' => true, 'manage_options' => false ] );
    SWDATest::assertNotContains( 'WP Admin (Asli)', $html );
    SWDATest::assertContains( 'Pengelola', $html );
    SWDATest::assertNotContains( 'href="#swda-pengaturan"', $html );
    SWDATest::assertNotContains( 'id="swda-pengaturan"', $html );
} );

SWDATest::test( 'enqueue memuat Media Library, Segoe UI admin.css tanpa Poppins, dan swda-core beserta localize', function () {
    $GLOBALS['swda_screen'] = 'toplevel_page_swda-dashboard';
    $GLOBALS['swda_styles'] = [];
    $GLOBALS['swda_scripts'] = [];
    $GLOBALS['swda_localized'] = [];
    $GLOBALS['swda_enqueued_media'] = false;

    $admin = new SWDA_Admin();
    $admin->enqueue();

    SWDATest::assertTrue( ! empty( $GLOBALS['swda_enqueued_media'] ), 'wp_enqueue_media dipanggil' );
    SWDATest::assertContains( 'swda-admin', array_keys( $GLOBALS['swda_styles'] ) );
    SWDATest::assertNotContains( 'swda-poppins', array_keys( $GLOBALS['swda_styles'] ) );
    SWDATest::assertContains( 'swda-core', array_keys( $GLOBALS['swda_scripts'] ) );
    SWDATest::assertContains( 'swda-admin', array_keys( $GLOBALS['swda_scripts'] ) );
    SWDATest::assertContains( 'jquery', $GLOBALS['swda_scripts']['swda-admin']['deps'] );
    SWDATest::assertContains( 'swda-core', $GLOBALS['swda_scripts']['swda-admin']['deps'] );
    SWDATest::assertContains( 'artikelFormUrl', array_keys( $GLOBALS['swda_localized']['swda-core']['SWDA_CORE_CONFIG'] ) );

    $GLOBALS['swda_styles'] = [];
    $GLOBALS['swda_scripts'] = [];
    $GLOBALS['swda_screen'] = 'dashboard';
    $admin->enqueue();
    SWDATest::assertSame( 0, count( $GLOBALS['swda_styles'] ), 'tidak enqueue di halaman lain' );
    unset( $GLOBALS['swda_screen'] );
} );

SWDATest::test( 'hide_wp_chrome_on_swda mengatur warna krem dan tidak menyembunyikan .swda-notice', function () {
    $admin = new SWDA_Admin();
    ob_start();
    $admin->hide_wp_chrome_on_swda();
    $out = ob_get_clean();
    SWDATest::assertContains( '#FAF8F5', $out );
    SWDATest::assertContains( '#wpadminbar', $out );
    SWDATest::assertNotContains( '.swda-notice', $out );
} );


SWDATest::test( 'brand sidebar memakai opsi swda_nama_universitas dan Pengaturan admin merender form POST plugin', function () {
    $prev = isset( $GLOBALS['swda_options']['swda_nama_universitas'] ) ? $GLOBALS['swda_options']['swda_nama_universitas'] : null;
    $GLOBALS['swda_options']['swda_nama_universitas'] = 'STT Kharisma Bangsa';
    $html = renderSwdaShell( [], [ 'edit_pages' => true, 'manage_options' => true ] );
    if ( $prev === null ) { unset( $GLOBALS['swda_options']['swda_nama_universitas'] ); } else { $GLOBALS['swda_options']['swda_nama_universitas'] = $prev; }

    SWDATest::assertContains( 'STT Kharisma Bangsa', $html );
    SWDATest::assertContains( 'id="swda-pengaturan"', $html );
    SWDATest::assertContains( 'swda_simpan_pengaturan', $html );
    SWDATest::assertContains( 'name="swda_nama_universitas"', $html );

    $htmlMsg = renderSwdaShell( [ 'swda_msg' => 'pengaturan_tersimpan' ], [ 'edit_pages' => true, 'manage_options' => true ] );
    SWDATest::assertContains( 'Pengaturan berhasil disimpan', $htmlMsg );
} );

SWDATest::test( 'banner peringatan muncul di dashboard bila versi migrasi DB belum sesuai SWDA_VERSION', function () {
    $prev = isset( $GLOBALS['swda_options']['swda_db_version'] ) ? $GLOBALS['swda_options']['swda_db_version'] : null;
    $GLOBALS['swda_options']['swda_db_version'] = '1.0.3';
    $html = renderSwdaShell( [], [ 'edit_pages' => true, 'manage_options' => true ] );
    if ( $prev === null ) { unset( $GLOBALS['swda_options']['swda_db_version'] ); } else { $GLOBALS['swda_options']['swda_db_version'] = $prev; }
    SWDATest::assertContains( 'swda-db-warning', $html );

    $GLOBALS['swda_options']['swda_db_version'] = SWDA_VERSION;
    $ok = renderSwdaShell( [], [ 'edit_pages' => true, 'manage_options' => true ] );
    if ( $prev === null ) { unset( $GLOBALS['swda_options']['swda_db_version'] ); } else { $GLOBALS['swda_options']['swda_db_version'] = $prev; }
    SWDATest::assertNotContains( 'swda-db-warning', $ok );
} );

SWDATest::finish();