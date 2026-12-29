<?php
/** Verify descriptions on the existing contact fields in isolated staging. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$schema = showne_contact_default_schema();
$schema[0]['description'] = '<b>Use your full name</b>';
$schema[3]['description'] = 'Tell us how we can help.';
$valid = showne_contact_validate_config( $schema );
if ( is_wp_error( $valid ) || 'Use your full name' !== $valid[0]['description'] ) throw new Exception( 'Description rejected or unsafe markup retained.' );
$bad = $schema; $bad[0]['description'] = str_repeat( 'a', 301 );
if ( ! is_wp_error( showne_contact_validate_config( $bad ) ) ) throw new Exception( 'Overlong description accepted.' );
$bad = $schema; $bad[0]['default_value'] = 'Example';
if ( ! is_wp_error( showne_contact_validate_config( $bad ) ) ) throw new Exception( 'Unsupported core default accepted.' );
if ( is_wp_error( showne_contact_validate_config( showne_contact_default_schema() ) ) ) throw new Exception( 'Legacy schema rejected.' );
$id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'publish', 'post_title' => 'Synthetic descriptions' ), true );
if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Could not create synthetic form.' );
try {
    update_post_meta( $id, '_formvoro_schema', $valid );
    $html = do_shortcode( '[formvoro id="' . $id . '"]' );
    if ( ! preg_match( '/aria-describedby="([^"]+name-help)"/', $html, $match ) || false === strpos( $html, 'id="' . $match[1] . '"' ) || false === strpos( $html, 'Use your full name' ) ) throw new Exception( 'Accessible description missing.' );
    if ( false !== strpos( $html, '<b>Use your full name</b>' ) ) throw new Exception( 'Unsafe markup retained.' );
    echo "PASS core descriptions, sanitization, bounds and accessible shortcode\n";
} finally { wp_delete_post( $id, true ); }
