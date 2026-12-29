<?php
require __DIR__ . '/bootstrap.php';

global $wpdb;
$t = $wpdb->prefix . 'swda_artikel';
$wpdb->data[ $t ] = [
    [ 'id' => 1, 'judul' => 'Artikel Draft Rahasia', 'isi' => '<p>Isi draft</p>', 'penulis' => 'Budi', 'kategori' => 'Internal', 'status' => 'draft', 'tanggal' => '2026-12-28 10:00:00', 'created_at' => '2026-12-28 10:00:00', 'gambar' => '' ],
    [ 'id' => 2, 'judul' => 'Kuliah Umum Publik', 'isi' => '<p>Isi <strong>publik</strong></p><script>alert(1)</script>', 'penulis' => 'Tim Redaksi', 'kategori' => 'Kuliah Umum', 'status' => 'publish', 'tanggal' => '2026-10-28 14:00:00', 'created_at' => '2026-10-20 10:00:00', 'gambar' => 'https://stt.osm.co.id/wp-content/uploads/kuliah.jpg' ],
    [ 'id' => 3, 'judul' => 'Berita Terbit Kedua', 'isi' => 'Paragraf polos tanpa tag p', 'penulis' => 'Admin', 'kategori' => '', 'status' => 'publish', 'tanggal' => '2026-12-01 09:00:00', 'created_at' => '2026-12-01 09:00:00', 'gambar' => '' ],
    [ 'id' => 4, 'judul' => 'Status Aneh', 'isi' => '<p>hidden</p>', 'penulis' => 'Admin', 'kategori' => '', 'status' => 'private', 'tanggal' => '2026-12-20 09:00:00', 'created_at' => '2026-12-20 09:00:00', 'gambar' => '' ],
];

SWDATest::test( 'shortcode artikel hanya menampilkan status publish terurut tanggal DESC, id DESC', function () {
    $pub = new SWDA_Public();
    $html = $pub->artikel();

    SWDATest::assertNotContains( 'Artikel Draft Rahasia', $html );
    SWDATest::assertNotContains( 'Isi draft', $html );
    SWDATest::assertNotContains( 'Status Aneh', $html );
    SWDATest::assertContains( 'Kuliah Umum Publik', $html );
    SWDATest::assertContains( 'Berita Terbit Kedua', $html );

    $pos2 = strpos( $html, 'Berita Terbit Kedua' );
    $pos1 = strpos( $html, 'Kuliah Umum Publik' );
    SWDATest::assertTrue( $pos2 !== false && $pos1 !== false && $pos2 < $pos1, 'artikel 1 Des harus muncul sebelum 28 Okt' );
} );

SWDATest::test( 'shortcode artikel merender kartu, kategori, penulis, tanggal indo, isi aman, dan gambar opsional', function () {
    $pub = new SWDA_Public();
    $html = $pub->artikel();

    SWDATest::assertContains( '<div class="swda-public-artikel">', $html );
    SWDATest::assertContains( 'swda-pub-card', $html );
    SWDATest::assertContains( 'swda-pub-kategori', $html );
    SWDATest::assertContains( 'Kuliah Umum', $html );
    SWDATest::assertContains( 'Tim Redaksi', $html );
    SWDATest::assertContains( '28 Okt 2026', $html );
    SWDATest::assertContains( '<strong>publik</strong>', $html );
    SWDATest::assertNotContains( '<script>', $html );
    SWDATest::assertContains( '<p>Paragraf polos tanpa tag p</p>', $html );
    SWDATest::assertContains( 'https://stt.osm.co.id/wp-content/uploads/kuliah.jpg', $html );
} );

SWDATest::test( 'shortcode artikel menyisipkan link CSS public.css tepat satu kali walau dipanggil berulang', function () {
    $script = 'require ' . var_export( __DIR__ . '/bootstrap.php', true ) . ';'
        . 'global $wpdb; $wpdb->data["wp_swda_artikel"] = [[' . "'id'=>1,'judul'=>'A','isi'=>'<p>A</p>','status'=>'publish'" . ']];'
        . '$p = new SWDA_Public(); echo $p->artikel() . "===SPLIT===" . $p->artikel();';
    $tmp = tempnam( sys_get_temp_dir(), 'swda_css_' ) . '.php';
    file_put_contents( $tmp, '<?php ' . $script );
    $raw = (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $tmp ) );
    unlink( $tmp );

    $parts = explode( '===SPLIT===', $raw );
    SWDATest::assertSame( 2, count( $parts ), 'dua bagian output dipisah marker' );
    SWDATest::assertContains( '<link rel="stylesheet"', $parts[0] );
    SWDATest::assertContains( 'assets/public.css', $parts[0] );
    SWDATest::assertNotContains( 'assets/public.css', $parts[1] );
} );

SWDATest::test( 'shortcode artikel tanpa artikel terbit menampilkan pesan kosong dan tetap memuat CSS', function () {
    global $wpdb;
    $t = $wpdb->prefix . 'swda_artikel';
    $backup = $wpdb->data[ $t ];
    $wpdb->data[ $t ] = [
        [ 'id' => 9, 'judul' => 'Draft Saja', 'isi' => '<p>x</p>', 'status' => 'draft', 'tanggal' => '2026-12-01 10:00:00' ],
    ];

    // Reset static flag via instance baru pada proses yang sudah pernah memanggil -> pakai proses terpisah agar murni
    $code = 'require ' . var_export( __DIR__ . '/bootstrap.php', true ) . ';'
        . 'global $wpdb; $wpdb->data["wp_swda_artikel"] = [[' . "'id'=>9,'judul'=>'Draft Saja','isi'=>'<p>x</p>','status'=>'draft'" . ']];'
        . '$p = new SWDA_Public(); echo $p->artikel();';
    $tmp = tempnam( sys_get_temp_dir(), 'swda_pub_' ) . '.php';
    file_put_contents( $tmp, '<?php ' . $code );
    $out = shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $tmp ) );
    unlink( $tmp );

    $wpdb->data[ $t ] = $backup;

    SWDATest::assertNotContains( 'Draft Saja', (string) $out );
    SWDATest::assertContains( 'swda-public-artikel', (string) $out );
    SWDATest::assertContains( 'Belum ada artikel', (string) $out );
    SWDATest::assertContains( 'assets/public.css', (string) $out );
} );

SWDATest::test( 'file assets/public.css ada dan scoped di .swda-public-artikel serta tanpa Poppins', function () {
    $cssFile = SWDA_DIR . 'assets/public.css';
    SWDATest::assertTrue( file_exists( $cssFile ), 'assets/public.css harus ada' );
    $css = file_get_contents( $cssFile );
    SWDATest::assertContains( '.swda-public-artikel', $css );
    SWDATest::assertContains( '.swda-pub-card', $css );
    SWDATest::assertNotContains( 'Poppins', $css );
    SWDATest::assertNotContains( 'fonts.googleapis', $css );
} );

SWDATest::finish();