<?php
/** Test individual-form import on a disposable WordPress installation. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$admin = get_user_by( 'login', 'formvoro_test' );
if ( ! $admin ) throw new Exception( 'Test administrator missing.' );
wp_set_current_user( $admin->ID );
$message = wp_insert_post( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'post_title' => 'Synthetic transfer message', 'post_content' => 'Preserve this message.' ), true );
if ( is_wp_error( $message ) || ! $message ) throw new Exception( 'Could not create synthetic message.' );
$id = 0;
try {
    $document = array( 'format' => 'formvoro-form', 'version' => 1, 'name' => '<b>Imported form</b>', 'schema' => showne_contact_default_schema() );
    foreach ( array( null, array(), array_merge( $document, array( 'version' => 2 ) ), array_merge( $document, array( 'name' => str_repeat( 'x', 151 ) ) ), array_merge( $document, array( 'schema' => array() ) ) ) as $bad ) {
        if ( ! is_wp_error( showne_contact_import_form_document( $bad ) ) ) throw new Exception( 'Invalid form import accepted.' );
    }
    $id = showne_contact_import_form_document( $document );
    if ( is_wp_error( $id ) || ! $id || 'draft' !== get_post_status( $id ) || 'Imported form' !== get_the_title( $id ) || is_wp_error( showne_contact_validate_config( get_post_meta( $id, '_formvoro_schema', true ) ) ) ) throw new Exception( 'Valid form did not become a sanitized draft.' );
    if ( 'Preserve this message.' !== get_post_field( 'post_content', $message ) ) throw new Exception( 'Existing message changed.' );
    wp_set_current_user( 0 );
    if ( ! is_wp_error( showne_contact_import_form_document( $document ) ) ) throw new Exception( 'Unauthorized import accepted.' );
    echo "PASS form import validation, draft status, permissions and preserved message\n";
} finally {
    wp_set_current_user( $admin->ID );
    if ( is_int( $id ) && $id ) wp_delete_post( $id, true );
    wp_delete_post( $message, true );
}
