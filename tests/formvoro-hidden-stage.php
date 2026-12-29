<?php
/** Exercise fixed hidden fields only on a disposable WordPress installation. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$schema = showne_contact_default_schema();
$schema[] = array( 'id' => 'source_tag', 'type' => 'hidden', 'label' => 'Source', 'required' => false, 'default_value' => '<b>campaign</b>' );
$valid = showne_contact_validate_config( $schema );
if ( is_wp_error( $valid ) || 'campaign' !== $valid[6]['default_value'] ) throw new Exception( 'Hidden value was not validated and sanitized.' );
foreach ( array(
    array( 'id' => 'website' ), array( 'required' => true ), array( 'default_value' => str_repeat( 'x', 201 ) ),
    array( 'default_value' => array( 'bad' ) ), array( 'condition' => array( 'field' => 'topic', 'equals' => 'x' ) ), array( 'width' => 'half' ),
) as $change ) {
    $bad = $schema; $bad[6] = array_merge( $bad[6], $change );
    if ( ! is_wp_error( showne_contact_validate_config( $bad ) ) ) throw new Exception( 'Invalid hidden field accepted.' );
}
if ( is_wp_error( showne_contact_validate_config( showne_contact_default_schema() ) ) ) throw new Exception( 'Legacy schema rejected.' );
$form_id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'publish', 'post_title' => 'Synthetic hidden field' ), true );
if ( is_wp_error( $form_id ) || ! $form_id ) throw new Exception( 'Could not create synthetic form.' );
$message_id = 0;
add_filter( 'pre_wp_mail', '__return_false' );
try {
    update_post_meta( $form_id, '_formvoro_schema', $valid );
    $html = do_shortcode( '[formvoro id="' . $form_id . '"]' );
    if ( false === strpos( $html, '<input type="hidden" name="source_tag" value="campaign">' ) ) throw new Exception( 'Hidden field markup missing.' );
    $subject = 'Hidden synthetic ' . wp_generate_password( 12, false, false );
    $email = 'hidden-' . strtolower( wp_generate_password( 12, false, false ) ) . '@example.invalid';
    $request = new WP_REST_Request( 'POST', '/showne-contact/v1/submit' );
    $request->set_header( 'content-type', 'application/json' );
    $request->set_body( wp_json_encode( array( 'name' => 'Synthetic', 'email' => $email, 'subject' => $subject, 'message' => 'Synthetic message', 'consent' => true, 'source_tag' => 'attacker supplied' ) ) );
    $response = showne_contact_process( $request, $valid, $form_id );
    if ( is_wp_error( $response ) || empty( $response->get_data()['saved'] ) ) throw new Exception( 'Synthetic submission failed.' );
    $q = new WP_Query( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'title' => $subject, 'posts_per_page' => 2 ) );
    if ( 1 !== $q->found_posts ) throw new Exception( 'Synthetic submission missing or duplicated.' );
    $message_id = $q->posts[0]->ID;
    $body = $q->posts[0]->post_content;
    if ( false === strpos( $body, 'Source: campaign' ) || false !== strpos( $body, 'attacker supplied' ) ) throw new Exception( 'Submitted hidden value was trusted.' );
    echo "PASS hidden-field validation, rendering and tamper resistance\n";
} finally {
    remove_filter( 'pre_wp_mail', '__return_false' );
    if ( $message_id ) wp_delete_post( $message_id, true );
    wp_delete_post( $form_id, true );
}
