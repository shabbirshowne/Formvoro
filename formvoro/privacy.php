<?php
if ( ! defined( 'ABSPATH' ) ) exit;
add_filter( 'wp_privacy_personal_data_exporters', function ( $exporters ) {
    $exporters['showne-contact'] = array( 'exporter_friendly_name' => 'Formvoro submissions', 'callback' => 'showne_contact_privacy_export' );
    return $exporters;
} );
add_filter( 'wp_privacy_personal_data_erasers', function ( $erasers ) {
    $erasers['showne-contact'] = array( 'eraser_friendly_name' => 'Formvoro submissions', 'callback' => 'showne_contact_privacy_erase' );
    return $erasers;
} );
function showne_contact_privacy_query( $email, $page ) {
    if ( ! is_string( $email ) || ! is_email( $email ) ) return array();
    $email = sanitize_email( $email );
    // Personal-data requests require an exact email lookup; process at most 50 messages per batch.
    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value
    return get_posts( array( 'post_type' => 'showne_message', 'post_status' => array( 'private', 'trash' ), 'posts_per_page' => 50, 'paged' => max( 1, (int) $page ), 'meta_key' => '_showne_contact_email', 'meta_value' => $email, 'orderby' => 'ID', 'order' => 'ASC' ) );
}
function showne_contact_privacy_export( $email, $page = 1 ) {
    $posts = showne_contact_privacy_query( $email, $page ); $data = array();
    foreach ( $posts as $post ) $data[] = array( 'group_id' => 'showne-contact', 'group_label' => 'Formvoro submissions', 'item_id' => 'showne-message-' . $post->ID, 'data' => array(
        array( 'name' => 'Name', 'value' => get_post_meta( $post->ID, '_showne_contact_name', true ) ),
        array( 'name' => 'Email', 'value' => get_post_meta( $post->ID, '_showne_contact_email', true ) ),
        array( 'name' => 'Subject', 'value' => $post->post_title ), array( 'name' => 'Message', 'value' => $post->post_content ), array( 'name' => 'Date', 'value' => $post->post_date ),
    ) );
    return array( 'data' => $data, 'done' => count( $posts ) < 50 );
}
function showne_contact_privacy_erase( $email, $page = 1 ) {
    /* Always take the first batch: erased rows no longer appear in later queries. */
    $posts = showne_contact_privacy_query( $email, 1 ); $removed = false; $retained = false;
    foreach ( $posts as $post ) { if ( wp_delete_post( $post->ID, true ) ) $removed = true; else $retained = true; }
    return array( 'items_removed' => $removed, 'items_retained' => $retained, 'messages' => $retained ? array( 'Some contact messages could not be removed.' ) : array(), 'done' => count( $posts ) < 50 || $retained );
}
