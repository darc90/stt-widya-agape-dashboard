<?php
require __DIR__ . '/bootstrap.php';

function runSwdaPost( array $payload ) {
    $dump = tempnam( sys_get_temp_dir(), 'swda_db_' );
    $payload['dump_file'] = $dump;
    $b64 = base64_encode( json_encode( $payload ) );
    $worker = __DIR__ . '/post-worker.php';

    $desc = [
        0 => [ 'pipe', 'r' ],
        1 => [ 'pipe', 'w' ],
        2 => [ 'pipe', 'w' ],
    ];
    $proc = proc_open( [ PHP_BINARY, $worker, $b64 ], $desc, $pipes );
    if ( ! is_resource( $proc ) ) {
        throw new RuntimeException( 'Gagal menjalankan subproses PHP' );
    }
    fclose( $pipes[0] );
    $out = stream_get_contents( $pipes[1] );
    $err = stream_get_contents( $pipes[2] );
    fclose( $pipes[1] );
    fclose( $pipes[2] );
    $code = proc_close( $proc );

    $decoded = json_decode( (string) file_get_contents( $dump ), true );
    unlink( $dump );
    $tables = isset( $decoded['data'] ) ? $decoded['data'] : ( is_array( $decoded ) ? $decoded : [] );
    $transients = isset( $decoded['transients'] ) ? $decoded['transients'] : [];

    return [ 'out' => (string) $out, 'err' => (string) $err, 'code' => $code, 'tables' => $tables, 'transients' => $transients ];
}

// --- Unit murni ---

SWDATest::test( 'inisial mengembalikan 1-2 huruf kapital atau tanda tanya', function () {
    SWDATest::assertSame( 'TR', SWDA_Artikel::inisial( 'Tim Redaksi' ) );
    SWDATest::assertSame( 'A', SWDA_Artikel::inisial( 'Admin' ) );
    SWDATest::assertSame( '?', SWDA_Artikel::inisial( '' ) );
    SWDATest::assertSame( 'SN', SWDA_Artikel::inisial( 'Siti Nur Aini' ) );
} );

SWDATest::test( 'format_tanggal menghasilkan tanggal Indonesia panjang & pendek', function () {
    SWDATest::assertSame( '28 Okt 2026', SWDA_Artikel::format_tanggal( '2026-10-28 14:00:00' ) );
    SWDATest::assertSame( '29 Des', SWDA_Artikel::format_tanggal( '2026-12-29 08:00:00', true ) );
    SWDATest::assertSame( '—', SWDA_Artikel::format_tanggal( null ) );
    SWDATest::assertSame( '—', SWDA_Artikel::format_tanggal( '0000-00-00 00:00:00' ) );
} );

SWDATest::test( 'normalize_datetime menerima datetime-local dan menolak tanggal mustahil', function () {
    SWDATest::assertSame( '2026-12-29 09:30:00', SWDA_Artikel::normalize_datetime( '2026-12-29T09:30', '2026-01-01 00:00:00' ) );
    SWDATest::assertSame( '2026-12-29 09:30:00', SWDA_Artikel::normalize_datetime( '2026-12-29 09:30', '2026-01-01 00:00:00' ) );
    SWDATest::assertSame( '2026-12-29 09:30:15', SWDA_Artikel::normalize_datetime( '2026-12-29 09:30:15', '2026-01-01 00:00:00' ) );
    SWDATest::assertSame( '2026-12-29 12:00:00', SWDA_Artikel::normalize_datetime( '2026-02-30T10:00', '2026-12-29 12:00:00' ) );
    SWDATest::assertSame( '2026-12-29 12:00:00', SWDA_Artikel::normalize_datetime( 'sampah', '2026-12-29 12:00:00' ) );
} );

SWDATest::test( 'stats dan list_items akurat dan terurut', function () {
    global $wpdb;
    $t = SWDA_Artikel::table();
    $wpdb->data[ $t ] = [
        [ 'id' => 1, 'judul' => 'Satu', 'status' => 'publish', 'tanggal' => '2026-10-01 10:00:00', 'created_at' => '2026-09-01 10:00:00', 'updated_at' => '2026-10-05 10:00:00' ],
        [ 'id' => 2, 'judul' => 'Dua', 'status' => 'draft', 'tanggal' => '2026-11-01 10:00:00', 'created_at' => '2026-11-01 10:00:00', 'updated_at' => '2026-11-02 10:00:00' ],
        [ 'id' => 3, 'judul' => 'Tiga', 'status' => 'publish', 'tanggal' => '2026-12-01 10:00:00', 'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-29 10:00:00' ],
        [ 'id' => 4, 'judul' => 'Empat', 'status' => 'publish', 'tanggal' => '2026-11-15 10:00:00', 'created_at' => '2026-11-15 10:00:00', 'updated_at' => '2026-11-16 10:00:00' ],
    ];
    $stats = SWDA_Artikel::stats();
    SWDATest::assertSame( 4, $stats['total'] );
    SWDATest::assertSame( 3, $stats['publish'] );
    SWDATest::assertSame( 1, $stats['draft'] );
    SWDATest::assertSame( '29 Des', $stats['last_label'] );

    $list = SWDA_Artikel::list_items();
    SWDATest::assertSame( 3, (int) $list[0]->id );
    SWDATest::assertSame( 4, (int) $list[1]->id );
    SWDATest::assertSame( 2, (int) $list[2]->id );
    SWDATest::assertSame( 1, (int) $list[3]->id );

    $wpdb->data[ $t ] = [];
    $empty = SWDA_Artikel::stats();
    SWDATest::assertSame( 0, $empty['total'] );
    SWDATest::assertSame( '—', $empty['last_label'] );
} );

// --- Handler POST via subproses ---

SWDATest::test( 'save_artikel baru Terbit: sanitasi XSS, fallback penulis, tanggal & redirect bersih', function () {
    $r = runSwdaPost( [
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '0',
            'swda_submit_status' => 'publish',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => 'Judul Uji',
            'kategori' => 'Kuliah Umum',
            'isi' => '<p>Paragraf <strong>tebal</strong></p><script>alert(1)</script>',
            'penulis' => '',
            'gambar' => 'https://stt.osm.co.id/wp-content/uploads/foto.jpg',
            'tanggal' => '2026-12-29T09:30',
        ],
        'caps' => [ 'edit_pages' => true ],
    ] );
    SWDATest::assertSame( 0, $r['code'], 'exit code: ' . $r['out'] . ' ' . $r['err'] );
    SWDATest::assertContains( 'REDIRECT:https://example.test/wp-admin/admin.php?page=swda-dashboard&swda_msg=tersimpan#swda-artikel', $r['out'] );
    SWDATest::assertNotContains( '<p>', $r['out'], 'tidak boleh ada output HTML setelah redirect (exit harus dipanggil)' );

    $rows = $r['tables']['wp_swda_artikel'];
    SWDATest::assertSame( 1, count( $rows ) );
    $row = $rows[0];
    SWDATest::assertSame( 'publish', $row['status'] );
    SWDATest::assertContains( '<strong>tebal</strong>', $row['isi'] );
    SWDATest::assertNotContains( '<script', $row['isi'] );
    SWDATest::assertSame( 'Admin', $row['penulis'] );
    SWDATest::assertSame( '2026-12-29 09:30:00', $row['tanggal'] );
    SWDATest::assertSame( 'Kuliah Umum', $row['kategori'] );
    SWDATest::assertSame( 'https://stt.osm.co.id/wp-content/uploads/foto.jpg', $row['gambar'] );
} );

SWDATest::test( 'tombol Simpan sebagai Draf menimpa status menjadi draft', function () {
    $r = runSwdaPost( [
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '0',
            'status' => 'publish',
            'swda_submit_status' => 'draft',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => 'Draf Baru',
            'isi' => '<p>Draf</p>',
        ],
        'caps' => [ 'edit_pages' => true ],
    ] );
    SWDATest::assertSame( 0, $r['code'], $r['out'] . ' ' . $r['err'] );
    SWDATest::assertSame( 'draft', $r['tables']['wp_swda_artikel'][0]['status'] );
} );

SWDATest::test( 'edit artikel existing memperbarui baris tanpa menduplikasi', function () {
    $r = runSwdaPost( [
        'tables' => [
            'wp_swda_artikel' => [
                [ 'id' => 5, 'judul' => 'Lama', 'isi' => '<p>Lama</p>', 'status' => 'draft', 'tanggal' => '2026-10-01 10:00:00', 'created_at' => '2026-10-01 10:00:00' ],
            ],
        ],
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '5',
            'swda_submit_status' => 'publish',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => 'Judul Baru',
            'isi' => '<p>Baru</p>',
        ],
        'caps' => [ 'edit_pages' => true ],
    ] );
    SWDATest::assertSame( 0, $r['code'], $r['out'] . ' ' . $r['err'] );
    $rows = $r['tables']['wp_swda_artikel'];
    SWDATest::assertSame( 1, count( $rows ) );
    SWDATest::assertSame( 'Judul Baru', $rows[0]['judul'] );
    SWDATest::assertSame( 5, (int) $rows[0]['id'] );
    SWDATest::assertSame( 'publish', $rows[0]['status'] );
} );

SWDATest::test( 'judul kosong menolak simpan dan redirect dengan pesan judul_kosong', function () {
    $r = runSwdaPost( [
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '0',
            'swda_submit_status' => 'publish',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => '   ',
            'isi' => '<p>Isi</p>',
        ],
        'caps' => [ 'edit_pages' => true ],
    ] );
    SWDATest::assertSame( 0, $r['code'], $r['out'] . ' ' . $r['err'] );
    SWDATest::assertContains( 'swda_msg=judul_kosong', $r['out'] );
    SWDATest::assertTrue( empty( $r['tables']['wp_swda_artikel'] ), 'tidak boleh insert artikel tanpa judul' );
} );

SWDATest::test( 'hapus_artikel menghapus id target dengan nonce dan kembali ke tab artikel', function () {
    $r = runSwdaPost( [
        'tables' => [
            'wp_swda_artikel' => [
                [ 'id' => 1, 'judul' => 'A' ],
                [ 'id' => 2, 'judul' => 'B' ],
            ],
        ],
        'post' => [
            'swda_action' => 'hapus_artikel',
            'swda_id' => '2',
            '_wpnonce' => swda_test_nonce( 'swda_hapus_artikel_2' ),
        ],
        'caps' => [ 'edit_pages' => true ],
    ] );
    SWDATest::assertSame( 0, $r['code'], $r['out'] . ' ' . $r['err'] );
    SWDATest::assertContains( 'swda_msg=dihapus_artikel#swda-artikel', $r['out'] );
    $rows = $r['tables']['wp_swda_artikel'];
    SWDATest::assertSame( 1, count( $rows ) );
    SWDATest::assertSame( 1, (int) $rows[0]['id'] );
} );

SWDATest::test( 'hapus generik modul lain berhasil lewat whitelist (foto)', function () {
    $r = runSwdaPost( [
        'tables' => [
            'wp_swda_foto' => [ [ 'id' => 3, 'judul' => 'Foto 3' ], [ 'id' => 4, 'judul' => 'Foto 4' ] ],
        ],
        'post' => [
            'swda_action' => 'hapus',
            'swda_table' => 'foto',
            'swda_id' => '3',
            '_wpnonce' => swda_test_nonce( 'swda_hapus_3' ),
        ],
        'caps' => [ 'edit_pages' => true ],
    ] );
    SWDATest::assertSame( 0, $r['code'], $r['out'] . ' ' . $r['err'] );
    SWDATest::assertContains( 'swda_msg=dihapus_foto#swda-foto', $r['out'] );
    SWDATest::assertSame( 1, count( $r['tables']['wp_swda_foto'] ) );
} );

SWDATest::test( 'aman: swda_table arbitrer (wp_users) DITOLAK dan tidak menghapus apa pun', function () {
    $r = runSwdaPost( [
        'tables' => [
            'wp_users' => [ [ 'ID' => 1, 'user_login' => 'admin' ] ],
            'wp_swda_foto' => [ [ 'id' => 1, 'judul' => 'Foto' ] ],
        ],
        'post' => [
            'swda_action' => 'hapus',
            'swda_table' => 'wp_users',
            'swda_id' => '1',
            '_wpnonce' => swda_test_nonce( 'swda_hapus_1' ),
        ],
        'caps' => [ 'edit_pages' => true, 'manage_options' => true ],
    ] );
    SWDATest::assertTrue( $r['code'] !== 0, 'handler harus gagal/die untuk tabel di luar whitelist' );
    SWDATest::assertContains( 'Modul tidak dikenal', $r['out'] );
    SWDATest::assertNotContains( 'REDIRECT:', $r['out'] );
    SWDATest::assertSame( 1, count( $r['tables']['wp_users'] ) );
    SWDATest::assertSame( 1, count( $r['tables']['wp_swda_foto'] ) );
} );

SWDATest::test( 'aman: user tanpa edit_pages tidak bisa menyimpan artikel', function () {
    $r = runSwdaPost( [
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '0',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => 'Tidak Sah',
        ],
        'caps' => [ 'edit_pages' => false ],
    ] );
    SWDATest::assertTrue( $r['code'] !== 0 );
    SWDATest::assertContains( 'Akses ditolak', $r['out'] );
    SWDATest::assertNotContains( 'REDIRECT:', $r['out'] );
    SWDATest::assertTrue( empty( $r['tables']['wp_swda_artikel'] ) );
} );

SWDATest::test( 'aman: nonce salah menolak simpan dan hapus', function () {
    $r1 = runSwdaPost( [
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '0',
            '_wpnonce' => 'nonce-palsu',
            'judul' => 'Hack',
        ],
        'caps' => [ 'edit_pages' => true ],
    ] );
    SWDATest::assertTrue( $r1['code'] !== 0 );
    SWDATest::assertContains( 'Nonce tidak valid', $r1['out'] );
    SWDATest::assertTrue( empty( $r1['tables']['wp_swda_artikel'] ) );

    $r2 = runSwdaPost( [
        'tables' => [ 'wp_swda_artikel' => [ [ 'id' => 9, 'judul' => 'Aman' ] ] ],
        'post' => [
            'swda_action' => 'hapus_artikel',
            'swda_id' => '9',
            '_wpnonce' => 'nonce-palsu',
        ],
        'caps' => [ 'edit_pages' => true ],
    ] );
    SWDATest::assertTrue( $r2['code'] !== 0 );
    SWDATest::assertContains( 'Nonce tidak valid', $r2['out'] );
    SWDATest::assertSame( 1, count( $r2['tables']['wp_swda_artikel'] ) );
} );


SWDATest::test( 'batas panjang server: judul 255, penulis 100, gambar 255', function () {
    $r = runSwdaPost( [
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '0',
            'swda_submit_status' => 'publish',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => str_repeat( 'A', 400 ),
            'penulis' => str_repeat( 'B', 150 ),
            'gambar' => 'https://example.com/' . str_repeat( 'c', 300 ) . '.jpg',
            'isi' => '<p>Isi</p>',
        ],
    ] );
    SWDATest::assertSame( 0, $r['code'], $r['out'] . ' ' . $r['err'] );
    $row = $r['tables']['wp_swda_artikel'][0];
    SWDATest::assertSame( 255, strlen( $row['judul'] ) );
    SWDATest::assertSame( 100, strlen( $row['penulis'] ) );
    SWDATest::assertTrue( strlen( $row['gambar'] ) <= 255, 'panjang gambar maks 255, dapat ' . strlen( $row['gambar'] ) );
} );

SWDATest::test( 'gagal INSERT di DB -> pesan gagal_simpan (bukan tersimpan) dan old input disimpan', function () {
    $r = runSwdaPost( [
        'fail_insert' => true,
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '0',
            'swda_submit_status' => 'publish',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => 'Artikel Gagal DB',
            'isi' => '<p>Isi penting 500 kata</p>',
        ],
    ] );
    SWDATest::assertSame( 0, $r['code'], $r['out'] . ' ' . $r['err'] );
    SWDATest::assertContains( 'swda_msg=gagal_simpan', $r['out'] );
    SWDATest::assertNotContains( 'swda_msg=tersimpan', $r['out'] );
    SWDATest::assertTrue( empty( $r['tables']['wp_swda_artikel'] ), 'baris tidak bertambah' );
    $hasTransientOld = false;
    foreach ( $r['transients'] as $k => $v ) {
        if ( strpos( $k, 'swda_old_artikel_' ) === 0 && isset( $v['isi'] ) ) {
            $hasTransientOld = true;
            SWDATest::assertSame( 'Artikel Gagal DB', $v['judul'] );
        }
    }
    SWDATest::assertTrue( $hasTransientOld, 'transient old input harus disimpan saat gagal simpan' );
} );

SWDATest::test( 'gagal UPDATE di DB -> pesan gagal_simpan; UPDATE tanpa perubahan (0) tetap dianggap sukses', function () {
    $seed = [
        'wp_swda_artikel' => [
            [ 'id' => 5, 'judul' => 'Judul Sama', 'isi' => '<p>Isi</p>', 'status' => 'draft', 'kategori' => '', 'penulis' => 'Admin', 'gambar' => '', 'tanggal' => '2026-12-29 10:00:00', 'created_at' => '2026-12-29 10:00:00' ],
        ],
    ];
    $rFail = runSwdaPost( [
        'tables' => $seed,
        'fail_update' => true,
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '5',
            'swda_submit_status' => 'draft',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => 'Judul Sama',
            'isi' => '<p>Isi</p>',
            'status' => 'draft',
            'tanggal' => '2026-12-29T10:00',
        ],
    ] );
    SWDATest::assertSame( 0, $rFail['code'], $rFail['out'] . ' ' . $rFail['err'] );
    SWDATest::assertContains( 'swda_msg=gagal_simpan', $rFail['out'] );
    SWDATest::assertNotContains( 'swda_msg=tersimpan', $rFail['out'] );

    $nowMysql = current_time( 'mysql' );
    $seedUnchanged = [
        'wp_swda_artikel' => [
            [ 'id' => 5, 'judul' => 'Judul Sama', 'isi' => '<p>Isi</p>', 'status' => 'draft', 'kategori' => '', 'penulis' => 'Admin', 'gambar' => '', 'tanggal' => '2026-12-29 10:00:00', 'created_at' => '2026-12-29 10:00:00', 'updated_at' => $nowMysql ],
        ],
    ];
    $rOkZero = runSwdaPost( [
        'tables' => $seedUnchanged,
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '5',
            'swda_submit_status' => 'draft',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => 'Judul Sama',
            'isi' => '<p>Isi</p>',
            'penulis' => 'Admin',
            'status' => 'draft',
            'tanggal' => '2026-12-29T10:00',
        ],
    ] );
    SWDATest::assertSame( 0, $rOkZero['code'], $rOkZero['out'] . ' ' . $rOkZero['err'] );
    SWDATest::assertContains( 'swda_msg=tersimpan', $rOkZero['out'] );
} );

SWDATest::test( 'edit ID yang sudah terhapus tidak membuat artikel baru diam-diam', function () {
    $r = runSwdaPost( [
        'tables' => [ 'wp_swda_artikel' => [] ],
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '99',
            'swda_submit_status' => 'publish',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => 'Hantu',
            'isi' => '<p>Jangan muncul</p>',
        ],
    ] );
    SWDATest::assertSame( 0, $r['code'], $r['out'] . ' ' . $r['err'] );
    SWDATest::assertContains( 'artikel_tidak_ditemukan', $r['out'] );
    SWDATest::assertNotContains( 'swda_msg=tersimpan', $r['out'] );
    SWDATest::assertTrue( empty( $r['tables']['wp_swda_artikel'] ), 'tidak boleh insert baris baru untuk ID mati' );
} );

SWDATest::test( 'gagal DELETE di DB -> pesan gagal_hapus_artikel dan baris tetap ada', function () {
    $r = runSwdaPost( [
        'tables' => [ 'wp_swda_artikel' => [ [ 'id' => 4, 'judul' => 'Masih Ada' ] ] ],
        'fail_delete' => true,
        'post' => [
            'swda_action' => 'hapus_artikel',
            'swda_id' => '4',
            '_wpnonce' => swda_test_nonce( 'swda_hapus_artikel_4' ),
        ],
    ] );
    SWDATest::assertSame( 0, $r['code'], $r['out'] . ' ' . $r['err'] );
    SWDATest::assertContains( 'gagal_hapus_artikel', $r['out'] );
    SWDATest::assertSame( 1, count( $r['tables']['wp_swda_artikel'] ) );

    $r2 = runSwdaPost( [
        'tables' => [ 'wp_swda_foto' => [ [ 'id' => 4, 'judul' => 'Foto' ] ] ],
        'fail_delete' => true,
        'post' => [
            'swda_action' => 'hapus',
            'swda_table' => 'foto',
            'swda_id' => '4',
            '_wpnonce' => swda_test_nonce( 'swda_hapus_4' ),
        ],
    ] );
    SWDATest::assertContains( 'gagal_hapus_foto', $r2['out'] );
    SWDATest::assertSame( 1, count( $r2['tables']['wp_swda_foto'] ) );
} );

SWDATest::test( 'judul hanya spasi -> redirect judul_kosong membawa transient old input lengkap', function () {
    $r = runSwdaPost( [
        'post' => [
            'swda_action' => 'save_artikel',
            'swda_id' => '0',
            'swda_submit_status' => 'draft',
            '_wpnonce' => swda_test_nonce( 'swda_save_artikel' ),
            'judul' => '   ',
            'kategori' => 'Pengumuman',
            'penulis' => 'Budi',
            'isi' => '<p>Naskah panjang yang tidak boleh hilang</p>',
        ],
    ] );
    SWDATest::assertSame( 0, $r['code'] );
    SWDATest::assertContains( 'swda_msg=judul_kosong', $r['out'] );
    $found = null;
    foreach ( $r['transients'] as $k => $v ) {
        if ( strpos( $k, 'swda_old_artikel_' ) === 0 ) { $found = $v; }
    }
    SWDATest::assertTrue( is_array( $found ), 'transient old input tersedia' );
    SWDATest::assertSame( '<p>Naskah panjang yang tidak boleh hilang</p>', $found['isi'] );
    SWDATest::assertSame( 'draft', $found['status'] );
} );

SWDATest::test( 'simpan_pengaturan: admin berhasil & redirect ke tab pengaturan; non-admin ditolak; nonce salah ditolak', function () {
    $ok = runSwdaPost( [
        'post' => [
            'swda_action' => 'simpan_pengaturan',
            '_wpnonce' => swda_test_nonce( 'swda_simpan_pengaturan' ),
            'swda_nama_universitas' => 'Sekolah Tinggi Teologi Widya Agape',
        ],
        'caps' => [ 'edit_pages' => true, 'manage_options' => true ],
    ] );
    SWDATest::assertSame( 0, $ok['code'], $ok['out'] . ' ' . $ok['err'] );
    SWDATest::assertContains( 'swda_msg=pengaturan_tersimpan#swda-pengaturan', $ok['out'] );

    $noCap = runSwdaPost( [
        'post' => [
            'swda_action' => 'simpan_pengaturan',
            '_wpnonce' => swda_test_nonce( 'swda_simpan_pengaturan' ),
            'swda_nama_universitas' => 'Hack',
        ],
        'caps' => [ 'edit_pages' => true, 'manage_options' => false ],
    ] );
    SWDATest::assertTrue( $noCap['code'] !== 0 );
    SWDATest::assertContains( 'Akses ditolak', $noCap['out'] );

    $badNonce = runSwdaPost( [
        'post' => [
            'swda_action' => 'simpan_pengaturan',
            '_wpnonce' => 'palsu',
            'swda_nama_universitas' => 'Hack',
        ],
        'caps' => [ 'edit_pages' => true, 'manage_options' => true ],
    ] );
    SWDATest::assertTrue( $badNonce['code'] !== 0 );
    SWDATest::assertContains( 'Nonce tidak valid', $badNonce['out'] );
} );

SWDATest::finish();