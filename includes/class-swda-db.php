<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SWDA_DB {

    public static function maybe_install() {
        $version = get_option( 'swda_db_version' );
        if ( $version === SWDA_VERSION ) {
            return;
        }
        self::install();
    }

    public static function install() {
        global $wpdb;

        if ( ! function_exists( 'dbDelta' ) ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }

        $charset_collate = $wpdb->get_charset_collate();

        $tables = [
            $wpdb->prefix . 'swda_artikel' => "
CREATE TABLE {$wpdb->prefix}swda_artikel (
    id bigint(20) NOT NULL AUTO_INCREMENT,
    judul varchar(255) NOT NULL DEFAULT '',
    isi longtext NOT NULL,
    penulis varchar(100) NOT NULL DEFAULT '',
    gambar varchar(255) NOT NULL DEFAULT '',
    kategori varchar(80) NOT NULL DEFAULT '',
    status varchar(20) NOT NULL DEFAULT 'publish',
    tanggal datetime DEFAULT NULL,
    updated_at datetime DEFAULT NULL,
    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    KEY status (status)
) $charset_collate;",
            $wpdb->prefix . 'swda_foto' => "
CREATE TABLE {$wpdb->prefix}swda_foto (
    id bigint(20) NOT NULL AUTO_INCREMENT,
    judul varchar(255) NOT NULL DEFAULT '',
    file varchar(255) NOT NULL DEFAULT '',
    keterangan text NOT NULL,
    uploaded_by bigint(20) NOT NULL DEFAULT 0,
    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id)
) $charset_collate;",
            $wpdb->prefix . 'swda_biaya_fakultas' => "
CREATE TABLE {$wpdb->prefix}swda_biaya_fakultas (
    id bigint(20) NOT NULL AUTO_INCREMENT,
    fakultas varchar(100) NOT NULL DEFAULT '',
    program_studi varchar(100) NOT NULL DEFAULT '',
    biaya varchar(50) NOT NULL DEFAULT '',
    mata_kuliah varchar(100) NOT NULL DEFAULT '',
    semester varchar(20) NOT NULL DEFAULT '',
    tahun_ajaran varchar(20) NOT NULL DEFAULT '',
    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id)
) $charset_collate;",
            $wpdb->prefix . 'swda_jadwal_dosen' => "
CREATE TABLE {$wpdb->prefix}swda_jadwal_dosen (
    id bigint(20) NOT NULL AUTO_INCREMENT,
    dosen varchar(100) NOT NULL DEFAULT '',
    mata_kuliah varchar(100) NOT NULL DEFAULT '',
    hari varchar(20) NOT NULL DEFAULT '',
    jam_mulai time NOT NULL DEFAULT '00:00:00',
    jam_selesai time NOT NULL DEFAULT '00:00:00',
    ruangan varchar(50) NOT NULL DEFAULT '',
    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id)
) $charset_collate;",
            $wpdb->prefix . 'swda_jadwal_event' => "
CREATE TABLE {$wpdb->prefix}swda_jadwal_event (
    id bigint(20) NOT NULL AUTO_INCREMENT,
    judul varchar(255) NOT NULL DEFAULT '',
    tanggal date NOT NULL DEFAULT '0000-00-00',
    waktu time NOT NULL DEFAULT '00:00:00',
    lokasi varchar(100) NOT NULL DEFAULT '',
    keterangan text NOT NULL,
    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id)
) $charset_collate;",
        ];

        dbDelta( $tables );

        $artikel_table = $wpdb->prefix . 'swda_artikel';
        $wpdb->query( "UPDATE {$artikel_table} SET updated_at = COALESCE(tanggal, created_at) WHERE updated_at IS NULL" );

        update_option( 'swda_db_version', SWDA_VERSION );
    }

    public static function uninstall() {
        global $wpdb;
        $tables = [
            'swda_artikel',
            'swda_foto',
            'swda_biaya_fakultas',
            'swda_jadwal_dosen',
            'swda_jadwal_event',
        ];
        foreach ( $tables as $table ) {
            $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$table};" );
        }
    }
}