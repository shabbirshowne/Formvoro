<?php
/** Verify choice defaults on an isolated test installation. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$schema = showne_contact_default_schema();
$schema[] = array( 'id' => 'topic', 'type' => 'select', 'label' => 'Topic', 'required' => true, 'options' => array( 'Research', 'Business' ), 'default_value' => 'Business' );
$schema[] = array( 'id' => 'reply', 'type' => 'radio', 'label' => 'Reply', 'required' => false, 'options' => array( 'Email', 'Phone' ), 'default_value' => 'Phone' );
$valid = showne_contact_validate_config( $schema );
if ( is_wp_error( $valid ) || 'Business' !== $valid[6]['default_value'] || 'Phone' !== $valid[7]['default_value'] ) throw new Exception( 'Valid defaults were rejected.' );
$bad = $schema; $bad[6]['default_value'] = 'Other';
if ( ! is_wp_error( showne_contact_validate_config( $bad ) ) ) throw new Exception( 'Unknown default choice accepted.' );
$bad = $schema; $bad[7]['type'] = 'checkbox';
if ( ! is_wp_error( showne_contact_validate_config( $bad ) ) ) throw new Exception( 'Unsupported checkbox default accepted.' );
if ( is_wp_error( showne_contact_validate_config( showne_contact_default_schema() ) ) ) throw new Exception( 'Legacy schema rejected.' );
$id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'publish', 'post_title' => 'Synthetic choice defaults' ), true );
if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Could not create synthetic form.' );
try {
    update_post_meta( $id, '_formvoro_schema', $valid );
    $html = do_shortcode( '[formvoro id="' . $id . '"]' );
    if ( ! preg_match( '/<option value="Business"\s+selected=["\x27]selected["\x27]/', $html ) ) throw new Exception( 'Selected dropdown default missing.' );
    if ( ! preg_match( '/<input type="radio" name="reply" value="Phone"[^>]*checked=["\x27]checked["\x27]/', $html ) ) throw new Exception( 'Checked radio default missing.' );
    echo "PASS default choice validation, legacy schema and shortcode rendering\n";
} finally { wp_delete_post( $id, true ); }
