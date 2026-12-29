<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Kelas schema-driven untuk mendaftarkan 5 CPT: swda_biaya, swda_dosen, swda_jadwal, swda_event, swda_foto.
 * Setiap CPT memiliki meta field terdaftar (tanpa awalan _), show_in_rest => true,
 * dan handler POST terpadu di admin_init prio 5 (setelah migrasi & seed).
 */
class SWDA_CPT {

    /** Peta nama CPT -> label human-readable */
    private static $labels = [
        'swda_biaya'      => 'Biaya Fakultas',
        'swda_dosen'      => 'Dosen',
        'swda_jadwal'     => 'Jadwal',
        'swda_event'      => 'Event',
        'swda_foto'       => 'Foto',
    ];

    /** Peta CPT -> array field meta (key => label) */
    private static $fields = [
        'swda_biaya'      => [
            'nama_paket'    => 'Nama Paket',
            'tarif_per_sks' => 'Tarif per SKS',
            'biaya_flat'    => 'Biaya Flat per Semester',
            'fakultas'      => 'Fakultas',
            'program_studi' => 'Program Studi',
            'komponen'      => 'Komponen Biaya',
        ],
        'swda_dosen'      => [
            'foto'        => 'Foto',
            'nama'        => 'Nama & Gelar',
            'jabatan'     => 'Jabatan',
            'pendidikan'  => 'Pendidikan Terakhir',
            'bidang'      => 'Fokus Akademik/Bidang',
            'bio'         => 'Bio Singkat',
            'email'       => 'Email',
        ],
        'swda_jadwal'     => [
            'dosen'       => 'Dosen',
            'mata_kuliah' => 'Mata Kuliah',
            'hari'        => 'Hari',
            'jam_mulai'   => 'Jam Mulai',
            'jam_selesai' => 'Jam Selesai',
            'ruangan'     => 'Ruangan',
        ],
        'swda_event'      => [
            'judul'       => 'Judul',
            'tanggal'     => 'Tanggal',
            'waktu'       => 'Waktu',
            'lokasi'      => 'Lokasi',
            'keterangan'  => 'Keterangan',
        ],
        'swda_foto'       => [
            'judul'       => 'Judul',
            'file'        => 'URL File',
            'keterangan'  => 'Keterangan',
        ],
    ];

    /** Daftar semua nama field meta (tanpa awalan _) */
    public static $meta_keys = [];

    /** Mendaftarkan 5 CPT + semua register_post_meta saat init */
    public static function register_all() {
        foreach ( self::$fields as $key => $arr ) {
            $cpt_key = $key;
            $cpt_name = 'swda_' . $cpt_key;

            // Register CPT
            register_post_type( $cpt_name, [
                'label'       => self::$labels[ $cpt_key ],
                'description' => ucfirst( $cpt_key ) . ' kampus STT Widya Agape',
                'public'      => true,
                'show_in_rest' => true,
                'show_ui'     => true,
                'menu_position' => false,
                'menu_icon'   => false,
                'show_in_menu' => false,
                'hierarchical' => false,
                'has_archive' => false,
                'supports'    => [ 'title', 'editor', 'thumbnail' ],
                'rewrite'     => [ 'slug' => $cpt_key, 'with_front' => false ],
            ] );

            // Register semua meta field untuk CPT ini
            foreach ( $arr as $meta_key => $meta_label ) {
                register_post_meta( $cpt_name, $meta_key, [
                    'show_in_rest'    => true,
                    'type'            => 'string',
                    'description'     => $meta_label,
                    'single'          => true,
                    'auth_callback'   => null,
                ] );
                self::$meta_keys[] = $cpt_name . '_' . $meta_key;
            }
        }

        // Hook sinkron nama_dosen saat disimpan (dari artikel ke dosen)
        add_action( 'save_post_swda_dosen', [ __CLASS__, 'sync_dosen_nama' ], 10, 2 );
    }

    /** Saat post swda_dosen disimpan, sinkronisasi nama dari post title ke meta nama */
    public static function sync_dosen_nama( $post_id, $post ) {
        if ( isset( $_POST['swda_dosen_nama'] ) ) {
            update_post_meta( $post_id, 'nama', sanitize_text_field( $_POST['swda_dosen_nama'] ) );
        }
    }

    /** Mendapatkan nilai field meta untuk suatu CPT post */
    public static function get_meta( $post_id, $meta_key ) {
        $full_key = $post_id . '_' . $meta_key; // internal cache key
        // Return from stored property if available
        // Fall back to WP meta
        return get_post_meta( $post_id, $meta_key, true );
    }

    /** Helper: resolve image fields (featured image URL + meta gambar_url) */
    public static function resolve_image_fields( $post_id, $cpt_key ) {
        $fields = [];

        // Featured image URL
        $thumb_id = get_post_thumbnail_id( $post_id );
        if ( $thumb_id ) {
            $thumb_url = wp_get_attachment_image_url( $thumb_id, 'full' );
            if ( $thumb_url ) {
                $fields['gambar_url'] = $thumb_url;
            }
        }

        // Meta gambar_url (fallback)
        $meta_url = get_post_meta( $post_id, 'gambar_url', true );
        if ( $meta_url && ! isset( $fields['gambar_url'] ) ) {
            $fields['gambar_url'] = $meta_url;
        }

        return $fields;
    }

    /** Handler POST terpadu untuk semua 5 CPT di admin_init */
    public static function handle_post() {
        global $wpdb;

        $action = isset( $_POST['swda_cpt_action'] ) ? sanitize_text_field( $_POST['swda_cpt_action'] ) : '';
        if ( $action === '' ) {
            return;
        }

        // Jalur save per-modul
        foreach ( self::$fields as $key => $arr ) {
            $cpt_key = $key;
            $cpt_name = 'swda_' . $cpt_key;
            $post_action = 'save_' . $cpt_key;

            if ( $action === $post_action ) {
                if ( ! current_user_can( SWDA_Admin::cap() ) ) {
                    wp_die( 'Akses ditolak.' );
                }
                check_admin_referer( "swda_save_{$cpt_key}" );

                $id = isset( $_POST["swda_{$cpt_key}_id"] ) ? intval( $_POST["swda_{$cpt_key}_id"] ) : 0;
                $data = [];

                foreach ( $arr as $meta_key => $_ ) {
                    if ( isset( $_POST["swda_{$cpt_key}_{$meta_key}"] ) ) {
                        $data[ $meta_key ] = sanitize_text_field( $_POST["swda_{$cpt_key}_{$meta_key}"] );
                    }
                }

                // Set judul dari input jika ada (untuk CPT yang punya judul)
                if ( isset( $_POST["swda_{$cpt_key}_judul"] ) ) {
                    $data['post_title'] = sanitize_text_field( $_POST["swda_{$cpt_key}_judul"] );
                    $data['ID']         = $id;
                }

                if ( $id > 0 ) {
                    // Update post
                    $post = get_post( $id );
                    if ( $post && $post->post_type === $cpt_name ) {
                        wp_update_post( $data );
                    }
                } else {
                    // Create new post
                    $new_id = wp_insert_post( $data );
                    // Pastikan featured image disimpan jika ada input gambar_url
                    if ( ! empty( $data['gambar_url'] ) && $new_id ) {
                        $thumb_id = attachment_url_to_postid( $data['gambar_url'] );
                        if ( $thumb_id ) {
                            set_post_thumbnail( $new_id, $thumb_id );
                        }
                    }
                }

                delete_transient( "swda_{$cpt_key}_stats" );
                wp_safe_redirect( admin_url( "admin.php?page=swda-dashboard&swda_msg={$cpt_key}_tersimpan#swda-{$cpt_key}" ) );
                exit;
            }

            // Jalur hapus per-modul
            $del_action = 'hapus_' . $cpt_key;
            if ( $action === $del_action ) {
                if ( ! current_user_can( SWDA_Admin::cap() ) ) {
                    wp_die( 'Akses ditolak.' );
                }
                check_admin_referer( "swda_hapus_{$cpt_key}_{$id}" );

                $id = isset( $_POST["swda_{$cpt_key}_id"] ) ? intval( $_POST["swda_{$cpt_key}_id"] ) : 0;
                if ( $id <= 0 ) {
                    wp_die( 'ID data tidak valid.' );
                }

                $post = get_post( $id );
                if ( $post && $post->post_type === $cpt_name ) {
                    wp_delete_post( $id, true );
                }

                delete_transient( "swda_{$cpt_key}_stats" );
                wp_safe_redirect( admin_url( "admin.php?page=swda-dashboard&swda_msg={$cpt_key}_dihapus#swda-{$cpt_key}" ) );
                exit;
            }
        }
    }

    /** Render statistik untuk satu CPT */
    public static function stats( $cpt_key ) {
        $cpt_name = 'swda_' . $cpt_key;
        $args = [
            'post_type'      => $cpt_name,
            'post_status'    => [ 'publish', 'draft' ],
            'posts_per_page' => -1,
            'no_found_rows'  => true,
        ];
        $posts = get_posts( $args );
        $total = count( $posts );
        $publish = 0;
        $maxStamp = '';

        foreach ( $posts as $p ) {
            $status = $p->post_status;
            if ( $status === 'publish' ) $publish++;
            $stamp = get_post_modified_time( 'Y-m-d H:i:s', false, $p->ID );
            if ( $stamp && ( $maxStamp === '' || strtotime( $stamp ) > strtotime( $maxStamp ) ) ) {
                $maxStamp = $stamp;
            }
        }

        return [
            'total'      => $total,
            'publish'    => $publish,
            'draft'      => $total - $publish,
            'last_label' => $maxStamp ? date( 'd M Y, H:i', strtotime( $maxStamp ) ) : '—',
        ];
    }

    /** Render list items untuk satu CPT (digunakan di admin panel) */
    public static function list_items( $cpt_key ) {
        $cpt_name = 'swda_' . $cpt_key;
        $args = [
            'post_type'      => $cpt_name,
            'post_status'    => [ 'publish', 'draft' ],
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'post_modified',
            'order'          => 'DESC',
        ];
        $query = new WP_Query( $args );
        $rows = [];

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $p = get_post();
                $row = [
                    'id'          => $p->ID,
                    'title'       => get_the_title(),
                ];
                // Add field values
                foreach ( self::$fields[ $cpt_key ] as $meta_key => $label ) {
                    $row[ $meta_key ] = self::get_meta( $p->ID, $meta_key );
                }
                $rows[] = $row;
            }
            wp_reset_postdata();
        }

        return $rows;
    }

    /** Render ringkasan statistik kartu */
    public static function render_stats_card( $cpt_key, $data ) {
        $label = self::$labels[ $cpt_key ];
        $icon  = 'dashicons-media-default';
        $bg    = 'slate';

        switch ( $cpt_key ) {
            case 'swda_biaya':  $icon = 'dashicons-money-alt'; $bg = 'emerald'; break;
            case 'swda_dosen':  $icon = 'dashicons-groups';    $bg = 'navy';    break;
            case 'swda_jadwal': $icon = 'dashicons-calendar-alt'; $bg = 'slate';   break;
            case 'swda_event':  $icon = 'dashicons-calendar-alt'; $bg = 'emerald'; break;
            case 'swda_foto':   $icon = 'dashicons-format-gallery'; $bg = 'gold';  break;
        }

        $stat = $data;
        $label_display = $label;
        $value = $stat['total'] ?? 0;
        $caption = $stat['draft'] ?? 0;

        echo '<div class="swda-stat-card" data-stat="' . esc_attr( $cpt_key ) . '">';
        echo '<div class="swda-stat-icon is-' . esc_attr( $bg ) . '"><span class="dashicons ' . esc_attr( $icon ) . '"></span></div>';
        echo '<div class="swda-stat-body">';
        echo '<div class="swda-stat-label">' . esc_html( $label_display ) . '</div>';
        echo '<div class="swda-stat-value">' . esc_html( (string) $value ) . '</div>';
        echo '<div class="swda-stat-caption">' . esc_html( $caption ) . '</div>';
        echo '</div></div>';
    }
}