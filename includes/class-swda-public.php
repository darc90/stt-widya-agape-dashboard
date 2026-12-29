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
        $args = [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'post_date',
            'order'          => 'DESC',
        ];
        $query = new WP_Query( $args );
        $rows = $query->get_posts();
        $query = null;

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
            $judul    = $r->post_title;
            $isi      = $r->post_content;
            $penulis  = get_post_meta( $r->ID, 'penulis', true ) ?: '';
            $kategori = get_post_meta( $r->ID, 'kategori', true ) ?: '';
            $gambar_id = get_post_thumbnail_id( $r->ID );
            $gambar   = $gambar_id ? wp_get_attachment_image_url( $gambar_id, 'full' ) : ( get_post_meta( $r->ID, 'gambar_url', true ) ?: '' );
            $tanggal  = $r->post_modified ?: $r->post_date;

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
        $args = [
            'post_type'      => 'swda_foto',
            'post_status'    => [ 'publish', 'draft' ],
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'post_date',
            'order'          => 'DESC',
        ];
        $query = new WP_Query( $args );
        $rows = $query->get_posts();
        $query = null;

        $out = '<div class="swda-foto">';
        if ( ! empty( $rows ) ) {
            foreach ( $rows as $r ) {
                $judul = $r->post_title;
                $file  = get_post_meta( $r->ID, 'file', true ) ?: '';
                $keterangan = get_post_meta( $r->ID, 'keterangan', true ) ?: '';
                $out .= '<figure><img src="' . esc_url( $file ) . '" alt="' . esc_attr( $judul ) . '" />';
                $out .= '<figcaption>' . esc_html( $keterangan ) . '</figcaption></figure>';
            }
            wp_reset_postdata();
        }
        $out .= '</div>';
        return $out;
    }

    public function biaya_fakultas() {
        $args = [
            'post_type'      => 'swda_biaya',
            'post_status'    => [ 'publish', 'draft' ],
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'post_date',
            'order'          => 'DESC',
        ];
        $query = new WP_Query( $args );
        $rows = $query->get_posts();
        $query = null;

        $out = '<table class="swda-tabel"><thead><tr><th>Fakultas</th><th>Program Studi</th><th>Biaya</th></tr></thead><tbody>';
        if ( $query ) {
            foreach ( $rows as $r ) {
                $fakultas = get_post_meta( $r->ID, 'fakultas', true ) ?: '';
                $program_studi = get_post_meta( $r->ID, 'program_studi', true ) ?: '';
                $komponen_data = get_post_meta( $r->ID, 'komponen_biaya', true );
                $komponen = $komponen_data ? maybe_unserialize( $komponen_data ) : [];
                $tarif_sks = get_post_meta( $r->ID, 'tarif_per_sks', true ) ?: 0;
                $biaya_flat = get_post_meta( $r->ID, 'biaya_flat', true ) ?: 0;

                // Tampilkan sebagai kartu paket berdasarkan data yang ada
                if ( $biaya_flat ) {
                    $out .= '<tr><td>' . esc_html( $fakultas ) . '</td><td>' . esc_html( $program_studi ) . '</td>';
                    $out .= '<td>' . SWDA_Calc::format_rp( $biaya_flat ) . '</td></tr>';
                } else if ( $tarif_sks ) {
                    $total = $tarif_sks; // per SKS, tampilkan per unit
                    $out .= '<tr><td>' . esc_html( $fakultas ) . '</td><td>' . esc_html( $program_studi ) . '</td>';
                    $out .= '<td>' . SWDA_Calc::format_rp( $total ) . ' (per SKS)' . '</td></tr>';
                }
            }
            wp_reset_postdata();
        }
        $out .= '</tbody></table>';
        return $out;
    }

    public function jadwal_dosen() {
        $args = [
            'post_type'      => 'swda_dosen',
            'post_status'    => [ 'publish', 'draft' ],
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'post_date',
            'order'          => 'DESC',
        ];
        $query = new WP_Query( $args );
        $rows = $query->get_posts();
        $query = null;

        $out = '<table class="swda-tabel"><thead><tr><th>Dosen</th><th>Mata Kuliah</th></tr></thead><tbody>';
        if ( $query ) {
            foreach ( $rows as $r ) {
                $dosen = $r->post_title; // nama dosen disimpan di post title
                $mata_kuliah = get_post_meta( $r->ID, 'mata_kuliah', true ) ?: '';
                $hari = get_post_meta( $r->ID, 'hari', true ) ?: '';
                $jam_mulai = get_post_meta( $r->ID, 'jam_mulai', true ) ?: '';
                $jam_selesai = get_post_meta( $r->ID, 'jam_selesai', true ) ?: '';
                $ruangan = get_post_meta( $r->ID, 'ruangan', true ) ?: '';

                $out .= '<tr><td>' . esc_html( $dosen ) . '</td><td>' . esc_html( $mata_kuliah ) . '</td></tr>';
                $out .= '<tr><td>' . esc_html( $hari ) . '</td><td>' . esc_html( $jam_mulai ) . '</td></tr>';
                $out .= '<tr><td>' . esc_html( $jam_selesai ) . '</td><td>' . esc_html( $ruangan ) . '</td></tr>';
            }
            wp_reset_postdata();
        }
        $out .= '</tbody></table>';
        return $out;
    }

    public function jadwal_event() {
        $args = [
            'post_type'      => 'swda_event',
            'post_status'    => [ 'publish', 'draft' ],
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'post_date',
            'order'          => 'DESC',
        ];
        $query = new WP_Query( $args );
        $rows = $query->get_posts();
        $query = null;

        $out = '<table class="swda-tabel"><thead><tr><th>Judul</th><th>Tanggal</th><th>Waktu</th><th>Lokasi</th></tr></thead><tbody>';
        if ( $query ) {
            foreach ( $rows as $r ) {
                $judul = $r->post_title;
                $tanggal = get_post_meta( $r->ID, 'tanggal', true ) ?: '';
                $waktu = get_post_meta( $r->ID, 'waktu', true ) ?: '';
                $lokasi = get_post_meta( $r->ID, 'lokasi', true ) ?: '';
                $keterangan = get_post_meta( $r->ID, 'keterangan', true ) ?: '';

                $out .= '<tr><td>' . esc_html( $judul ) . '</td><td>' . esc_html( $tanggal ) . '</td>';
                $out .= '<td>' . esc_html( $waktu ) . '</td><td>' . esc_html( $lokasi ) . '</td></tr>';
                $out .= '<tr><td colspan="4">' . esc_html( $keterangan ) . '</td></tr>';
            }
            wp_reset_postdata();
        }
        $out .= '</tbody></table>';
        return $out;
    }
}
