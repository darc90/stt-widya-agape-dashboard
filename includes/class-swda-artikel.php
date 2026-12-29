<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SWDA_Artikel {

    // Tabel lama (wp_swda_artikel) sudah tidak digunakan.
    // Artikel sekarang disimpan sebagai wp_posts post_type = 'post'.
    // Method table() dihaparkannya; gunakan SWDA_CPT untuk CPT lain.

    public static function normalize_datetime( $raw, $fallback_mysql ) {
        $raw = trim( (string) $raw );
        if ( $raw === '' ) {
            return $fallback_mysql;
        }
        $formats = [ 'Y-m-d\\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i' ];
        foreach ( $formats as $fmt ) {
            $dt = DateTime::createFromFormat( $fmt, $raw );
            $errs = DateTime::getLastErrors();
            $hasErr = ( $errs !== false && ( $errs['warning_count'] > 0 || $errs['error_count'] > 0 ) );
            if ( $dt !== false && ! $hasErr ) {
                return $dt->format( 'Y-m-d H:i:s' );
            }
        }
        return $fallback_mysql;
    }

    private static function limit_chars( $str, $max ) {
        if ( function_exists( 'mb_substr' ) ) {
            return mb_substr( $str, 0, $max, 'UTF-8' );
        }
        return substr( $str, 0, $max );
    }

    private static function lower( $str ) {
        if ( function_exists( 'mb_strtolower' ) ) {
            return mb_strtolower( (string) $str, 'UTF-8' );
        }
        return strtolower( (string) $str );
    }

    public static function sanitize_input( array $src ) {
        $judul   = self::limit_chars( sanitize_text_field( isset( $src['judul'] ) ? $src['judul'] : '' ), 255 );
        $kategori = self::limit_chars( sanitize_text_field( isset( $src['kategori'] ) ? $src['kategori'] : '' ), 80 );
        $isi     = wp_kses_post( isset( $src['isi'] ) ? $src['isi'] : '' );
        $penulis = sanitize_text_field( isset( $src['penulis'] ) ? $src['penulis'] : '' );
        if ( $penulis === '' ) {
            $u = wp_get_current_user();
            $penulis = sanitize_text_field( $u && isset( $u->display_name ) ? $u->display_name : '' );
        }
        $penulis = self::limit_chars( $penulis, 100 );
        $gambar = self::limit_chars( esc_url_raw( isset( $src['gambar'] ) ? trim( (string) $src['gambar'] ) : '' ), 255 );

        $rawStatus = isset( $src['swda_submit_status'] ) ? $src['swda_submit_status'] : ( isset( $src['status'] ) ? $src['status'] : 'draft' );
        $status = ( $rawStatus === 'publish' ) ? 'publish' : 'draft';

        $tanggal = self::normalize_datetime( isset( $src['tanggal'] ) ? $src['tanggal'] : '', current_time( 'mysql' ) );

        return [
            'post_title'   => $judul,
            'post_content' => $isi,
            'post_status'  => $status,
            'post_type'    => 'post',
            'post_excerpt' => $kategori, // pakai kategori sebagai excerpt
            'post_author'  => 1,
            'gambar'       => $gambar,
            'kategori'     => $kategori,
            'tanggal'      => $tanggal,
            'updated_at'   => current_time( 'mysql' ),
        ];
    }

    public static function inisial( $nama ) {
        $nama = trim( (string) $nama );
        if ( $nama === '' || ! preg_match_all( '/[\p{L}0-9]+/u', $nama, $m ) || empty( $m[0] ) ) {
            return '?';
        }
        $words = $m[0];
        $first = function_exists( 'mb_substr' ) ? mb_substr( $words[0], 0, 1, 'UTF-8' ) : substr( $words[0], 0, 1 );
        if ( count( $words ) >= 2 ) {
            $second = function_exists( 'mb_substr' ) ? mb_substr( $words[1], 0, 1, 'UTF-8' ) : substr( $words[1], 0, 1 );
            $out = $first . $second;
        } else {
            $out = $first;
        }
        return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $out, 'UTF-8' ) : strtoupper( $out );
    }

    public static function format_tanggal( $mysql_dt, $short = false ) {
        $s = trim( (string) $mysql_dt );
        if ( $s === '' || strpos( $s, '0000-00-00' ) === 0 ) {
            return '—';
        }
        $ts = strtotime( $s );
        if ( ! $ts ) {
            return '—';
        }
        $bulan = [ 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des' ];
        $d = (int) date( 'j', $ts );
        $b = $bulan[ (int) date( 'n', $ts ) - 1 ];
        if ( $short ) {
            return $d . ' ' . $b;
        }
        return $d . ' ' . $b . ' ' . date( 'Y', $ts );
    }

    public static function status_label( $status ) {
        $map = [
            'publish'   => 'Terbit',
            'draft'     => 'Draf',
            'future'    => 'Terjadwal',
            'private'   => 'Privat',
            'pending'   => 'Menunggu',
            'trash'     => 'Sampah',
        ];
        return $map[ $status ] ?? $status;
    }

    private static function row_stamp( $r ) {
        if ( ! empty( $r->updated_at ) ) {
            return $r->updated_at;
        }
        if ( ! empty( $r->tanggal ) ) {
            return $r->tanggal;
        }
        return isset( $r->created_at ) ? $r->created_at : '';
    }

    public static function stats() {
        $args = [
            'post_type'      => 'post',
            'post_status'    => [ 'publish', 'draft' ],
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'post_modified',
            'order'          => 'DESC',
        ];
        $query = new WP_Query( $args );
        $rows = $query->get_posts();
        $query = null;

        if ( ! is_array( $rows ) ) {
            $rows = [];
        }
        $total = 0;
        $publish = 0;
        $maxStamp = '';

        foreach ( $rows as $r ) {
            $total++;
            if ( $r->post_status === 'publish' ) {
                $publish++;
            }
            $stamp = get_post_modified_time( 'Y-m-d H:i:s', false, $r->ID );
            if ( $stamp && ( $maxStamp === '' || strtotime( $stamp ) > strtotime( $maxStamp ) ) ) {
                $maxStamp = $stamp;
            }
        }
        return [
            'total'      => $total,
            'publish'    => $publish,
            'draft'      => $total - $publish,
            'last_label' => $maxStamp !== '' ? self::format_tanggal( $maxStamp, true ) : '—',
        ];
    }

    public static function list_items() {
        $args = [
            'post_type'      => 'post',
            'post_status'    => [ 'publish', 'draft', 'future', 'private', 'pending' ],
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'orderby'        => 'post_date',
            'order'          => 'DESC',
        ];
        $query = new WP_Query( $args );
        $rows = [];

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $p = get_post();
                $row = [];
                // Map WP post fields to artikel-style fields
                $row['id']        = $p->ID;
                $row['judul']     = $p->post_title;
                $row['isi']       = $p->post_content;
                $row['penulis']   = get_post_meta( $p->ID, 'penulis', true ) ?: '';
                $row['kategori']  = get_post_meta( $p->ID, 'kategori', true ) ?: '';
                $row['gambar']    = get_post_meta( $p->ID, 'gambar_url', true ) ?: '';
                $row['status']    = $p->post_status;
                $row['tanggal']   = $p->post_modified ?: $p->post_date;
                $row['created_at'] = $p->post_date;
                $rows[] = $row;
            }
            wp_reset_postdata();
        }
        return $rows;
    }

    public static function get_item( $id ) {
        $id = intval( $id );
        if ( $id <= 0 ) {
            return null;
        }
        $post = get_post( $id );
        if ( ! $post || $post->post_type !== 'post' ) {
            return null;
        }
        // Return as stdClass compat with v1.1.0 callers
        $row = new stdClass;
        $row->id          = $post->ID;
        $row->judul       = $post->post_title;
        $row->isi         = $post->post_content;
        $row->penulis     = get_post_meta( $post->ID, 'penulis', true ) ?: '';
        $row->kategori    = get_post_meta( $post->ID, 'kategori', true ) ?: '';
        $row->gambar      = get_post_meta( $post->ID, 'gambar_url', true ) ?: '';
        $row->status      = $post->post_status;
        $row->tanggal     = $post->post_modified ?: $post->post_date;
        $row->created_at  = $post->post_date;
        return $row;
    }

    private static function old_input_key() {
        return 'swda_old_artikel_' . get_current_user_id();
    }

    private static function stash_old_input( array $data, $id ) {
        $old = $data;
        $old['swda_id'] = (int) $id;
        set_transient( self::old_input_key(), $old, 120 );
    }

    private static function pull_old_input( $id ) {
        $old = get_transient( self::old_input_key() );
        delete_transient( self::old_input_key() );
        if ( ! is_array( $old ) ) {
            return null;
        }
        $oldId = isset( $old['swda_id'] ) ? (int) $old['swda_id'] : 0;
        if ( $oldId !== (int) $id ) {
            return null;
        }
        return $old;
    }

    private static function form_msg_url( $id, $msg ) {
        return admin_url( 'admin.php?page=swda-dashboard&swda_form=artikel' . ( $id > 0 ? '&id=' . (int) $id : '' ) . '&swda_msg=' . $msg . '#swda-artikel' );
    }

    public static function handle_post() {
        global $wpdb;
        $action = isset( $_POST['swda_action'] ) ? sanitize_text_field( $_POST['swda_action'] ) : '';
        if ( $action === '' ) {
            return;
        }

        if ( $action === 'save_artikel' ) {
            if ( ! current_user_can( SWDA_Admin::cap() ) ) {
                wp_die( 'Akses ditolak.' );
            }
            check_admin_referer( 'swda_save_artikel' );

            $id = isset( $_POST['swda_id'] ) ? intval( $_POST['swda_id'] ) : 0;
            $data = self::sanitize_input( $_POST );

            if ( $data['post_title'] === '' ) {
                self::stash_old_input( $data, $id );
                wp_safe_redirect( self::form_msg_url( $id, 'judul_kosong' ) );
                exit;
            }

            if ( $id > 0 ) {
                // Update: cek apakah post still ada di wp_posts
                $existing = get_post( $id );
                if ( ! $existing || $existing->post_type !== 'post' ) {
                    self::stash_old_input( $data, $id );
                    wp_safe_redirect( admin_url( 'admin.php?page=swda-dashboard&swda_msg=artikel_tidak_ditemukan#swda-artikel' ) );
                    exit;
                }
                $ok = wp_update_post( $data );
                // Pastikan featured image jika ada gambar_url
                if ( ! empty( $data['gambar'] ) && $ok ) {
                    $thumb_id = attachment_url_to_postid( $data['gambar'] );
                    if ( $thumb_id ) {
                        set_post_thumbnail( $ok, $thumb_id );
                    }
                }
            } else {
                $data['created_at'] = current_time( 'mysql' );
                $ok = wp_insert_post( $data );
                // Set featured image jika ada
                if ( ! empty( $data['gambar'] ) && $ok ) {
                    $thumb_id = attachment_url_to_postid( $data['gambar'] );
                    if ( $thumb_id ) {
                        set_post_thumbnail( $ok, $thumb_id );
                    }
                }
            }

            if ( $ok === false || is_wp_error( $ok ) ) {
                self::stash_old_input( $data, $id );
                wp_safe_redirect( self::form_msg_url( $id, 'gagal_simpan' ) );
                exit;
            }

            delete_transient( self::old_input_key() );
            wp_safe_redirect( admin_url( 'admin.php?page=swda-dashboard&swda_msg=tersimpan#swda-artikel' ) );
            exit;
        }

        if ( $action === 'hapus_artikel' ) {
            $id = isset( $_POST['swda_id'] ) ? intval( $_POST['swda_id'] ) : 0;
            if ( $id <= 0 ) {
                wp_die( 'ID artikel tidak valid.' );
            }
            if ( ! current_user_can( SWDA_Admin::cap() ) ) {
                wp_die( 'Akses ditolak.' );
            }
            check_admin_referer( 'swda_hapus_artikel_' . $id );

            $post = get_post( $id );
            if ( $post && $post->post_type === 'post' ) {
                wp_delete_post( $id, true );
            }
            $msg = ( $post !== null ) ? 'dihapus_artikel' : 'gagal_hapus_artikel';
            wp_safe_redirect( admin_url( 'admin.php?page=swda-dashboard&swda_msg=' . $msg . '#swda-artikel' ) );
            exit;
        }
    }

    public static function form_url( $id = 0 ) {
        $url = 'admin.php?page=swda-dashboard&swda_form=artikel';
        if ( $id ) {
            $url .= '&id=' . (int) $id;
        }
        return admin_url( $url . '#swda-artikel' );
    }

    public static function list_url() {
        return admin_url( 'admin.php?page=swda-dashboard&swda_panel=artikel#swda-artikel' );
    }

    private static function render_notice() {
        if ( empty( $_GET['swda_msg'] ) ) {
            return;
        }
        $msg = sanitize_text_field( $_GET['swda_msg'] );
        $map = [
            'tersimpan'               => [ 'success', 'Perubahan artikel berhasil disimpan.' ],
            'dihapus_artikel'          => [ 'success', 'Artikel telah dihapus.' ],
            'judul_kosong'            => [ 'error', 'Judul artikel wajib diisi. Silakan isi judul terlebih dahulu.' ],
            'gagal_simpan'            => [ 'error', 'Artikel gagal disimpan karena gangguan database. Isian Anda dipulihkan — silakan coba lagi.' ],
            'gagal_hapus_artikel'      => [ 'error', 'Artikel gagal dihapus. Silakan coba lagi.' ],
            'artikel_tidak_ditemukan'  => [ 'error', 'Artikel tidak ditemukan (mungkin sudah dihapus oleh pengguna lain). Tidak ada artikel baru yang dibuat.' ],
        ];
        if ( ! isset( $map[ $msg ] ) ) {
            return;
        }
        echo '<div class="swda-notice ' . esc_attr( $map[ $msg ][0] ) . '">' . esc_html( $map[ $msg ][1] ) . '</div>';
    }

    public static function render_list() {
        $stats = self::stats();
        $rows  = self::list_items();
        $count = count( $rows );

        echo '<div class="swda-artikel-list">';
        self::render_notice();

        echo '<div class="swda-stats-grid">';
        $cards = [
            [ 'total', 'dashicons-admin-post', 'Total Artikel', $stats['total'], 'Semua konten tersimpan', 'navy' ],
            [ 'publish', 'dashicons-yes-alt', 'Sudah Terbit', $stats['publish'], 'Tampil di website', 'emerald' ],
            [ 'draft', 'dashicons-edit', 'Masih Draf', $stats['draft'], 'Menunggu tinjauan redaksi', 'gold' ],
            [ 'updated', 'dashicons-clock', 'Terakhir Diperbarui', $stats['last_label'], 'Aktivitas terbaru artikel', 'slate' ],
        ];
        foreach ( $cards as $c ) {
            echo '<div class="swda-stat-card" data-stat="' . esc_attr( $c[0] ) . '">';
            echo '<div class="swda-stat-icon is-' . esc_attr( $c[5] ) . '"><span class="dashicons ' . esc_attr( $c[1] ) . '"></span></div>';
            echo '<div class="swda-stat-body">';
            echo '<div class="swda-stat-label">' . esc_html( $c[2] ) . '</div>';
            echo '<div class="swda-stat-value">' . esc_html( (string) $c[3] ) . '</div>';
            echo '<div class="swda-stat-caption">' . esc_html( $c[4] ) . '</div>';
            echo '</div></div>';
        }
        echo '</div>';

        echo '<div class="swda-card swda-table-card">';
        echo '<div class="swda-card-head">';
        echo '<h3>Daftar Artikel</h3>';
        echo '<p>Gunakan pencarian atau filter status untuk menemukan artikel dengan cepat.</p>';
        echo '</div>';

        echo '<div class="swda-toolbar">';
        echo '<div class="swda-search-wrap"><span class="dashicons dashicons-search"></span><input type="search" id="swda-artikel-search" class="swda-search-input" placeholder="Cari judul atau penulis..." autocomplete="off" /></div>';
        echo '<div class="swda-filter-pills" role="group" aria-label="Filter status artikel">';
        echo '<button type="button" class="swda-filter-pill active" data-filter="all">Semua</button>';
        echo '<button type="button" class="swda-filter-pill" data-filter="publish">Terbit</button>';
        echo '<button type="button" class="swda-filter-pill" data-filter="draft">Draf</button>';
        echo '</div></div>';

        echo '<div class="swda-table-wrap"><table class="swda-table swda-artikel-table">';
        echo '<thead><tr><th>Judul</th><th>Penulis</th><th>Status</th><th>Tanggal</th><th class="swda-col-aksi">Aksi</th></tr></thead><tbody>';

        if ( $count === 0 ) {
            echo '<tr class="swda-empty-row"><td colspan="5" class="swda-empty">Belum ada artikel. Klik "+ Tulis Artikel" di kanan atas untuk menulis artikel pertama.</td></tr>';
        }

        foreach ( $rows as $r ) {
            $id = isset( $r['id'] ) ? (int) $r['id'] : 0;
            $judul = isset( $r['judul'] ) ? (string) $r['judul'] : '';
            $penulis = ! empty( $r['penulis'] ) ? (string) $r['penulis'] : '—';
            $kategori = isset( $r['kategori'] ) ? (string) $r['kategori'] : '';
            $statusKey = ( isset( $r['status'] ) && $r['status'] === 'publish' ) ? 'publish' : 'draft';
            $tglRaw = ! empty( $r['tanggal'] ) ? $r['tanggal'] : ( isset( $r['created_at'] ) ? $r['created_at'] : '' );
            $searchText = self::lower( $judul . ' ' . $penulis . ' ' . $kategori );

            echo '<tr data-status="' . esc_attr( $statusKey ) . '" data-search="' . esc_attr( $searchText ) . '">';
            echo '<td><div class="swda-art-title">' . esc_html( $judul ) . '</div>';
            if ( $kategori !== '' ) {
                echo '<span class="swda-tag-kategori">' . esc_html( $kategori ) . '</span>';
            }
            echo '</td>';
            echo '<td><div class="swda-author-cell"><span class="swda-avatar-initial">' . esc_html( self::inisial( $penulis ) ) . '</span><span class="swda-author-name">' . esc_html( $penulis ) . '</span></div></td>';
            echo '<td><span class="swda-status-pill is-' . esc_attr( $statusKey ) . '">' . esc_html( self::status_label( $statusKey ) ) . '</span></td>';
            echo '<td class="swda-date-cell">' . esc_html( self::format_tanggal( $tglRaw ) ) . '</td>';
            echo '<td><div class="swda-row-actions">';
            echo '<a class="swda-icon-btn" href="' . esc_url( self::form_url( $id ) ) . '" title="Edit artikel" aria-label="Edit artikel"><span class="dashicons dashicons-edit"></span></a>';
            echo '<form method="post" class="swda-inline-form swda-delete-form" style="display:inline;">';
            wp_nonce_field( 'swda_hapus_artikel_' . $id );
            echo '<input type="hidden" name="swda_action" value="hapus_artikel" />';
            echo '<input type="hidden" name="swda_id" value="' . esc_attr( (string) $id ) . '" />';
            echo '<button type="submit" class="swda-icon-btn swda-icon-danger" title="Hapus artikel" aria-label="Hapus artikel"><span class="dashicons dashicons-trash"></span></button>';
            echo '</form></div></td>';
            echo '</tr>';
        }

        echo '<tr id="swda-no-match" style="display:none;"><td colspan="5" class="swda-empty">Tidak ada artikel yang cocok dengan pencarian atau filter.</td></tr>';
        echo '</tbody></table></div>';
        echo '<div class="swda-table-foot">Menampilkan <span id="swda-visible-count">' . esc_html( (string) $count ) . '</span> artikel</div>';
        echo '</div></div>';
    }

    public static function render_form( $item = null ) {
        $isEdit = ( $item !== null && isset( $item->id ) );
        $id = $isEdit ? (int) $item->id : 0;

        $judul = $isEdit && isset( $item->judul ) ? (string) $item->judul : '';
        $kategori = $isEdit && isset( $item->kategori ) ? (string) $item->kategori : '';
        $isi = $isEdit && isset( $item->isi ) ? (string) $item->isi : '';
        if ( $isEdit && isset( $item->penulis ) && (string) $item->penulis !== '' ) {
            $penulis = (string) $item->penulis;
        } else {
            $u = wp_get_current_user();
            $penulis = $u && isset( $u->display_name ) ? (string) $u->display_name : '';
        }
        $gambar = $isEdit && isset( $item->gambar ) ? (string) $item->gambar : '';
        $statusKey = ( $isEdit && isset( $item->status ) && $item->status === 'publish' ) ? 'publish' : 'draft';

        if ( $isEdit && ! empty( $item->tanggal ) ) {
            $tglRaw = (string) $item->tanggal;
        } elseif ( $isEdit && ! empty( $item->created_at ) ) {
            $tglRaw = (string) $item->created_at;
        } else {
            $tglRaw = current_time( 'mysql' );
        }
        $tanggalInput = str_replace( ' ', 'T', substr( $tglRaw, 0, 16 ) );

        $old = self::pull_old_input( $id );
        if ( is_array( $old ) ) {
            if ( array_key_exists( 'judul', $old ) ) {
                $judul = (string) $old['judul'];
            }
            if ( array_key_exists( 'kategori', $old ) ) {
                $kategori = (string) $old['kategori'];
            }
            if ( array_key_exists( 'isi', $old ) ) {
                $isi = (string) $old['isi'];
            }
            if ( ! empty( $old['penulis'] ) ) {
                $penulis = (string) $old['penulis'];
            }
            if ( array_key_exists( 'gambar', $old ) ) {
                $gambar = (string) $old['gambar'];
            }
            if ( isset( $old['status'] ) ) {
                $statusKey = ( $old['status'] === 'publish' ) ? 'publish' : 'draft';
            }
            if ( ! empty( $old['tanggal'] ) ) {
                $tanggalInput = str_replace( ' ', 'T', substr( (string) $old['tanggal'], 0, 16 ) );
            }
        }

        echo '<div class="swda-artikel-form-wrap">';
        echo '<div class="swda-form-topbar"><a class="swda-back-link" href="' . esc_url( self::list_url() ) . '">&larr; Kembali ke Daftar Artikel</a></div>';
        self::render_notice();

        echo '<form method="post" action="' . esc_url( admin_url( 'admin.php?page=swda-dashboard' ) ) . '" class="swda-artikel-form">';
        wp_nonce_field( 'swda_save_artikel' );
        echo '<input type="hidden" name="swda_action" value="save_artikel" />';
        echo '<input type="hidden" name="swda_id" value="' . esc_attr( (string) $id ) . '" />';

        echo '<div class="swda-form-grid">';
        echo '<div class="swda-form-main swda-card">';
        echo '<div class="swda-card-head"><h3>' . esc_html( $isEdit ? 'Edit Artikel' : 'Tulis Artikel Baru' ) . '</h3><p>Lengkapi judul, kategori, dan isi berita atau pengumuman kampus.</p></div>';
        echo '<div class="swda-form-fields">';

        echo '<div class="swda-field"><label for="swda-judul">Judul Artikel <span class="swda-required">*</span></label>';
        echo '<input type="text" id="swda-judul" name="judul" class="swda-input" required maxlength="255" value="' . esc_attr( $judul ) . '" placeholder="Masukkan judul artikel..." /></div>';

        echo '<div class="swda-field"><label for="swda-kategori">Kategori / Label</label>';
        echo '<input type="text" id="swda-kategori" name="kategori" list="swda-kategori-list" class="swda-input" maxlength="80" value="' . esc_attr( $kategori ) . '" placeholder="Contoh: Kuliah Umum" />';
        echo '<p class="swda-field-hint">Pilih saran atau ketik kategori sendiri (maks. 80 karakter).</p>';
        echo '<datalist id="swda-kategori-list">';
        foreach ( [ 'Kuliah Umum', 'Kerja Sama', 'Mutu Akademik', 'Pengumuman', 'Berita' ] as $opt ) {
            echo '<option value="' . esc_attr( $opt ) . '"></option>';
        }
        echo '</datalist></div>';

        echo '<div class="swda-field"><label for="swda_isi">Isi Artikel</label>';
        wp_editor( $isi, 'swda_isi', [ 'textarea_name' => 'isi', 'media_buttons' => true, 'textarea_rows' => 14 ] );
        echo '</div>';

        echo '</div></div>';

        echo '<div class="swda-form-side">';
        echo '<div class="swda-card swda-publish-card"><h4>Publikasi</h4>';
        echo '<div class="swda-field-status">Status saat ini: <span class="swda-status-pill is-' . esc_attr( $statusKey ) . '">' . esc_html( self::status_label( $statusKey ) ) . '</span></div>';

        echo '<div class="swda-field"><label for="swda-penulis">Penulis</label>';
        echo '<input type="text" id="swda-penulis" name="penulis" class="swda-input" maxlength="100" value="' . esc_attr( $penulis ) . '" /></div>';

        echo '<div class="swda-field"><label for="swda-tanggal">Tanggal Terbit</label>';
        echo '<input type="datetime-local" id="swda-tanggal" name="tanggal" class="swda-input" value="' . esc_attr( $tanggalInput ) . '" /></div>';

        echo '<div class="swda-publish-actions">';
        echo '<button type="submit" name="swda_submit_status" value="publish" class="swda-btn-primary swda-btn-block">Terbitkan</button>';
        echo '<button type="submit" name="swda_submit_status" value="draft" class="swda-btn-outline swda-btn-block">Simpan sebagai Draf</button>';
        echo '<a class="swda-btn-ghost swda-btn-block" href="' . esc_url( self::list_url() ) . '">Batal</a>';
        echo '</div></div>';

        echo '<div class="swda-card swda-thumb-card"><h4>Gambar Sampul</h4>';
        echo '<div id="swda-gambar-preview" class="swda-gambar-preview">';
        if ( $gambar !== '' ) {
            echo '<img src="' . esc_url( $gambar ) . '" alt="" />';
        }
        echo '</div>';
        echo '<input type="hidden" id="swda-gambar-input" name="gambar" value="' . esc_attr( $gambar ) . '" />';
        echo '<button type="button" id="swda-pilih-gambar" class="swda-btn-outline swda-btn-block">' . esc_html( $gambar !== '' ? 'Ganti Gambar' : 'Pilih Gambar' ) . '</button>';
        echo '<button type="button" id="swda-hapus-gambar" class="swda-btn-link-danger"' . ( $gambar === '' ? ' style="display:none;"' : '' ) . '>Hapus Gambar</button>';
        echo '</div></div>';

        echo '</div></form></div>';
    }
}
