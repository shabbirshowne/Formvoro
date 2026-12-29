<?php
/** Verify checkbox defaults on an isolated WordPress site. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$schema = showne_contact_default_schema();
$schema[] = array( 'id' => 'topics', 'type' => 'checkbox', 'label' => 'Topics', 'required' => true, 'options' => array( 'Research', 'Business', 'Other' ), 'default_values' => array( 'Research', 'Other' ) );
$valid = showne_contact_validate_config( $schema );
if ( is_wp_error( $valid ) || array( 'Research', 'Other' ) !== $valid[6]['default_values'] ) throw new Exception( 'Valid checkbox defaults rejected.' );
foreach ( array( array( 'Unknown' ), array( 'Research', 'Research' ), array( 123 ), 'Research', null ) as $bad_default ) {
    $bad = $schema; $bad[6]['default_values'] = $bad_default;
    if ( ! is_wp_error( showne_contact_validate_config( $bad ) ) ) throw new Exception( 'Invalid checkbox defaults accepted.' );
}
$bad = $schema; $bad[6]['type'] = 'radio';
if ( ! is_wp_error( showne_contact_validate_config( $bad ) ) ) throw new Exception( 'Defaults accepted for wrong field type.' );
if ( is_wp_error( showne_contact_validate_config( showne_contact_default_schema() ) ) ) throw new Exception( 'Legacy schema rejected.' );
$id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'publish', 'post_title' => 'Synthetic checkbox defaults' ), true );
if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Could not create synthetic form.' );
try {
    update_post_meta( $id, '_formvoro_schema', $valid );
    $html = do_shortcode( '[formvoro id="' . $id . '"]' );
    foreach ( array( 'Research', 'Other' ) as $option ) if ( ! preg_match( '/<input type="checkbox" name="topics\[\]" value="' . preg_quote( $option, '/' ) . '"[^>]*checked=["\x27]checked["\x27]/', $html ) ) throw new Exception( 'Checkbox default not rendered.' );
    if ( preg_match( '/<input type="checkbox" name="topics\[\]" value="Business"[^>]*checked=/', $html ) ) throw new Exception( 'Unexpected checkbox default.' );
    echo "PASS checkbox default validation, legacy schema and shortcode rendering\n";
} finally { wp_delete_post( $id, true ); }
