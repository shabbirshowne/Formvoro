<?php
/** Exercise database-lock failures and retry only on the isolated test site. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) {
    throw new Exception( 'Refusing to run outside the isolated test installation.' );
}
$suffix = wp_generate_password( 12, false, false );
$email = 'lock-' . strtolower( $suffix ) . '@example.invalid';
$subject = 'Synthetic lock test ' . $suffix;
$request = new WP_REST_Request( 'POST', '/showne-contact/v1/submit' );
$request->set_header( 'content-type', 'application/json' );
$request->set_body( wp_json_encode( array( 'name' => 'Synthetic Test', 'email' => $email, 'subject' => $subject, 'message' => 'Synthetic test', 'consent' => true, 'website' => '' ) ) );
$reject_lock = function ( $query ) { return 0 === strpos( $query, 'SELECT GET_LOCK(' ) ? 'SELECT NULL' : $query; };
$lost_lock = function ( $query ) { return 0 === strpos( $query, 'SELECT IS_USED_LOCK(' ) ? 'SELECT 0' : $query; };
$reject_rate_write = function ( $query ) { return false !== stripos( $query, 'INSERT INTO' ) && false !== strpos( $query, '_transient_showne_contact_' ) ? 'SELECT 1 WHERE 0' : $query; };
$reject_duplicate_write = function ( $query ) { return false !== stripos( $query, 'INSERT INTO' ) && false !== strpos( $query, '_transient_showne_dup_' ) ? 'SELECT 1 WHERE 0' : $query; };
add_filter( 'pre_wp_mail', '__return_false' );
try {
    add_filter( 'query', $reject_lock );
    $failed = showne_contact_submit( $request );
    remove_filter( 'query', $reject_lock );
    if ( ! is_wp_error( $failed ) || 'submission_unavailable' !== $failed->get_error_code() ) throw new Exception( 'Database lock failure did not fail safely.' );
    add_filter( 'query', $lost_lock );
    $failed = showne_contact_submit( $request );
    remove_filter( 'query', $lost_lock );
    if ( ! is_wp_error( $failed ) || 'submission_unavailable' !== $failed->get_error_code() ) throw new Exception( 'Lost lock ownership did not fail safely.' );
    add_filter( 'query', $reject_rate_write );
    $failed = showne_contact_submit( $request );
    remove_filter( 'query', $reject_rate_write );
    if ( ! is_wp_error( $failed ) || 'submission_unavailable' !== $failed->get_error_code() ) throw new Exception( 'Rate marker failure did not fail safely.' );
    add_filter( 'wp_insert_post_empty_content', '__return_true' );
    $failed = showne_contact_submit( $request );
    remove_filter( 'wp_insert_post_empty_content', '__return_true' );
    if ( ! is_wp_error( $failed ) || 'save_failed' !== $failed->get_error_code() ) throw new Exception( 'Insert failure was not reported.' );
    add_filter( 'query', $reject_duplicate_write );
    $failed = showne_contact_submit( $request );
    remove_filter( 'query', $reject_duplicate_write );
    if ( ! is_wp_error( $failed ) || 'save_failed' !== $failed->get_error_code() ) throw new Exception( 'Duplicate marker failure was not reported.' );
    if ( get_posts( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'title' => $subject, 'numberposts' => 5 ) ) ) throw new Exception( 'Incomplete message was not removed.' );
    $saved = showne_contact_submit( $request );
    if ( is_wp_error( $saved ) ) throw new Exception( 'Retry after failure did not succeed: ' . $saved->get_error_code() );
    $posts = get_posts( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'title' => $subject, 'numberposts' => 5 ) );
    if ( 1 !== count( $posts ) ) throw new Exception( 'Expected one saved test message.' );
    echo "PASS lock unavailable, lost ownership, cache failures, insert failure and immediate retry\n";
} finally {
    remove_filter( 'query', $reject_lock );
    remove_filter( 'query', $lost_lock );
    remove_filter( 'query', $reject_rate_write );
    remove_filter( 'query', $reject_duplicate_write );
    remove_filter( 'wp_insert_post_empty_content', '__return_true' );
    remove_filter( 'pre_wp_mail', '__return_false' );
    foreach ( get_posts( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'title' => $subject, 'numberposts' => 5 ) ) as $post ) wp_delete_post( $post->ID, true );
}
