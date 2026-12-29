<?php
/** Run only against an isolated /tmp/formvoro-dash.* WordPress installation. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) {
    throw new Exception( 'Refusing to run outside the isolated migration test installation.' );
}
$phase = getenv( 'FORMVORO_TEST_PHASE' );
$id_key = 'formvoro_migration_test_message';
if ( 'seed' === $phase ) {
    if ( get_option( $id_key ) ) throw new Exception( 'Test data already exists.' );
    $id = wp_insert_post( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'post_title' => 'Formvoro migration test', 'post_content' => 'Synthetic message' ), true );
    if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Test message could not be created.' );
    update_post_meta( $id, '_showne_contact_name', 'Synthetic sender' );
    update_option( $id_key, $id, false );
    update_option( 'showne_contact_recipient', 'migration-test@example.invalid', false );
    echo "PASS synthetic message and settings created\n";
} elseif ( 'check' === $phase ) {
    $expected = getenv( 'FORMVORO_TEST_PLUGIN' );
    $supported = array( 'showne-contact/showne-contact.php', 'formvoro/showne-contact.php' );
    if ( ! in_array( $expected, $supported, true ) ) throw new Exception( 'Invalid expected plugin.' );
    $active = get_option( 'active_plugins', array() );
    $matches = array_values( array_intersect( $supported, $active ) );
    if ( array( $expected ) !== $matches ) throw new Exception( 'Incorrect active plugin paths.' );
    $loaded = ( new ReflectionFunction( 'showne_contact_submit' ) )->getFileName();
    if ( false === strpos( $loaded, '/plugins/' . $expected ) ) throw new Exception( 'Wrong plugin file loaded.' );
    $id = (int) get_option( $id_key );
    $post = get_post( $id );
    if ( ! $post || 'private' !== $post->post_status || 'Formvoro migration test' !== $post->post_title || 'Synthetic message' !== $post->post_content || 'Synthetic sender' !== get_post_meta( $id, '_showne_contact_name', true ) ) throw new Exception( 'Synthetic submission or metadata changed.' );
    if ( 'migration-test@example.invalid' !== showne_contact_option( 'showne_contact_recipient', '' ) ) throw new Exception( 'Recipient changed.' );
    $routes = rest_get_server()->get_routes();
    if ( ! isset( $routes['/showne-contact/v1/submit'], $routes['/showne-contact/v1/config'] ) ) throw new Exception( 'Existing REST routes missing.' );
    echo "PASS active path, loader, submission, metadata, recipient and REST routes\n";
} else {
    throw new Exception( 'Unknown test phase.' );
}
