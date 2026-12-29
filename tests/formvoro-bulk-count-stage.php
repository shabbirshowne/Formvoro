<?php
/** Test bulk status counts and write failures on an isolated WordPress site. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
require_once WP_PLUGIN_DIR . '/formvoro/admin.php';
$admin = get_user_by( 'login', 'formvoro_test' );
if ( ! $admin ) throw new Exception( 'Test administrator missing.' );
wp_set_current_user( $admin->ID );
$ids = array();
try {
    foreach ( array( 'new', 'read', 'new' ) as $status ) {
        $id = wp_insert_post( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'post_title' => 'Synthetic bulk test' ), true );
        if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Could not create test message.' );
        $ids[] = $id;
        update_post_meta( $id, '_showne_status', $status );
    }
    $block = function ( $result, $object_id, $meta_key ) use ( &$ids ) {
        return $ids[2] === $object_id && '_showne_status' === $meta_key ? false : $result;
    };
    add_filter( 'update_post_metadata', $block, 10, 3 );
    $redirect = apply_filters( 'handle_bulk_actions-edit-showne_message', 'edit.php', 'showne_mark_read', $ids );
    remove_filter( 'update_post_metadata', $block, 10 );
    parse_str( (string) wp_parse_url( $redirect, PHP_URL_QUERY ), $params );
    if ( '1' !== (string) ( $params['showne_bulk_updated'] ?? '' ) ) throw new Exception( 'Incorrect updated count.' );
    if ( 'read' !== get_post_meta( $ids[0], '_showne_status', true ) || 'new' !== get_post_meta( $ids[2], '_showne_status', true ) ) throw new Exception( 'Unexpected status change.' );
    echo "PASS bulk update count for changed, unchanged and failed writes\n";
} finally {
    foreach ( $ids as $id ) wp_delete_post( $id, true );
}
