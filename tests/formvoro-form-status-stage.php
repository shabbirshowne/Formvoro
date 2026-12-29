<?php
/** Exercise status changes only on a disposable WordPress installation. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
wp_set_current_user( $admin[0]->ID );
$id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'draft', 'post_title' => 'Status test' ), true );
$message = wp_insert_post( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'post_title' => 'Synthetic status message', 'post_content' => 'Keep this message.' ), true );
if ( is_wp_error( $id ) || ! $id || is_wp_error( $message ) || ! $message ) throw new Exception( 'Could not create test data.' );
try {
    add_post_meta( $message, '_formvoro_form_id', (string) $id );
    if ( ! is_wp_error( showne_contact_set_form_enabled( $id, true ) ) ) throw new Exception( 'Invalid schema was enabled.' );
    update_post_meta( $id, '_formvoro_schema', showne_contact_default_schema() );
    if ( true !== showne_contact_set_form_enabled( $id, true ) || 'publish' !== get_post_status( $id ) ) throw new Exception( 'Enable failed.' );
    if ( ! is_wp_error( showne_contact_set_form_enabled( $id, true ) ) ) throw new Exception( 'Stale enable request accepted.' );
    if ( true !== showne_contact_set_form_enabled( $id, false ) || 'draft' !== get_post_status( $id ) ) throw new Exception( 'Disable failed.' );
    if ( ! get_post( $message ) || 'Keep this message.' !== get_post_field( 'post_content', $message ) ) throw new Exception( 'Submission changed.' );
    wp_set_current_user( 0 );
    if ( ! is_wp_error( showne_contact_set_form_enabled( $id, true ) ) || 'draft' !== get_post_status( $id ) ) throw new Exception( 'Unauthorized change accepted.' );
    echo "PASS form status, invalid schema, stale action, permissions and preserved submission\n";
} finally {
    wp_set_current_user( $admin[0]->ID );
    wp_delete_post( $message, true );
    wp_delete_post( $id, true );
}
