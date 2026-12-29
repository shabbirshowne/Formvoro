<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/** Retention is disabled unless an administrator explicitly enables it. */
function showne_contact_retention_days() {
    $days = (int) showne_contact_option( 'showne_contact_retention_days', 0 );
    return $days >= 30 && $days <= 3650 ? $days : 0;
}
add_action( 'init', function () {
    if ( showne_contact_retention_days() && ! wp_next_scheduled( 'showne_contact_retention' ) ) wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'showne_contact_retention' );
} );
add_action( 'showne_contact_retention', function () {
    $days = showne_contact_retention_days();
    if ( ! $days || ( defined( 'EMPTY_TRASH_DAYS' ) && EMPTY_TRASH_DAYS <= 0 ) ) return;
    $threshold = current_datetime()->modify( '-' . $days . ' days' )->format( 'Y-m-d H:i:s' );
    $posts = get_posts( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'posts_per_page' => 100, 'date_query' => array( array( 'before' => $threshold, 'inclusive' => false ) ), 'fields' => 'ids' ) );
    foreach ( $posts as $id ) wp_trash_post( $id );
} );
