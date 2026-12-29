<?php
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message, $file, $line ) {
    if ( ! ( error_reporting() & $severity ) ) {
        return false;
    }
    throw new ErrorException( $message, 0, $severity, $file, $line );
} );

if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/wp-stubs/' );
}
define( 'OBJECT', 'OBJECT' );
define( 'ARRAY_A', 'ARRAY_A' );

$mainPluginFile = dirname( __DIR__ ) . '/stt-widya-agape-dashboard.php';
define( 'SWDA_DIR', dirname( __DIR__ ) . '/' );
define( 'SWDA_URL', 'https://example.test/wp-content/plugins/stt-widya-agape-dashboard/' );
if ( ! defined( 'SWDA_VERSION' ) ) {
    $mainSrc = file_get_contents( $mainPluginFile );
    $swdaVer = '1.0.3';
    if ( preg_match( "/define\(\s*'SWDA_VERSION',\s*'([^']+)'/", $mainSrc, $mm ) ) {
        $swdaVer = $mm[1];
    }
    define( 'SWDA_VERSION', $swdaVer );
}
if ( ! defined( 'SWDA_SLUG' ) ) {
    define( 'SWDA_SLUG', 'stt-widya-agape-dashboard' );
}

class WP_Error {
    private $msg;
    public function __construct( $msg = 'error' ) { $this->msg = $msg; }
    public function get_error_message() { return $this->msg; }
}

class FakeWPDB {
    public $prefix = 'wp_';
    public $data = [];
    public $queries = [];
    public $insert_id = 0;
    public $last_error = '';
    public $failDelta = false;
    public $failInsert = false;
    public $failUpdate = false;
    public $failDelete = false;
    public $schemaColumns = [
        'wp_swda_artikel' => [ 'id', 'judul', 'isi', 'penulis', 'gambar', 'kategori', 'status', 'tanggal', 'updated_at', 'created_at' ],
        'wp_swda_foto' => [ 'id', 'judul', 'file', 'keterangan', 'uploaded_by', 'created_at' ],
        'wp_swda_biaya_fakultas' => [ 'id', 'fakultas', 'program_studi', 'biaya', 'mata_kuliah', 'semester', 'tahun_ajaran', 'created_at' ],
        'wp_swda_jadwal_dosen' => [ 'id', 'dosen', 'mata_kuliah', 'hari', 'jam_mulai', 'jam_selesai', 'ruangan', 'created_at' ],
        'wp_swda_jadwal_event' => [ 'id', 'judul', 'tanggal', 'waktu', 'lokasi', 'keterangan', 'created_at' ],
    ];

    public function hasColumns( $table, array $cols ) {
        if ( empty( $this->schemaColumns[ $table ] ) ) {
            return false;
        }
        foreach ( $cols as $c ) {
            if ( ! in_array( $c, $this->schemaColumns[ $table ], true ) ) {
                return false;
            }
        }
        return true;
    }

    private function checkDataColumns( $table, array $data ) {
        if ( empty( $this->schemaColumns[ $table ] ) ) {
            return true; // tabel belum didefinisikan di skema stub (mis. tabel arbitrer tes keamanan)
        }
        foreach ( array_keys( $data ) as $col ) {
            if ( ! in_array( $col, $this->schemaColumns[ $table ], true ) ) {
                $this->last_error = "Unknown column '$col' in '$table'";
                return false;
            }
        }
        return true;
    }

    public function get_charset_collate() {
        return 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
    }

    public function prepare( $sql, ...$args ) {
        if ( count( $args ) === 1 && is_array( $args[0] ) ) {
            $args = $args[0];
        }
        $i = 0;
        return preg_replace_callback( '/%[dsf%]/', function ( $m ) use ( &$i, $args ) {
            if ( $m[0] === '%%' ) {
                return '%';
            }
            $val = isset( $args[ $i ] ) ? $args[ $i ] : '';
            $i++;
            if ( $m[0] === '%d' ) {
                return (string) intval( $val );
            }
            if ( $m[0] === '%f' ) {
                return (string) floatval( $val );
            }
            return "'" . str_replace( "'", "''", (string) $val ) . "'";
        }, $sql );
    }

    private function tableRows( $table ) {
        if ( ! isset( $this->data[ $table ] ) || ! is_array( $this->data[ $table ] ) ) {
            return [];
        }
        return $this->data[ $table ];
    }

    public function insert( $table, $data, $format = null ) {
        $this->last_error = '';
        if ( $this->failInsert || ! $this->checkDataColumns( $table, $data ) ) {
            if ( ! $this->last_error ) { $this->last_error = 'Simulated INSERT failure'; }
            return false;
        }
        $rows = $this->tableRows( $table );
        $maxId = 0;
        foreach ( $rows as $r ) {
            if ( isset( $r['id'] ) && (int) $r['id'] > $maxId ) {
                $maxId = (int) $r['id'];
            }
        }
        if ( ! isset( $data['id'] ) || $data['id'] === '' ) {
            $data['id'] = $maxId + 1;
        }
        $this->insert_id = (int) $data['id'];
        $rows[] = $data;
        $this->data[ $table ] = $rows;
        $this->queries[] = "INSERT INTO $table";
        return 1;
    }

    public function update( $table, $data, $where, $format = null, $where_format = null ) {
        $this->last_error = '';
        if ( $this->failUpdate || ! $this->checkDataColumns( $table, $data ) ) {
            if ( ! $this->last_error ) { $this->last_error = 'Simulated UPDATE failure'; }
            return false;
        }
        $rows = $this->tableRows( $table );
        $count = 0;
        foreach ( $rows as $idx => $r ) {
            $match = true;
            foreach ( $where as $k => $v ) {
                if ( ! array_key_exists( $k, $r ) || (string) $r[ $k ] !== (string) $v ) {
                    $match = false;
                    break;
                }
            }
            if ( $match ) {
                $merged = array_merge( $r, $data );
                $changed = false;
                foreach ( $data as $dk => $dv ) {
                    if ( ! array_key_exists( $dk, $r ) || (string) $r[ $dk ] !== (string) $dv ) {
                        $changed = true;
                        break;
                    }
                }
                $rows[ $idx ] = $merged;
                if ( $changed ) { $count++; }
            }
        }
        $this->data[ $table ] = $rows;
        $this->queries[] = "UPDATE $table";
        return $count;
    }

    public function delete( $table, $where, $where_format = null ) {
        $this->last_error = '';
        if ( $this->failDelete ) {
            $this->last_error = 'Simulated DELETE failure';
            return false;
        }
        $rows = $this->tableRows( $table );
        $kept = [];
        $deleted = 0;
        foreach ( $rows as $r ) {
            $match = true;
            foreach ( $where as $k => $v ) {
                if ( ! array_key_exists( $k, $r ) || (string) $r[ $k ] !== (string) $v ) {
                    $match = false;
                    break;
                }
            }
            if ( $match ) {
                $deleted++;
            } else {
                $kept[] = $r;
            }
        }
        $this->data[ $table ] = $kept;
        $this->queries[] = "DELETE FROM $table";
        return $deleted;
    }

    private function applyWhere( array $rows, $sql ) {
        if ( ! preg_match( '/\bWHERE\b\s+(.+?)(?=\s+ORDER\s+BY|\s+LIMIT|$)/is', $sql, $m ) ) {
            return $rows;
        }
        $clause = trim( $m[1] );
        $parts = preg_split( '/\s+AND\s+/i', $clause );
        return array_values( array_filter( $rows, function ( $row ) use ( $parts ) {
            $r = (array) $row;
            foreach ( $parts as $p ) {
                $p = trim( $p );
                if ( preg_match( "/^(\w+)\s*=\s*(?:'([^']*)'|(-?\d+))$/", $p, $cm ) ) {
                    $col = $cm[1];
                    $val = $cm[2] !== '' || $cm[3] === '' ? $cm[2] : $cm[3];
                    if ( ! array_key_exists( $col, $r ) || (string) $r[ $col ] !== (string) $val ) {
                        return false;
                    }
                } else {
                    throw new RuntimeException( 'FakeWPDB tidak mendukung klausa WHERE: ' . $p );
                }
            }
            return true;
        } ) );
    }

    private function applyOrder( array $rows, $sql ) {
        if ( ! preg_match( '/\bORDER\s+BY\s+(.+?)(?=\s+LIMIT|$)/is', $sql, $m ) ) {
            return $rows;
        }
        $specs = [];
        foreach ( explode( ',', $m[1] ) as $part ) {
            $part = trim( $part );
            if ( preg_match( '/^(\w+)\s+(ASC|DESC)$/i', $part, $om ) ) {
                $specs[] = [ $om[1], strtoupper( $om[2] ) === 'DESC' ? -1 : 1 ];
            }
        }
        usort( $rows, function ( $a, $b ) use ( $specs ) {
            $ra = (array) $a;
            $rb = (array) $b;
            foreach ( $specs as $s ) {
                $va = isset( $ra[ $s[0] ] ) ? (string) $ra[ $s[0] ] : '';
                $vb = isset( $rb[ $s[0] ] ) ? (string) $rb[ $s[0] ] : '';
                $cmp = strcmp( $va, $vb );
                if ( $cmp !== 0 ) {
                    return $cmp * $s[1];
                }
            }
            return 0;
        } );
        return $rows;
    }

    public function get_results( $sql, $output = OBJECT ) {
        $this->queries[] = $sql;
        if ( preg_match( '/SHOW\s+COLUMNS\s+FROM\s+`?([a-zA-Z0-9_]+)`?/i', $sql, $cm ) ) {
            $cols = isset( $this->schemaColumns[ $cm[1] ] ) ? $this->schemaColumns[ $cm[1] ] : [];
            return array_map( function ( $c ) use ( $output ) {
                return $output === ARRAY_A ? [ 'Field' => $c ] : (object) [ 'Field' => $c ];
            }, $cols );
        }
        if ( ! preg_match( '/\bFROM\s+([a-zA-Z0-9_]+)/i', $sql, $m ) ) {
            return [];
        }
        $table = $m[1];
        $rows = $this->tableRows( $table );
        $rows = $this->applyWhere( $rows, $sql );
        $rows = $this->applyOrder( $rows, $sql );
        if ( preg_match( '/\bLIMIT\s+(\d+)/i', $sql, $lm ) ) {
            $rows = array_slice( $rows, 0, (int) $lm[1] );
        }
        $out = [];
        foreach ( $rows as $r ) {
            $obj = is_object( $r ) ? $r : (object) $r;
            $out[] = $output === ARRAY_A ? (array) $obj : $obj;
        }
        return $out;
    }

    public function get_row( $sql, $output = OBJECT ) {
        $res = $this->get_results( $sql, $output );
        return isset( $res[0] ) ? $res[0] : null;
    }

    public function get_var( $sql ) {
        $this->queries[] = $sql;
        if ( preg_match( '/SELECT\s+COUNT\(\*\)\s+FROM\s+([a-zA-Z0-9_]+)/i', $sql, $m ) ) {
            $rows = $this->applyWhere( $this->tableRows( $m[1] ), $sql );
            return (string) count( $rows );
        }
        $row = $this->get_row( $sql, ARRAY_A );
        if ( ! $row ) {
            return null;
        }
        $vals = array_values( $row );
        return (string) $vals[0];
    }

    public function query( $sql ) {
        $this->queries[] = $sql;
        if ( preg_match( '/UPDATE\s+([a-zA-Z0-9_]+)\s+SET\s+updated_at\s*=\s*COALESCE\(\s*tanggal\s*,\s*created_at\s*\)\s+WHERE\s+updated_at\s+IS\s+NULL/i', $sql, $m ) ) {
            $table = $m[1];
            $rows = $this->tableRows( $table );
            foreach ( $rows as $idx => $r ) {
                if ( ! isset( $r['updated_at'] ) || $r['updated_at'] === null || $r['updated_at'] === '' ) {
                    $rows[ $idx ]['updated_at'] = ! empty( $r['tanggal'] ) ? $r['tanggal'] : ( isset( $r['created_at'] ) ? $r['created_at'] : null );
                }
            }
            $this->data[ $table ] = $rows;
        }
        return 0;
    }
}

$GLOBALS['wpdb'] = new FakeWPDB();

function dbDelta( $queries = '', $execute = true ) {
    global $wpdb;
    $res = [];
    foreach ( (array) $queries as $q ) {
        $GLOBALS['swda_db_delta_queries'][] = $q;
        if ( $wpdb->failDelta ) {
            $wpdb->last_error = 'Simulated ALTER/CREATE TABLE failure (no ALTER privilege)';
            $res[] = 'Simulated failure';
            continue;
        }
        if ( preg_match( '/CREATE\s+TABLE\s+([a-zA-Z0-9_]+)/i', $q, $tm ) ) {
            $tname = $tm[1];
            if ( ! isset( $wpdb->schemaColumns[ $tname ] ) ) {
                $wpdb->schemaColumns[ $tname ] = [];
            }
            foreach ( preg_split( '/\r?\n/', $q ) as $line ) {
                $line = trim( $line );
                if ( preg_match( '/^(`?[a-zA-Z_]\w*`?)\s+(?:bigint|varchar|int|longtext|text|datetime|date|time|tinyint|mediumint)/i', $line, $cm ) ) {
                    $colName = trim( $cm[1], '`' );
                    if ( ! in_array( $colName, $wpdb->schemaColumns[ $tname ], true ) ) {
                        $wpdb->schemaColumns[ $tname ][] = $colName;
                    }
                }
            }
        }
        $res[] = 'Created/altered table';
    }
    return $res;
}

$GLOBALS['swda_transients'] = [];
function get_current_user_id() {
    return isset( $GLOBALS['swda_user_id'] ) ? (int) $GLOBALS['swda_user_id'] : 7;
}
function set_transient( $key, $value, $expiration = 0 ) {
    $GLOBALS['swda_transients'][ $key ] = $value;
    return true;
}
function get_transient( $key ) {
    return array_key_exists( $key, $GLOBALS['swda_transients'] ) ? $GLOBALS['swda_transients'][ $key ] : false;
}
function delete_transient( $key ) {
    unset( $GLOBALS['swda_transients'][ $key ] );
    return true;
}

function get_option( $key, $default = false ) {
    return array_key_exists( $key, $GLOBALS['swda_options'] ) ? $GLOBALS['swda_options'][ $key ] : $default;
}
function update_option( $key, $value, $autoload = null ) {
    $GLOBALS['swda_options'][ $key ] = $value;
    return true;
}
function add_option( $key, $value = '', $deprecated = '', $autoload = 'yes' ) {
    if ( ! array_key_exists( $key, $GLOBALS['swda_options'] ) ) {
        $GLOBALS['swda_options'][ $key ] = $value;
        return true;
    }
    return false;
}
function delete_option( $key ) {
    unset( $GLOBALS['swda_options'][ $key ] );
    return true;
}

function sanitize_text_field( $str ) {
    $str = (string) $str;
    $str = strip_tags( $str );
    $str = preg_replace( '/[\r\n\t]+/', ' ', $str );
    return trim( $str );
}
function sanitize_textarea_field( $str ) {
    return trim( strip_tags( (string) $str ) );
}
function esc_url_raw( $url ) {
    $url = trim( (string) $url );
    if ( $url === '' ) {
        return '';
    }
    if ( preg_match( '#^(https?://|/)#i', $url ) ) {
        return str_replace( ' ', '%20', $url );
    }
    return '';
}
function esc_url( $url ) {
    return str_replace( '&', '&#038;', esc_url_raw( $url ) );
}
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_textarea( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html__( $s, $domain = null ) { return esc_html( $s ); }
function __( $s, $domain = null ) { return $s; }

function wp_kses_post( $text ) {
    $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><blockquote><a><img><figure><figcaption><table><thead><tbody><tr><th><td><span><div>';
    $text = (string) $text;
    $text = strip_tags( $text, $allowed );
    $text = preg_replace( '/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $text );
    $text = preg_replace( '/(href|src)\s*=\s*(["\']?)\s*javascript:[^"\'>\s]*\2/i', '$1="#"', $text );
    return $text;
}
function wpautop( $text ) {
    $text = trim( (string) $text );
    if ( $text === '' ) {
        return '';
    }
    if ( stripos( $text, '<p' ) !== false || stripos( $text, '<div' ) !== false ) {
        return $text;
    }
    return '<p>' . preg_replace( "/\n\s*\n/", '</p><p>', $text ) . '</p>';
}
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }

function current_time( $type = 'mysql' ) {
    return $type === 'timestamp' ? time() : date( 'Y-m-d H:i:s' );
}
function admin_url( $path = '' ) { return 'https://example.test/wp-admin/' . ltrim( $path, '/' ); }
function home_url( $path = '' ) { return 'https://example.test/' . ltrim( $path, '/' ); }
function plugin_dir_url( $file ) { return SWDA_URL; }
function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function wp_logout_url( $redirect = '' ) { return 'https://example.test/wp-login.php?action=logout'; }
function wp_login_url() { return 'https://example.test/wp-login.php'; }

function wp_safe_redirect( $url ) {
    $GLOBALS['swda_redirects'][] = $url;
    if ( ! empty( $GLOBALS['swda_test_mode_redirect_echo'] ) ) {
        echo 'REDIRECT:' . $url . "\n";
    }
    return true;
}
function swda_test_nonce( $action ) { return 'nonce-' . $action; }
function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $display = true ) {
    $field = '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( swda_test_nonce( (string) $action ) ) . '" />';
    if ( $display ) {
        echo $field;
    }
    return $field;
}
function check_admin_referer( $action = -1, $query_arg = '_wpnonce' ) {
    $got = isset( $_REQUEST[ $query_arg ] ) ? $_REQUEST[ $query_arg ] : ( isset( $_POST[ $query_arg ] ) ? $_POST[ $query_arg ] : '' );
    if ( $got !== swda_test_nonce( (string) $action ) ) {
        throw new RuntimeException( 'Nonce tidak valid untuk ' . $action );
    }
    return true;
}
function wp_verify_nonce( $nonce, $action = -1 ) {
    return $nonce === swda_test_nonce( (string) $action );
}

function current_user_can( $cap ) { return ! empty( $GLOBALS['swda_caps'][ $cap ] ); }
function user_can( $user, $cap ) {
    if ( is_object( $user ) && isset( $user->caps[ $cap ] ) ) {
        return ! empty( $user->caps[ $cap ] );
    }
    return current_user_can( $cap );
}
function is_user_logged_in() { return ! isset( $GLOBALS['swda_logged_in'] ) || $GLOBALS['swda_logged_in'] === true; }
function wp_get_current_user() {
    return (object) [
        'ID' => 7,
        'display_name' => isset( $GLOBALS['swda_current_user_name'] ) ? $GLOBALS['swda_current_user_name'] : 'Admin',
    ];
}
function get_avatar( $id, $size = 32 ) {
    return '<img alt="" class="avatar avatar-32" src="https://example.test/avatar.png" width="' . (int) $size . '" height="' . (int) $size . '" />';
}
function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
function wp_die( $message = '', $title = '', $args = [] ) {
    if ( is_array( $message ) ) {
        $message = 'Invalid data';
    }
    throw new RuntimeException( 'DIE:' . (string) $message );
}

$GLOBALS['swda_hooks'] = [];
function add_action( $hook, $cb, $priority = 10, $args = 1 ) { $GLOBALS['swda_hooks']['action'][ $hook ][] = $cb; return true; }
function add_filter( $hook, $cb, $priority = 10, $args = 1 ) { $GLOBALS['swda_hooks']['filter'][ $hook ][] = $cb; return true; }
function apply_filters( $hook, $value ) { return $value; }
function do_action( $hook ) {}
function add_shortcode( $tag, $cb ) { $GLOBALS['swda_shortcodes'][ $tag ] = $cb; }
function add_menu_page( $page_title, $menu_title, $capability, $menu_slug, $function = '', $icon_url = '', $position = null ) { return $menu_slug; }
function register_setting( $group, $name, $args = [] ) { $GLOBALS['swda_settings'][ $name ] = $args; }
function add_settings_section( $id, $title, $cb, $page ) {}
function add_settings_field( $id, $title, $cb, $page, $section = 'default', $args = [] ) {}
function __return_false() { return false; }
function settings_fields( $group, $echo = true ) {
    $s = '<input type="hidden" name="option_page" value="' . esc_attr( $group ) . '" />';
    if ( $echo ) { echo $s; }
    return $s;
}
function do_settings_sections( $page ) {
    echo '<div class="swda-field-row"><label>Nama Universitas</label><input type="text" name="swda_nama_universitas" value="' . esc_attr( get_option( 'swda_nama_universitas', 'STT Widya Agape' ) ) . '" /></div>';
}
function submit_button( $text = 'Save Changes', $type = 'primary', $name = 'submit', $wrap = true, $other_attributes = null ) {
    echo '<button type="submit" class="swda-btn-primary">' . esc_html( $text ) . '</button>';
}
function selected( $selected, $current = true, $display = true ) {
    $s = (string) $selected === (string) $current ? ' selected="selected"' : '';
    if ( $display ) { echo $s; }
    return $s;
}
function checked( $checked, $current = true, $display = true ) {
    $s = (string) $checked === (string) $current ? ' checked="checked"' : '';
    if ( $display ) { echo $s; }
    return $s;
}

function get_current_screen() {
    if ( isset( $GLOBALS['swda_screen'] ) ) {
        return (object) [ 'id' => $GLOBALS['swda_screen'] ];
    }
    return (object) [ 'id' => 'toplevel_page_swda-dashboard' ];
}
function wp_enqueue_media() { $GLOBALS['swda_enqueued_media'] = true; }
function wp_enqueue_style( $handle, $src = '', $deps = [], $ver = false, $media = 'all' ) {
    $GLOBALS['swda_styles'][ $handle ] = [ 'src' => $src, 'deps' => $deps, 'ver' => $ver ];
}
function wp_enqueue_script( $handle, $src = '', $deps = [], $ver = false, $in_footer = false ) {
    $GLOBALS['swda_scripts'][ $handle ] = [ 'src' => $src, 'deps' => $deps, 'ver' => $ver ];
}
function wp_localize_script( $handle, $object_name, $l10n ) {
    $GLOBALS['swda_localized'][ $handle ][ $object_name ] = $l10n;
    return true;
}
function wp_editor( $content, $editor_id, $settings = [] ) {
    $name = isset( $settings['textarea_name'] ) ? $settings['textarea_name'] : $editor_id;
    echo '<textarea id="' . esc_attr( $editor_id ) . '" name="' . esc_attr( $name ) . '" rows="14">' . esc_textarea( $content ) . '</textarea>';
}

class SWDATest {
    private static $tests = [];
    public static function test( $name, $fn ) {
        self::$tests[] = [ $name, $fn ];
    }
    public static function assertTrue( $cond, $msg = '' ) {
        if ( $cond !== true ) {
            throw new RuntimeException( $msg !== '' ? $msg : 'Expected true, got ' . var_export( $cond, true ) );
        }
    }
    public static function assertSame( $expected, $actual, $msg = '' ) {
        if ( $expected !== $actual ) {
            throw new RuntimeException( ( $msg !== '' ? $msg . ' — ' : '' ) . 'Expected ' . var_export( $expected, true ) . ' got ' . var_export( $actual, true ) );
        }
    }
    public static function assertContains( $needle, $haystack, $msg = '' ) {
        if ( is_string( $haystack ) ) {
            if ( strpos( $haystack, (string) $needle ) === false ) {
                throw new RuntimeException( ( $msg !== '' ? $msg . ' — ' : '' ) . 'String tidak mengandung "' . $needle . '". Cuplikan: ' . substr( $haystack, 0, 300 ) );
            }
            return;
        }
        if ( is_array( $haystack ) && in_array( $needle, $haystack, true ) ) {
            return;
        }
        throw new RuntimeException( ( $msg !== '' ? $msg . ' — ' : '' ) . 'Value tidak ditemukan' );
    }
    public static function assertNotContains( $needle, $haystack, $msg = '' ) {
        if ( is_string( $haystack ) ) {
            if ( strpos( $haystack, (string) $needle ) !== false ) {
                throw new RuntimeException( ( $msg !== '' ? $msg . ' — ' : '' ) . 'String TIDAK boleh mengandung "' . $needle . '"' );
            }
            return;
        }
        if ( is_array( $haystack ) && ! in_array( $needle, $haystack, true ) ) {
            return;
        }
        throw new RuntimeException( ( $msg !== '' ? $msg . ' — ' : '' ) . 'Value terlarang ditemukan' );
    }
    public static function finish() {
        $pass = 0;
        $fail = 0;
        foreach ( self::$tests as $t ) {
            list( $name, $fn ) = $t;
            try {
                $fn();
                $pass++;
                echo "PASS: $name\n";
            } catch ( Throwable $e ) {
                $fail++;
                echo 'FAIL: ' . $name . ' -> ' . get_class( $e ) . ': ' . $e->getMessage() . "\n";
            }
        }
        echo "SUMMARY: $pass passed, $fail failed\n";
        exit( $fail > 0 ? 1 : 0 );
    }
}

$GLOBALS['swda_options'] = [];
$GLOBALS['swda_caps'] = [ 'edit_pages' => true, 'manage_options' => true ];
$GLOBALS['swda_db_delta_queries'] = [];
$GLOBALS['swda_redirects'] = [];
$GLOBALS['swda_styles'] = [];
$GLOBALS['swda_scripts'] = [];
$GLOBALS['swda_localized'] = [];
$GLOBALS['swda_shortcodes'] = [];

require_once SWDA_DIR . 'includes/class-swda-db.php';
if ( file_exists( SWDA_DIR . 'includes/class-swda-artikel.php' ) ) {
    require_once SWDA_DIR . 'includes/class-swda-artikel.php';
}
require_once SWDA_DIR . 'includes/class-swda-admin.php';
if ( file_exists( SWDA_DIR . 'includes/class-swda-public.php' ) ) {
    require_once SWDA_DIR . 'includes/class-swda-public.php';
}