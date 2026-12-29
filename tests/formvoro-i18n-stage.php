<?php
/** Verify translation hooks only on the disposable WordPress test installation. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$translate = function ( $translated, $text, $domain ) {
    if ( 'formvoro' !== $domain ) return $translated;
    if ( 'A form must have between 1 and 30 fields.' === $text ) return 'Translated schema error';
    if ( 'Please complete all required fields.' === $text ) return 'Translated required error';
    if ( 'Your name' === $text ) return 'Translated name';
    return $translated;
};
add_filter( 'gettext', $translate, 10, 3 );
try {
    $schema_error = showne_contact_validate_schema( array() );
    if ( ! is_wp_error( $schema_error ) || 'Translated schema error' !== $schema_error->get_error_message() ) throw new Exception( 'Schema error was not translated.' );
    $request = new WP_REST_Request( 'POST', '/showne-contact/v1/submit' );
    $request->set_header( 'content-type', 'application/json' );
    $request->set_body( '{}' );
    $error = showne_contact_submit( $request );
    if ( ! is_wp_error( $error ) || 'Translated required error' !== $error->get_error_message() ) throw new Exception( 'Submission error was not translated.' );
    $schema = showne_contact_default_schema();
    if ( 'Translated name' !== $schema[0]['label'] || 'Translated name' !== $schema[0]['placeholder'] ) throw new Exception( 'Default form label was not translated.' );
    echo "PASS schema and submission errors and default labels use the Formvoro translation domain\n";
} finally {
    remove_filter( 'gettext', $translate, 10 );
}
