<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SWDA_Artikel {

    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'swda_artikel';
    }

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
        $judul   = sanitize_text_field( isset( $src['judul'] ) ? $src['judul'] : '' );
        $kategori = self::limit_chars( sanitize_text_field( isset( $src['kategori'] ) ? $src['kategori'] : '' ), 80 );
        $isi     = wp_kses_post( isset( $src['isi'] ) ? $src['isi'] : '' );
        $penulis = sanitize_text_field( isset( $src['penulis'] ) ? $src['penulis'] : '' );
        if ( $penulis === '' ) {
            $u = wp_get_current_user();
            $penulis = sanitize_text_field( $u && isset( $u->display_name ) ? $u->display_name : '' );
        }
        $gambar = esc_url_raw( isset( $src['gambar'] ) ? trim( (string) $src['gambar'] ) : '' );

        $rawStatus = isset( $src['swda_submit_status'] ) ? $src['swda_submit_status'] : ( isset( $src['status'] ) ? $src['status'] : 'draft' );
        $status = ( $rawStatus === 'publish' ) ? 'publish' : 'draft';

        $tanggal = self::normalize_datetime( isset( $src['tanggal'] ) ? $src['tanggal'] : '', current_time( 'mysql' ) );

        return [
            'judul'      => $judul,
            'kategori'   => $kategori,
            'isi'        => $isi,
            'penulis'    => $penulis,
            'gambar'     => $gambar,
            'status'     => $status,
            'tanggal'    => $tanggal,
            'updated_at' => current_time( 'mysql' ),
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
        return ( $status === 'publish' ) ? 'Terbit' : 'Draf';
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
        global $wpdb;
        $t = self::table();
        $rows = $wpdb->get_results( "SELECT status, updated_at, tanggal, created_at FROM {$t}" );
        if ( ! is_array( $rows ) ) {
            $rows = [];
        }
        $total = 0;
        $publish = 0;
        $maxStamp = '';
        foreach ( $rows as $r ) {
            $total++;
            if ( isset( $r->status ) && $r->status === 'publish' ) {
                $publish++;
            }
            $stamp = self::row_stamp( $r );
            if ( $stamp !== '' && ( $maxStamp === '' || strcmp( $stamp, $maxStamp ) > 0 ) ) {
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
        global $wpdb;
        $t = self::table();
        $rows = $wpdb->get_results( "SELECT * FROM {$t} ORDER BY tanggal DESC, id DESC" );
        return is_array( $rows ) ? $rows : [];
    }

    public static function get_item( $id ) {
        global $wpdb;
        $id = intval( $id );
        if ( $id <= 0 ) {
            return null;
        }
        $t = self::table();
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d LIMIT 1", $id ) );
        return $row ? $row : null;
    }

    public static function handle_post() {
        global $wpdb;
        $action = isset( $_POST['swda_action'] ) ? sanitize_text_field( $_POST['swda_action'] ) : '';
        if ( $action === '' ) {
            return;
        }

        if ( $action === 'save_artikel' ) {
            if ( ! current_user_can( 'edit_pages' ) ) {
                wp_die( 'Akses ditolak.' );
            }
            check_admin_referer( 'swda_save_artikel' );

            $id = isset( $_POST['swda_id'] ) ? intval( $_POST['swda_id'] ) : 0;
            $data = self::sanitize_input( $_POST );

            if ( $data['judul'] === '' ) {
                $target = admin_url( 'admin.php?page=swda-dashboard&swda_form=artikel' . ( $id > 0 ? '&id=' . $id : '' ) . '&swda_msg=judul_kosong#swda-artikel' );
                wp_safe_redirect( $target );
                exit;
            }

            if ( $id > 0 && self::get_item( $id ) ) {
                $wpdb->update( self::table(), $data, [ 'id' => $id ] );
            } else {
                $data['created_at'] = current_time( 'mysql' );
                $wpdb->insert( self::table(), $data );
            }

            wp_safe_redirect( admin_url( 'admin.php?page=swda-dashboard&swda_msg=tersimpan#swda-artikel' ) );
            exit;
        }

        if ( $action === 'hapus_artikel' ) {
            $id = isset( $_POST['swda_id'] ) ? intval( $_POST['swda_id'] ) : 0;
            if ( $id <= 0 ) {
                wp_die( 'ID artikel tidak valid.' );
            }
            if ( ! current_user_can( 'edit_pages' ) ) {
                wp_die( 'Akses ditolak.' );
            }
            check_admin_referer( 'swda_hapus_artikel_' . $id );

            $wpdb->delete( self::table(), [ 'id' => $id ] );
            wp_safe_redirect( admin_url( 'admin.php?page=swda-dashboard&swda_msg=dihapus#swda-artikel' ) );
            exit;
        }
    }
}