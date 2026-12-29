<?php
require __DIR__ . '/bootstrap.php';

SWDATest::test( 'install mengirim 5 CREATE TABLE ke dbDelta tanpa IF NOT EXISTS', function () {
    $GLOBALS['swda_db_delta_queries'] = [];
    SWDA_DB::install();
    SWDATest::assertSame( 5, count( $GLOBALS['swda_db_delta_queries'] ), 'jumlah query dbDelta' );
    $all = implode( "\n", $GLOBALS['swda_db_delta_queries'] );
    SWDATest::assertNotContains( 'IF NOT EXISTS', $all );
    foreach ( [ 'swda_artikel', 'swda_foto', 'swda_biaya_fakultas', 'swda_jadwal_dosen', 'swda_jadwal_event' ] as $t ) {
        SWDATest::assertContains( $GLOBALS['wpdb']->prefix . $t, $all );
    }
} );

SWDATest::test( 'tabel artikel memiliki kolom kategori, updated_at dan PRIMARY KEY dua spasi', function () {
    $artikelSql = '';
    foreach ( $GLOBALS['swda_db_delta_queries'] as $q ) {
        if ( strpos( $q, 'swda_artikel' ) !== false ) {
            $artikelSql = $q;
        }
    }
    SWDATest::assertContains( 'kategori varchar(80)', $artikelSql );
    SWDATest::assertContains( 'updated_at datetime DEFAULT NULL', $artikelSql );
    SWDATest::assertContains( 'PRIMARY KEY  (id)', $artikelSql );
    SWDATest::assertContains( 'isi longtext NOT NULL', $artikelSql );
} );

SWDATest::test( 'kolom tabel lama lain tetap lengkap', function () {
    $all = implode( "\n", $GLOBALS['swda_db_delta_queries'] );
    foreach ( [ 'program_studi varchar(100)', 'mata_kuliah varchar(100)', 'tahun_ajaran varchar(20)', 'jam_mulai time', 'ruangan varchar(50)', 'lokasi varchar(100)', 'uploaded_by bigint(20)' ] as $col ) {
        SWDATest::assertContains( $col, $all );
    }
} );

SWDATest::test( 'backfill updated_at dari tanggal/created_at berjalan', function () {
    $wpdb = $GLOBALS['wpdb'];
    $wpdb->data[ $wpdb->prefix . 'swda_artikel' ] = [
        [ 'id' => 1, 'judul' => 'A', 'tanggal' => '2026-10-01 08:00:00', 'created_at' => '2026-09-01 08:00:00', 'updated_at' => null ],
    ];
    SWDA_DB::install();
    SWDATest::assertSame( '2026-10-01 08:00:00', $wpdb->data[ $wpdb->prefix . 'swda_artikel' ][0]['updated_at'] );
} );

SWDATest::test( 'install dan maybe_install menyimpan opsi swda_db_version', function () {
    $GLOBALS['swda_options']['swda_db_version'] = '0.0.0-old';
    SWDA_DB::maybe_install();
    SWDATest::assertSame( SWDA_VERSION, get_option( 'swda_db_version' ) );

    $GLOBALS['swda_db_delta_queries'] = [];
    $GLOBALS['swda_options']['swda_db_version'] = SWDA_VERSION;
    SWDA_DB::maybe_install();
    SWDATest::assertSame( 0, count( $GLOBALS['swda_db_delta_queries'] ), 'tidak install ulang bila versi sama' );
} );


SWDATest::test( 'migrasi gagal (kolom tidak bertambah / last_error) TIDAK mengunci swda_db_version', function () {
    $wpdb = $GLOBALS['wpdb'];
    // Simulasikan skema lama v1.0.3 tanpa kategori & updated_at
    $wpdb->schemaColumns[ $wpdb->prefix . 'swda_artikel' ] = [ 'id', 'judul', 'isi', 'penulis', 'gambar', 'status', 'tanggal', 'created_at' ];
    $wpdb->failDelta = true;
    $wpdb->last_error = '';
    $GLOBALS['swda_options']['swda_db_version'] = '1.0.3';

    $ok = SWDA_DB::install();
    SWDATest::assertTrue( $ok === false, 'install() harus mengembalikan false saat migrasi gagal' );
    SWDATest::assertSame( '1.0.3', get_option( 'swda_db_version' ), 'opsi versi tidak boleh diperbarui bila migrasi gagal' );

    // maybe_install harus mencoba lagi pada request admin berikutnya
    $wpdb->failDelta = false;
    $wpdb->last_error = '';
    SWDA_DB::maybe_install();
    SWDATest::assertSame( SWDA_VERSION, get_option( 'swda_db_version' ), 'setelah gagal, maybe_install berikutnya harus bisa berhasil' );
    SWDATest::assertTrue( $wpdb->hasColumns( $wpdb->prefix . 'swda_artikel', [ 'kategori', 'updated_at' ] ), 'kolom kini lengkap' );
} );

SWDATest::test( 'migrasi di-hook ke admin_init prioritas awal, bukan plugins_loaded frontend', function () {
    $main = file_get_contents( dirname( __DIR__ ) . '/stt-widya-agape-dashboard.php' );
    SWDATest::assertContains( "add_action( 'admin_init', [ 'SWDA_DB', 'maybe_install' ], 1 );", $main );
    SWDATest::assertNotContains( 'SWDA_DB::maybe_install();', $main, 'jangan panggil maybe_install langsung di closure plugins_loaded' );
} );

SWDATest::finish();