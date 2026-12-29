<?php
/** Verify the global submit label on disposable staging only. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
require_once WP_PLUGIN_DIR . '/formvoro/settings-transfer.php';
delete_option( 'showne_contact_submit_label' );
if ( 'Send message' !== showne_contact_submit_label() ) throw new Exception( 'Legacy default changed.' );
update_option( 'showne_contact_submit_label', '<b>Start a conversation</b>' );
if ( 'Start a conversation' !== showne_contact_submit_label() ) throw new Exception( 'Button label was not sanitized.' );
$form_id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'publish', 'post_title' => 'Synthetic button label' ), true );
if ( is_wp_error( $form_id ) || ! $form_id ) throw new Exception( 'Synthetic form creation failed.' );
try {
    update_post_meta( $form_id, '_formvoro_schema', showne_contact_default_schema() );
    $html = do_shortcode( '[formvoro id="' . $form_id . '"]' );
    if ( false === strpos( $html, '<button type="submit" disabled>Start a conversation</button>' ) || false !== strpos( $html, '<b>Start' ) ) throw new Exception( 'Shortcode button incorrect.' );
    $response = rest_do_request( new WP_REST_Request( 'GET', '/showne-contact/v1/config' ) );
    if ( 'Start a conversation' !== ( $response->get_data()['submit_label'] ?? null ) ) throw new Exception( 'Public config label incorrect.' );
    $settings = showne_contact_transfer_defaults(); $settings['recipient'] = 'owner@example.invalid';
    $document = array( 'format' => 'formvoro-settings', 'version' => 1, 'settings' => $settings, 'schema' => showne_contact_default_schema() );
    unset( $document['settings']['submit_label'], $document['settings']['autoreply_from_name'] );
    $old = showne_contact_transfer_validate( $document );
    if ( is_wp_error( $old ) || array_key_exists( 'submit_label', $old['settings'] ) ) throw new Exception( 'Old backup compatibility failed.' );
    if ( array_key_exists( 'autoreply_from_name', $old['settings'] ) ) throw new Exception( 'Old backup would overwrite sender name.' );
    $document['settings']['autoreply_from_name'] = str_repeat( 'x', 101 );
    if ( ! is_wp_error( showne_contact_transfer_validate( $document ) ) ) throw new Exception( 'Overlong sender name accepted.' );
    unset( $document['settings']['autoreply_from_name'] );
    $document['settings']['submit_label'] = str_repeat( 'x', 81 );
    if ( ! is_wp_error( showne_contact_transfer_validate( $document ) ) ) throw new Exception( 'Overlong button label accepted.' );
    echo "PASS submit label, sanitization, shortcode, REST and legacy backup compatibility\n";
} finally {
    delete_option( 'showne_contact_submit_label' );
    wp_delete_post( $form_id, true );
}
