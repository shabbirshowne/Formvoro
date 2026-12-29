<?php
/** Validate width settings and shortcode rendering only on a disposable test site. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$schema = showne_contact_default_schema();
if ( is_wp_error( showne_contact_validate_config( $schema ) ) ) throw new Exception( 'Legacy schema rejected.' );
$schema[] = array( 'id' => 'first_extra', 'type' => 'text', 'label' => 'First', 'placeholder' => '', 'required' => false, 'width' => 'half' );
$schema[] = array( 'id' => 'second_extra', 'type' => 'text', 'label' => 'Second', 'placeholder' => '', 'required' => false, 'width' => 'half' );
$validated = showne_contact_validate_config( $schema );
if ( is_wp_error( $validated ) || 'half' !== $validated[6]['width'] || 'half' !== $validated[7]['width'] ) throw new Exception( 'Valid widths rejected.' );
$invalid = $schema; $invalid[6]['width'] = 'invalid';
if ( ! is_wp_error( showne_contact_validate_config( $invalid ) ) ) throw new Exception( 'Invalid width accepted.' );
$id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'publish', 'post_title' => 'Synthetic width test' ), true );
if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Could not create test form.' );
try {
    update_post_meta( $id, '_formvoro_schema', $validated );
    $html = do_shortcode( '[formvoro id="' . $id . '"]' );
    if ( 2 !== substr_count( $html, 'class="formvoro-field formvoro-field-half"' ) ) throw new Exception( 'Half-width shortcode markup missing.' );
    echo "PASS legacy schema, width validation and shortcode markup\n";
} finally {
    wp_delete_post( $id, true );
}
