<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SWDA_Public {

    public function __construct() {
        add_shortcode( 'swda_artikel', [ $this, 'artikel' ] );
        add_shortcode( 'swda_foto', [ $this, 'foto' ] );
        add_shortcode( 'swda_biaya_fakultas', [ $this, 'biaya_fakultas' ] );
        add_shortcode( 'swda_jadwal_dosen', [ $this, 'jadwal_dosen' ] );
        add_shortcode( 'swda_jadwal_event', [ $this, 'jadwal_event' ] );
    }

    private static function ambil( $tabel ) {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM {$tabel} ORDER BY id DESC" );
    }

    public function artikel() {
        $rows = self::ambil( $GLOBALS['wpdb']->prefix . 'swda_artikel' );
        $out = '<div class="swda-artikel">';
        foreach ( $rows as $r ) {
            $out .= '<article><h3>' . esc_html( $r->judul ) . '</h3>';
            $out .= '<p>' . esc_html( $r->penulis ) . ' | ' . esc_html( $r->tanggal ) . '</p>';
            $out .= wp_kses_post( $r->isi );
            $out .= '</article>';
        }
        $out .= '</div>';
        return $out;
    }

    public function foto() {
        $rows = self::ambil( $GLOBALS['wpdb']->prefix . 'swda_foto' );
        $out = '<div class="swda-foto">';
        foreach ( $rows as $r ) {
            $out .= '<figure><img src="' . esc_url( $r->file ) . '" alt="' . esc_attr( $r->judul ) . '" />';
            $out .= '<figcaption>' . esc_html( $r->keterangan ) . '</figcaption></figure>';
        }
        $out .= '</div>';
        return $out;
    }

    public function biaya_fakultas() {
        $rows = self::ambil( $GLOBALS['wpdb']->prefix . 'swda_biaya_fakultas' );
        $out = '<table class="swda-tabel"><thead><tr><th>Fakultas</th><th>Prodi</th><th>Biaya</th><th>Mata Kuliah</th><th>Semester</th><th>Tahun Ajaran</th></tr></thead><tbody>';
        foreach ( $rows as $r ) {
            $out .= '<tr><td>' . esc_html( $r->fakultas ) . '</td><td>' . esc_html( $r->program_studi ) . '</td>';
            $out .= '<td>' . esc_html( $r->biaya ) . '</td><td>' . esc_html( $r->mata_kuliah ) . '</td>';
            $out .= '<td>' . esc_html( $r->semester ) . '</td><td>' . esc_html( $r->tahun_ajaran ) . '</td></tr>';
        }
        $out .= '</tbody></table>';
        return $out;
    }

    public function jadwal_dosen() {
        $rows = self::ambil( $GLOBALS['wpdb']->prefix . 'swda_jadwal_dosen' );
        $out = '<table class="swda-tabel"><thead><tr><th>Dosen</th><th>Mata Kuliah</th><th>Hari</th><th>Jam Mulai</th><th>Jam Selesai</th><th>Ruangan</th></tr></thead><tbody>';
        foreach ( $rows as $r ) {
            $out .= '<tr><td>' . esc_html( $r->dosen ) . '</td><td>' . esc_html( $r->mata_kuliah ) . '</td>';
            $out .= '<td>' . esc_html( $r->hari ) . '</td><td>' . esc_html( $r->jam_mulai ) . '</td>';
            $out .= '<td>' . esc_html( $r->jam_selesai ) . '</td><td>' . esc_html( $r->ruangan ) . '</td></tr>';
        }
        $out .= '</tbody></table>';
        return $out;
    }

    public function jadwal_event() {
        $rows = self::ambil( $GLOBALS['wpdb']->prefix . 'swda_jadwal_event' );
        $out = '<table class="swda-tabel"><thead><tr><th>Judul</th><th>Tanggal</th><th>Waktu</th><th>Lokasi</th><th>Keterangan</th></tr></thead><tbody>';
        foreach ( $rows as $r ) {
            $out .= '<tr><td>' . esc_html( $r->judul ) . '</td><td>' . esc_html( $r->tanggal ) . '</td>';
            $out .= '<td>' . esc_html( $r->waktu ) . '</td><td>' . esc_html( $r->lokasi ) . '</td>';
            $out .= '<td>' . esc_html( $r->keterangan ) . '</td></tr>';
        }
        $out .= '</tbody></table>';
        return $out;
    }
}
