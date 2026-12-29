<?php
/** Check message rendering and confirmation sender on disposable staging only. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$plugin_dir = getenv( 'FORMVORO_TEST_PLUGIN_DIR' );
if ( ! in_array( $plugin_dir, array( 'showne-contact', 'formvoro' ), true ) ) throw new Exception( 'Invalid plugin directory.' );
require_once ABSPATH . 'wp-admin/includes/template.php';
require_once WP_PLUGIN_DIR . '/' . $plugin_dir . '/admin.php';
$admin = get_user_by( 'login', 'formvoro_test' );
if ( ! $admin ) throw new Exception( 'Test administrator missing.' );
wp_set_current_user( $admin->ID );
$id = wp_insert_post( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'post_title' => 'Synthetic message', 'post_content' => "Hello\n<img src=x onerror=alert(1)>" ), true );
if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Could not create test message.' );
$messages = array();
$capture = function ( $result, $atts ) use ( &$messages ) { $messages[] = $atts; return true; };
add_filter( 'pre_wp_mail', $capture, 10, 2 );
$previous_options = array();
foreach ( array( 'recipient', 'notify_enabled', 'autoreply_enabled', 'autoreply_from', 'autoreply_body', 'autoreply_from_name' ) as $suffix ) {
    $key = 'showne_contact_' . $suffix;
    $previous_options[ $key ] = get_option( $key, null );
}
try {
    update_post_meta( $id, '_showne_contact_attachment', array( 'name' => 'synthetic.png', 'mime' => 'image/png', 'data' => base64_encode( 'synthetic' ), 'size' => 9 ) );
    update_option( 'showne_contact_recipient', 'owner@example.invalid' );
    update_option( 'showne_contact_notify_enabled', '1' );
    update_option( 'showne_contact_autoreply_enabled', '1' );
    update_option( 'showne_contact_autoreply_from', 'noreply@example.invalid' );
    update_option( 'showne_contact_autoreply_body', 'Hello {name}, we will get back to you as soon as possible.' );
    showne_contact_notify( $id, 'Synthetic', 'visitor@example.invalid', 'Test', 'Test message' );
    if ( count( $messages ) !== 2 || ! in_array( 'From: noreply@example.invalid', (array) $messages[1]['headers'], true ) || false === strpos( $messages[1]['message'], 'Hello Synthetic' ) ) throw new Exception( 'Automatic reply headers or template incorrect.' );
    if ( in_array( 'From: noreply@example.invalid', (array) $messages[0]['headers'], true ) ) throw new Exception( 'Automatic reply sender leaked into administrator notification.' );
    if ( 'formvoro' === $plugin_dir ) {
        $messages = array();
        update_option( 'showne_contact_autoreply_from_name', 'Example Site' );
        showne_contact_notify( $id, 'Synthetic', 'visitor@example.invalid', 'Test', 'Test message' );
        if ( ! in_array( 'From: Example Site <noreply@example.invalid>', (array) $messages[1]['headers'], true ) ) throw new Exception( 'Configurable sender name missing.' );
        $messages = array();
        update_option( 'showne_contact_autoreply_from_name', "Example\r\nBcc: injected@example.invalid" );
        showne_contact_notify( $id, 'Synthetic', 'visitor@example.invalid', 'Test', 'Test message' );
        foreach ( (array) $messages[1]['headers'] as $header ) if ( false !== strpos( $header, "\r" ) || false !== strpos( $header, "\n" ) ) throw new Exception( 'Sender name allowed header injection.' );
    }
    $messages = array();
    update_option( 'showne_contact_autoreply_from', "noreply@example.invalid\r\nBcc: injected@example.invalid" );
    showne_contact_notify( $id, 'Synthetic', 'visitor@example.invalid', 'Test', 'Test message' );
    if ( ! empty( $messages[1]['headers'] ) ) throw new Exception( 'Invalid sender header accepted.' );
    global $wp_meta_boxes;
    do_action( 'add_meta_boxes_showne_message', get_post( $id ) );
    $box = $wp_meta_boxes['showne_message']['normal']['high']['formvoro_message_content'] ?? null;
    if ( ! is_array( $box ) || ! is_callable( $box['callback'] ) ) throw new Exception( 'Message and attachment panel missing.' );
    ob_start(); call_user_func( $box['callback'], get_post( $id ) ); $html = ob_get_clean();
    if ( false === strpos( $html, 'synthetic.png' ) || false === strpos( $html, 'showne_contact_download' ) || false === strpos( $html, 'Hello' ) || false !== strpos( $html, '<img src=x' ) ) throw new Exception( 'Message or safe attachment link did not render.' );
    if ( ! preg_match( '/href="([^"]+)"/', $html, $match ) ) throw new Exception( 'Attachment URL missing.' );
    parse_str( (string) wp_parse_url( html_entity_decode( $match[1] ), PHP_URL_QUERY ), $query );
    $nonce_action = 'formvoro' === $plugin_dir ? 'showne_contact_download' : 'showne_contact_download_' . $id;
    if ( (string) $id !== (string) ( $query['message_id'] ?? '' ) || empty( $query['_wpnonce'] ) || ! wp_verify_nonce( $query['_wpnonce'], $nonce_action ) ) throw new Exception( 'Attachment link nonce is invalid.' );
    echo "PASS message rendering, attachment link, configurable sender and header injection rejection\n";
} finally {
    foreach ( $previous_options as $key => $value ) {
        if ( null === $value ) {
            delete_option( $key );
        } else {
            update_option( $key, $value );
        }
    }
    remove_filter( 'pre_wp_mail', $capture, 10 );
    wp_delete_post( $id, true );
}
