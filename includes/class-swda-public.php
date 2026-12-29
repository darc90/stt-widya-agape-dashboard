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
        static $printed = false;
        global $wpdb;
        $t = $wpdb->prefix . 'swda_artikel';
        $rows = $wpdb->get_results( "SELECT * FROM {$t} WHERE status = 'publish' ORDER BY tanggal DESC, id DESC" );
        if ( ! is_array( $rows ) ) {
            $rows = [];
        }

        $out = '';
        if ( ! $printed ) {
            $printed = true;
            $out .= '<link rel="stylesheet" href="' . esc_url( SWDA_URL . 'assets/public.css' ) . '" />';
        }

        $out .= '<div class="swda-public-artikel">';
        if ( empty( $rows ) ) {
            $out .= '<p class="swda-pub-empty">Belum ada artikel yang diterbitkan.</p>';
        }
        foreach ( $rows as $r ) {
            $judul    = isset( $r->judul ) ? (string) $r->judul : '';
            $isi      = isset( $r->isi ) ? (string) $r->isi : '';
            $penulis  = ! empty( $r->penulis ) ? (string) $r->penulis : '';
            $kategori = ! empty( $r->kategori ) ? (string) $r->kategori : '';
            $gambar   = ! empty( $r->gambar ) ? (string) $r->gambar : '';
            $tanggal  = ! empty( $r->tanggal ) ? (string) $r->tanggal : ( isset( $r->created_at ) ? (string) $r->created_at : '' );

            $out .= '<article class="swda-pub-card">';
            if ( $gambar !== '' ) {
                $out .= '<div class="swda-pub-thumb-wrap"><img class="swda-pub-thumb" src="' . esc_url( $gambar ) . '" alt="' . esc_attr( $judul ) . '" loading="lazy" /></div>';
            }
            $out .= '<div class="swda-pub-body">';
            if ( $kategori !== '' ) {
                $out .= '<span class="swda-pub-kategori">' . esc_html( $kategori ) . '</span>';
            }
            $out .= '<h3 class="swda-pub-title">' . esc_html( $judul ) . '</h3>';
            $out .= '<div class="swda-pub-meta">';
            if ( $penulis !== '' ) {
                $out .= '<span class="swda-pub-author">' . esc_html( $penulis ) . '</span><span class="swda-pub-meta-sep">&bull;</span>';
            }
            $out .= '<span class="swda-pub-date">' . esc_html( SWDA_Artikel::format_tanggal( $tanggal ) ) . '</span>';
            $out .= '</div>';
            $out .= '<div class="swda-pub-content">' . wpautop( wp_kses_post( $isi ) ) . '</div>';
            $out .= '</div></article>';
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
