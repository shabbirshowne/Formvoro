<?php
/** Emit an export of synthetic data; isolated staging cleanup removes the records. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
require_once WP_PLUGIN_DIR . '/formvoro/export.php';
$admin = get_user_by( 'login', 'formvoro_test' );
if ( ! $admin ) throw new Exception( 'Test administrator missing.' );
wp_set_current_user( $admin->ID );
$allowed = wp_insert_post( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'post_title' => 'Allowed synthetic', 'post_content' => 'Allowed' ), true );
$denied = wp_insert_post( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'post_title' => 'Denied synthetic', 'post_content' => 'Denied' ), true );
if ( is_wp_error( $allowed ) || ! $allowed || is_wp_error( $denied ) || ! $denied ) throw new Exception( 'Could not create synthetic data.' );
add_filter( 'map_meta_cap', function ( $caps, $cap, $user_id, $args ) use ( $denied ) { return 'edit_post' === $cap && isset( $args[0] ) && (int) $args[0] === $denied ? array( 'do_not_allow' ) : $caps; }, 10, 4 );
$_POST = array( 'format' => 'json', '_wpnonce' => wp_create_nonce( 'showne_contact_export' ) );
$_REQUEST = $_POST;
do_action( 'admin_post_showne_contact_export' );
throw new Exception( 'Export did not terminate.' );
