<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Kelas migrasi idempoten: 5 tabel lama (wp_swda_*) -> Posts WP/CPT baru.
 * Dipanggil admin_init prio 2 (setelah init, sebelum admin_init prio 5 handler POST).
 * Seed 4 paket biaya dari draft website dipisah sebagai method public static.
 */
class SWDA_Migration {

    /** Jalankan migrasi (hanya sekali, dicek berdasarkan versi) */
    public static function maybe_run() {
        $version = get_option( 'swda_migration_version' );
        if ( $version === SWDA_VERSION ) {
            return; // sudah pernah jalan
        }

        // Pastikan 5 tabel lama ada (jika belum, instal dulu)
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        if ( ! function_exists( 'dbDelta' ) ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }

        global $wpdb;

        $tables_lama = [
            $wpdb->prefix . 'swda_artikel',
            $wpdb->prefix . 'swda_foto',
            $wpdb->prefix . 'swda_biaya_fakultas',
            $wpdb->prefix . 'swda_jadwal_dosen',
            $wpdb->prefix . 'swda_jadwal_event',
        ];

        // Cek tabel lama ada; kalau belum, install
        $allExist = true;
        foreach ( $tables_lama as $t ) {
            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$t}'" ) !== $t ) {
                $allExist = false;
                break;
            }
        }

        if ( ! $allExist ) {
            SWDA_DB::install(); // buat tabel lama yang hilang
        }

        // --- Migrasi artikel ke wp_posts (post_type = 'post') ---
        self::migrate_artikel();

        // --- Seed biaya dari draft ---
        self::seed_biaya();

        // Tandai versi migrasi sudah sukses
        update_option( 'swda_migration_version', SWDA_VERSION );
    }

    /** Migrasi artikel: tiap row di swda_artikel -> wp_posts post_type = 'post' */
    private static function migrate_artikel() {
        global $wpdb;

        $table = $wpdb->prefix . 'swda_artikel';
        $rows = $wpdb->get_results( "SELECT * FROM {$table}" );
        if ( ! is_array( $rows ) ) {
            return;
        }

        foreach ( $rows as $r ) {
            // Skip kalau sudah ada di wp_posts (cek judul + tanggal)
            $exists = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}posts WHERE post_title = %s AND post_type = 'post'",
                    $r->judul
                )
            );
            if ( $exists > 0 ) {
                continue; // sudah migrasi
            }

            $post_data = [
                'post_title'   => $r->judul,
                'post_content' => $r->isi,
                'post_status'  => $r->status === 'publish' ? 'publish' : 'draft',
                'post_type'    => 'post',
                'post_date'    => $r->tanggal ?: current_time( 'mysql' ),
                'post_date_gmt'=> current_time( 'mysql' ),
                'post_author'  => 1, // default admin
                'meta_input'   => [
                    'kategori'       => $r->kategori,
                    'gambar_url'     => $r->gambar,
                    'penulis'        => $r->penulis,
                ],
            ];

            $new_id = wp_insert_post( $post_data );

        }
    }

    /** Seed 4 paket biaya dari data draft website ke CPT swda_biaya */
    public static function seed_biaya() {
        $existing = self::biaya_exists();
        if ( $existing ) {
            return; // sudah ada di CPT
        }

        $packages = [
            's1_pagi'   => [ 'S1 Teologi & S1 PAK', 75000, [ 'pendaftaran' => 200000, 'daftar_ulang' => 150000, 'perpustakaan' => 50000, 'ujian' => 100000, 'wisuda' => 800000, 'cuti' => 100000, 'jas_almamater' => 500000 ] ],
            's1_malam'  => [ 'S1 Teologi & S1 PAK', 200000, [ 'pendaftaran' => 300000, 'daftar_ulang' => 200000, 'perpustakaan' => 75000, 'ujian' => 150000, 'wisuda' => 1000000, 'cuti' => 150000, 'jas_almamater' => 800000 ] ],
            's2_malam'  => [ 'S2 Teologi & S2 PAK', 450000, [ 'pendaftaran' => 500000, 'daftar_ulang' => 300000, 'perpustakaan' => 100000, 'ujian' => 200000, 'wisuda' => 1500000, 'cuti' => 200000, 'jas_almamater' => 1000000 ] ],
            's3_pagi'   => [ 'S3 Teologi', null, [] ],
        ];

        foreach ( $packages as $key => $data ) {
            $label      = $data[0];
            $tarif_sks  = $data[1];
            $komponen   = $data[2];

            $post_data = [
                'post_title'   => $label,
                'post_content' => '',
                'post_status'  => 'publish',
                'post_type'    => 'swda_biaya',
                'post_excerpt' => '',
            ];

            $new_id = wp_insert_post( $post_data );

            // Simpan meta per paket
            if ( $new_id ) {
                update_post_meta( $new_id, 'tarif_per_sks', $tarif_sks );
                update_post_meta( $new_id, 'biaya_flat', ( $tarif_sks ? null : 8000000 ) ); // placeholder
                update_post_meta( $new_id, 'fakultas', 'Teknik' ); // default

                // Simpan komponen biaya sebagai array serialized
                if ( $komponen ) {
                    update_post_meta( $new_id, 'komponen_biaya', serialize( $komponen ) );
                }
            }
        }
    }

    /** Cek apakah data biaya sudah ada di CPT (cek judul paket) */
    private static function biaya_exists() {
        $count = get_posts( [
            'post_type'      => 'swda_biaya',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
        ] );
        return ! empty( $count );
    }
}