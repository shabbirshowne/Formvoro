<?php
/** Exercise form-list submission counts only against disposable staging data. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$forms = array(); $messages = array();
try {
    for ( $i = 0; $i < 2; $i++ ) {
        $id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'publish', 'post_title' => 'Synthetic count form' ), true );
        if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Could not create synthetic form.' );
        $forms[] = $id;
    }
    foreach ( array( array( $forms[0], 'private' ), array( $forms[0], 'private' ), array( $forms[1], 'private' ), array( $forms[0], 'trash' ) ) as $entry ) {
        $id = wp_insert_post( array( 'post_type' => 'showne_message', 'post_status' => $entry[1], 'post_title' => 'Synthetic count message' ), true );
        if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Could not create synthetic message.' );
        $messages[] = $id; add_post_meta( $id, '_formvoro_form_id', $entry[0] );
    }
    add_post_meta( $messages[0], '_formvoro_form_id', $forms[0] );
    $counts = showne_contact_form_submission_counts( $forms );
    if ( ! is_array( $counts ) || 2 !== $counts[$forms[0]] || 1 !== $counts[$forms[1]] ) throw new Exception( 'Incorrect form counts.' );
    global $wp_query;
    $original_query = $wp_query;
    $wp_query = new WP_Query( array( 'post_type' => 'formvoro_form', 'post__in' => $forms, 'posts_per_page' => 2 ) );
    ob_start(); do_action( 'manage_formvoro_form_posts_custom_column', 'formvoro_submissions', $forms[0] ); $html = ob_get_clean();
    $wp_query = $original_query;
    if ( false === strpos( $html, 'formvoro_form=' . $forms[0] ) || false === strpos( $html, '>2</a>' ) ) throw new Exception( 'Form count link is incorrect.' );
    $invalid_sql = function ( $query ) { return false !== strpos( $query, 'COUNT(DISTINCT p.ID)' ) ? 'SELECT FROM' : $query; };
    add_filter( 'query', $invalid_sql );
    $failed = showne_contact_form_submission_counts( $forms );
    remove_filter( 'query', $invalid_sql );
    if ( null !== $failed ) throw new Exception( 'Database failure did not return unavailable.' );
    echo "PASS form counts, duplicate metadata, trash exclusion and database failure\n";
} finally {
    foreach ( $messages as $id ) wp_delete_post( $id, true );
    foreach ( $forms as $id ) wp_delete_post( $id, true );
}
