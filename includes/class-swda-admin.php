<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SWDA_Admin {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_menu' ] );
        add_action( 'admin_init', [ $this, 'settings' ] );
        add_action( 'admin_init', [ $this, 'handle_post' ], 5 );
        add_action( 'admin_init', [ $this, 'redirect_non_admin_from_wp_dashboard' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
        add_filter( 'login_redirect', [ $this, 'login_redirect' ], 10, 3 );
        add_action( 'admin_head', [ $this, 'hide_wp_chrome_on_swda' ] );
    }

    /**
     * Capability untuk akses dashboard STT.
     * Admin (manage_options) selalu bisa. Non-admin butuh minimal edit_pages.
     */
    public static function cap() {
        return 'edit_posts';
    }

    public function add_menu() {
        add_menu_page(
            'STT Widya Agape Dashboard',
            'STT Dashboard',
            self::cap(),
            'swda-dashboard',
            [ $this, 'render' ],
            'dashicons-welcome-learn-more',
            2
        );

        // Add Dashboard sub-menu (pointing to same page)
        add_submenu_page(
            'swda-dashboard',
            'Dashboard',
            'Dashboard',
            self::cap(),
            'swda-dashboard',
            [ $this, 'render' ]
        );

        // Add 5 CPT sub-menus
        $cpt_labels = [
            'swda_foto'       => 'Foto',
            'swda_biaya'      => 'Biaya Fakultas',
            'swda_dosen'      => 'Dosen',
            'swda_jadwal'     => 'Jadwal',
            'swda_event'      => 'Event',
        ];

        foreach ( $cpt_labels as $cpt_key => $label ) {
            add_submenu_page(
                'swda-dashboard',
                $label,
                $label,
                self::cap(),
                $cpt_key,
                [ $this, 'render_cpt_menu' ],
                'dashicons-media-default'
            );
        }
    }

    public function settings() {
        register_setting( 'swda', 'swda_nama_universitas', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'STT Widya Agape',
        ] );
        register_setting( 'swda', 'swda_no_wa', array( 'type' => 'string', 'sanitize_callback' => array( 'SWDA_Calc', 'normalize_wa_number' ), 'default' => '6281220393836' ) );
        add_settings_section( 'swda_main', 'Identitas', '__return_false', 'swda' );
        add_settings_field( 'swda_nama_universitas', 'Nama Universitas', [ $this, 'field_nama' ], 'swda', 'swda_main' );
    }

    public function field_nama() {
        $val = esc_attr( get_option( 'swda_nama_universitas', 'STT Widya Agape' ) );
        echo "<input type='text' name='swda_nama_universitas' value='{$val}' class='regular-text' />";
    }

    /**
     * Arahkan dashboard bawaan WP (index.php) ke dashboard STT untuk non-admin.
     * Administrator selalu tetap ke WP Admin asli (tidak diarahkan).
     */
    public function redirect_non_admin_from_wp_dashboard() {
        if ( ! is_user_logged_in() ) {
            return;
        }
        if ( current_user_can( 'manage_options' ) ) {
            return; // Administrator tetap ke WP Admin asli.
        }
        global $pagenow;
        if ( $pagenow === 'index.php' && ! ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
            wp_safe_redirect( admin_url( 'admin.php?page=swda-dashboard' ) );
            exit;
        }
    }

    /**
     * Setelah login: non-admin dengan akses ke dashboard STT diarahkan ke dashboard STT,
     * sedangkan Administrator tetap ke WP Admin asli.
     */
    public function login_redirect( $redirect_to, $requested_redirect_to, $user ) {
        if ( ! $user || is_wp_error( $user ) ) {
            return $redirect_to;
        }
        if ( user_can( $user, 'manage_options' ) ) {
            return $redirect_to;
        }
        if ( user_can( $user, self::cap() ) ) {
            return admin_url( 'admin.php?page=swda-dashboard' );
        }
        return $redirect_to;
    }

    public function enqueue() {
        $screen = get_current_screen();
        if ( ! $screen || $screen->id !== 'toplevel_page_swda-dashboard' ) {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_style( 'swda-admin', SWDA_URL . 'assets/admin.css', [], SWDA_VERSION );
        wp_enqueue_script( 'swda-core', SWDA_URL . 'assets/swda-core.js', [], SWDA_VERSION, true );
        wp_localize_script( 'swda-core', 'SWDA_CORE_CONFIG', [
            'artikelFormUrl' => SWDA_Artikel::form_url(),
        ] );
        wp_enqueue_script( 'swda-admin', SWDA_URL . 'assets/admin.js', [ 'jquery', 'swda-core' ], SWDA_VERSION, true );
    }

    /**
     * Sembunyikan chrome wp-admin saat di halaman STT agar terasa seperti dashboard custom.
     */
    public function hide_wp_chrome_on_swda() {
        $screen = get_current_screen();
        if ( ! $screen || $screen->id !== 'toplevel_page_swda-dashboard' ) {
            return;
        }
        echo '<style>
            #adminmenumain, #wpadminbar, #wpfooter, .notice, .update-nag { display: none !important; }
            #wpcontent { margin-left: 0 !important; padding-left: 0 !important; }
            #wpfooter { margin-left: 0 !important; padding-left: 0 !important; }
            html.wp-toolbar { padding-top: 0 !important; }
            #wpbody-content { padding: 0 !important; }
            #wpbody-content > .wrap { margin: 0; }
            .wrap { margin: 0; }
            body { background: #FAF8F5; }
        </style>';
    }

    public function render_cpt_menu( $cpt_key ) {
        // Map CPT key to table configuration
        $cpt_tables = [
            'foto'          => [ 'swda_foto', 'Foto', [ 'judul' => 'Judul', 'file' => 'URL File', 'keterangan' => 'Keterangan' ], 'foto' ],
            'biaya'         => [ 'swda_biaya_fakultas', 'Biaya Fakultas', [ 'fakultas' => 'Fakultas', 'program_studi' => 'Program Studi', 'biaya' => 'Biaya', 'mata_kuliah' => 'Mata Kuliah', 'semester' => 'Semester', 'tahun_ajaran' => 'Tahun Ajaran' ], 'biaya' ],
            'jadwal_dosen'  => [ 'swda_jadwal_dosen', 'Jadwal Dosen', [ 'dosen' => 'Dosen', 'mata_kuliah' => 'Mata Kuliah', 'hari' => 'Hari', 'jam_mulai' => 'Jam Mulai', 'jam_selesai' => 'Jam Selesai', 'ruangan' => 'Ruangan' ], 'jadwal_dosen' ],
            'jadwal_event'  => [ 'swda_jadwal_event', 'Jadwal Event', [ 'judul' => 'Judul', 'tanggal' => 'Tanggal', 'waktu' => 'Waktu', 'lokasi' => 'Lokasi', 'keterangan' => 'Keterangan' ], 'jadwal_event' ],
        ];

        $table = $cpt_tables[ $cpt_key ] ?? null;
        if ( ! $table ) {
            echo '<div class="swda-notice error">CPT tidak dikenali.</div>';
            return;
        }

        list( $table_prefix, $label, $fields, $table_key ) = $table;
        if ( ! current_user_can( self::cap() ) ) {
            wp_die( 'Anda tidak memiliki akses ke halaman ini.' );
        }
        SWDA_Admin::tabel( $table_prefix, $label, $fields, $table_key );
    }

    public function render() {
        if ( ! current_user_can( self::cap() ) ) {
            wp_die( 'Anda tidak memiliki akses ke halaman ini.' );
        }
        require SWDA_DIR . 'includes/admin-view.php';
    }

    /**
     * Proses semua POST modul dashboard di admin_init (sebelum output HTML).
     * Seluruh aksi yang dikenali berakhir dengan wp_safe_redirect() + exit.
     */
    public function handle_post() {
        global $wpdb;
        SWDA_Artikel::handle_post();
        SWDA_CPT::handle_post();

        $action = isset( $_POST['swda_action'] ) ? sanitize_text_field( $_POST['swda_action'] ) : '';
        if ( $action === 'simpan_pengaturan' ) {
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( 'Akses ditolak.' );
            }
            check_admin_referer( 'swda_simpan_pengaturan' );

            $nama = sanitize_text_field( isset( $_POST['swda_nama_universitas'] ) ? $_POST['swda_nama_universitas'] : '' );
            if ( function_exists( 'mb_substr' ) ) {
                $nama = mb_substr( $nama, 0, 255, 'UTF-8' );
            } else {
                $nama = substr( $nama, 0, 255 );
            }
            if ( $nama === '' ) {
                $nama = 'STT Widya Agape';
            }
            update_option( 'swda_nama_universitas', $nama );

            wp_safe_redirect( admin_url( 'admin.php?page=swda-dashboard&swda_msg=pengaturan_tersimpan#swda-pengaturan' ) );
            exit;
        }

        if ( $action !== 'hapus' ) {
            return;
        }

        $allowed = [
            'foto'          => 'swda_foto',
            'biaya'         => 'swda_biaya_fakultas',
            'jadwal_dosen'  => 'swda_jadwal_dosen',
            'jadwal_event'  => 'swda_jadwal_event',
        ];
        $anchors = [
            'foto'          => '#swda-foto',
            'biaya'         => '#swda-biaya',
            'jadwal_dosen'  => '#swda-jadwal-dosen',
            'jadwal_event'  => '#swda-jadwal-event',
        ];

        $key = isset( $_POST['swda_table'] ) ? (string) $_POST['swda_table'] : '';
        if ( ! isset( $allowed[ $key ] ) ) {
            wp_die( 'Modul tidak dikenal.' );
        }
        $id = isset( $_POST['swda_id'] ) ? intval( $_POST['swda_id'] ) : 0;
        if ( $id <= 0 ) {
            wp_die( 'ID data tidak valid.' );
        }
        if ( ! current_user_can( self::cap() ) ) {
            wp_die( 'Akses ditolak.' );
        }
        check_admin_referer( 'swda_hapus_' . $id );

        $deleted = $wpdb->delete( $wpdb->prefix . $allowed[ $key ], [ 'id' => $id ] );
        $msgKey  = ( $deleted === false ) ? ( 'gagal_hapus_' . $key ) : ( 'dihapus_' . $key );
        wp_safe_redirect( admin_url( 'admin.php?page=swda-dashboard&swda_msg=' . $msgKey . $anchors[ $key ] ) );
        exit;
    }

    public static function tabel( $tabel, $label, $fields, $table_key = '' ) {
        global $wpdb;
        if ( ! preg_match( '/^[a-zA-Z0-9_]+$/', (string) $tabel ) ) {
            return;
        }
        $columns = is_array( $fields ) ? $fields : [];
        if ( empty( $columns ) ) {
            return;
        }

        if ( $table_key !== '' && isset( $_GET['swda_msg'] ) ) {
            $msg = (string) $_GET['swda_msg'];
            if ( $msg === 'dihapus_' . $table_key ) {
                echo '<div class="swda-notice success">Data telah dihapus.</div>';
            } elseif ( $msg === 'gagal_hapus_' . $table_key ) {
                echo '<div class="swda-notice error">Data gagal dihapus. Silakan coba lagi.</div>';
            }
        }

        echo '<div class="swda-card swda-table-card">';
        echo '<div class="swda-card-head"><h3>Daftar ' . esc_html( $label ) . '</h3></div>';
        echo '<div class="swda-table-wrap"><table class="swda-table"><thead><tr>';
        foreach ( $columns as $colLabel ) {
            echo '<th>' . esc_html( $colLabel ) . '</th>';
        }
        echo '<th>Aksi</th></tr></thead><tbody>';

        $rows = $wpdb->get_results( "SELECT * FROM {$tabel} ORDER BY id DESC" );
        $rows = is_array( $rows ) ? $rows : [];
        $colspan = count( $columns ) + 1;

        if ( empty( $rows ) ) {
            echo '<tr><td colspan="' . esc_attr( (string) $colspan ) . '" class="swda-empty">Belum ada data.</td></tr>';
        }

        foreach ( $rows as $row ) {
            echo '<tr>';
            foreach ( $columns as $colKey => $colLabel ) {
                $val = isset( $row->$colKey ) ? (string) $row->$colKey : '';
                echo '<td>';
                if ( $colKey === 'file' && $val !== '' ) {
                    echo '<div class="swda-file-cell"><img class="swda-thumb-mini" src="' . esc_url( $val ) . '" alt="" loading="lazy" /><span class="swda-file-url">' . esc_html( $val ) . '</span></div>';
                } else {
                    echo esc_html( $val !== '' ? $val : '—' );
                }
                echo '</td>';
            }
            $id = isset( $row->id ) ? (int) $row->id : 0;
            echo '<td><form method="post" class="swda-inline-form swda-delete-form" style="display:inline;">';
            wp_nonce_field( 'swda_hapus_' . $id );
            echo '<input type="hidden" name="swda_action" value="hapus" />';
            echo '<input type="hidden" name="swda_table" value="' . esc_attr( (string) $table_key ) . '" />';
            echo '<input type="hidden" name="swda_id" value="' . esc_attr( (string) $id ) . '" />';
            echo '<button type="submit" class="swda-btn-danger">Hapus</button>';
            echo '</form></td></tr>';
        }

        echo '</tbody></table></div></div>';
    }
}
