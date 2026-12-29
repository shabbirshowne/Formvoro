<?php
/** Verify subject settings with synthetic submissions on isolated staging only. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$schema = showne_contact_default_schema();
$optional = $schema;
foreach ( $optional as &$field ) if ( 'subject' === $field['id'] ) $field['required'] = false;
unset( $field );
if ( is_wp_error( showne_contact_validate_config( $optional ) ) ) throw new Exception( 'Optional subject rejected.' );
$invalid = $optional;
foreach ( $invalid as &$field ) if ( 'email' === $field['id'] ) $field['required'] = false;
unset( $field );
if ( ! is_wp_error( showne_contact_validate_config( $invalid ) ) ) throw new Exception( 'Required email was made optional.' );
$data = array( 'name' => 'Synthetic', 'email' => 'subject-' . strtolower( wp_generate_password( 12, false, false ) ) . '@example.invalid', 'message' => 'Synthetic optional subject test', 'consent' => '1', 'website' => '' );
$req = new WP_REST_Request( 'POST' ); $req->set_body_params( $data );
if ( ! is_wp_error( showne_contact_process( $req, $schema ) ) ) throw new Exception( 'Legacy required subject was accepted empty.' );
add_filter( 'pre_wp_mail', '__return_true' );
$result = showne_contact_process( $req, $optional );
if ( is_wp_error( $result ) || empty( $result->get_data()['saved'] ) ) throw new Exception( 'Optional subject submission failed.' );
$posts = get_posts( array( 'post_type' => 'showne_message', 'post_status' => 'private', 's' => 'Synthetic optional subject test', 'posts_per_page' => 10 ) );
try {
    if ( 1 !== count( $posts ) || 'No subject' !== $posts[0]->post_title || 'Synthetic optional subject test' !== $posts[0]->post_content ) throw new Exception( 'Optional subject message was not stored correctly.' );
    $req->set_body_params( array_merge( $data, array( 'subject' => array( 'invalid' ) ) ) );
    if ( ! is_wp_error( showne_contact_process( $req, $optional ) ) ) throw new Exception( 'Non-string subject accepted.' );
    echo "PASS optional subject, legacy requirements, input validation and saved message\n";
} finally {
    foreach ( $posts as $post ) wp_delete_post( $post->ID, true );
}
