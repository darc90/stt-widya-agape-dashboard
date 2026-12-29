<?php
$payload = json_decode( base64_decode( $argv[1] ), true );
if ( ! is_array( $payload ) ) {
    fwrite( STDERR, "Invalid payload\n" );
    exit( 3 );
}

require __DIR__ . '/bootstrap.php';

$GLOBALS['swda_test_mode_redirect_echo'] = true;
$GLOBALS['swda_caps'] = isset( $payload['caps'] ) ? $payload['caps'] : [ 'edit_pages' => true ];
if ( isset( $payload['user_name'] ) ) {
    $GLOBALS['swda_current_user_name'] = $payload['user_name'];
}
if ( isset( $payload['user_id'] ) ) {
    $GLOBALS['swda_user_id'] = $payload['user_id'];
}
$_POST = isset( $payload['post'] ) ? $payload['post'] : [];
$_REQUEST = $_POST;

global $wpdb;
if ( isset( $payload['tables'] ) && is_array( $payload['tables'] ) ) {
    $wpdb->data = array_merge( $wpdb->data, $payload['tables'] );
}
if ( ! empty( $payload['transients'] ) && is_array( $payload['transients'] ) ) {
    $GLOBALS['swda_transients'] = $payload['transients'];
}
$wpdb->failInsert = ! empty( $payload['fail_insert'] );
$wpdb->failUpdate = ! empty( $payload['fail_update'] );
$wpdb->failDelete = ! empty( $payload['fail_delete'] );

if ( ! empty( $payload['dump_file'] ) ) {
    register_shutdown_function( function () use ( $payload ) {
        global $wpdb;
        file_put_contents( $payload['dump_file'], json_encode( [
            'data' => $wpdb->data,
            'transients' => $GLOBALS['swda_transients'],
        ] ) );
    } );
}

try {
    $admin = new SWDA_Admin();
    $admin->handle_post();
    echo "NO_EXIT\n";
} catch ( Throwable $e ) {
    echo $e->getMessage() . "\n";
    exit( 2 );
}
exit( 0 );
