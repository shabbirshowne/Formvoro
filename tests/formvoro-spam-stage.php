<?php
/** Run only against a disposable Formvoro WordPress installation. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
if ( function_exists( 'mb_stripos' ) ) throw new Exception( 'Run this test with mb_stripos disabled.' );
$terms = '';
$options = function ( $value, $key ) use ( &$terms ) { return 'showne_contact_blocked_terms' === $key ? $terms : $value; };
$no_lock = function ( $query ) { return 0 === strpos( $query, 'SELECT GET_LOCK(' ) ? 'SELECT NULL' : $query; };
add_filter( 'formvoro_option_value', $options, 10, 2 );
$request = function ( $subject ) {
    $r = new WP_REST_Request( 'POST', '/showne-contact/v1/submit' );
    $r->set_header( 'content-type', 'application/json' );
    $r->set_body( wp_json_encode( array( 'name' => 'Synthetic', 'email' => 'spam-test@example.invalid', 'subject' => $subject, 'message' => 'Synthetic message', 'consent' => true, 'website' => '' ) ) );
    return $r;
};
try {
    foreach ( array( array( 'offer', 'SPECIAL OFFER' ), array( 'привет', 'ПРИВЕТ' ), array( '[.*]', 'literal [.*] text' ) ) as $case ) {
        $terms = $case[0]; $result = showne_contact_submit( $request( $case[1] ) );
        if ( ! is_wp_error( $result ) || 'blocked' !== $result->get_error_code() ) throw new Exception( 'Expected literal case-insensitive match.' );
    }
    $terms = '[.*]'; add_filter( 'query', $no_lock );
    $result = showne_contact_submit( $request( 'ordinary text' ) );
    remove_filter( 'query', $no_lock );
    if ( ! is_wp_error( $result ) || 'submission_unavailable' !== $result->get_error_code() ) throw new Exception( 'Regex metacharacters were not treated literally.' );
    $terms = "\xff"; $result = showne_contact_submit( $request( 'ordinary text' ) );
    if ( ! is_wp_error( $result ) || 'invalid' !== $result->get_error_code() ) throw new Exception( 'Invalid UTF-8 did not fail safely.' );
    echo "PASS spam phrases without mbstring: case, Unicode, literal metacharacters, invalid UTF-8\n";
} finally {
    remove_filter( 'query', $no_lock );
    remove_filter( 'formvoro_option_value', $options, 10 );
}
