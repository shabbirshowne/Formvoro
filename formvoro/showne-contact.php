<?php
/**
 * Plugin Name: Formvoro
 * Plugin URI: https://github.com/shabbirshowne/Formvoro
 * Description: Create contact forms, manage submissions, and receive email notifications from your WordPress dashboard.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Author: Shabbir Showne
 * Author URI: https://shabbirshowne.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: formvoro
 * Domain Path: /languages
 */
if ( ! defined( 'ABSPATH' ) ) exit;
// An existing legacy installation must be deactivated before the new package is activated.
// Keep declarations inside the conditional so PHP never redeclares the legacy functions.
if ( function_exists( 'showne_contact_submit' ) ) {
    register_activation_hook( __FILE__, function () {
        wp_die( esc_html__( 'Deactivate the existing Formvoro contact plugin before activating this version. Your submissions and settings will remain in place.', 'formvoro' ), '', array( 'response' => 409 ) );
    } );
} else {
// Formvoro is the plugin's public prefix; the legacy filename preserves activation and updates.
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
if ( ! defined( 'FORMVORO_PLUGIN_FILE' ) ) define( 'FORMVORO_PLUGIN_FILE', __FILE__ );
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/attachments.php';
require_once __DIR__ . '/builder.php';

add_action( 'init', function () {
    register_post_type( 'showne_message', array(
        'labels' => array( 'name' => __( 'Submissions', 'formvoro' ), 'singular_name' => __( 'Submission', 'formvoro' ), 'menu_name' => 'Formvoro' ),
        'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => plugins_url( 'assets/formvoro-logo-transparent.png', FORMVORO_PLUGIN_FILE ),
        'supports' => array( 'title', 'editor' ), 'capability_type' => 'post', 'map_meta_cap' => true,
        'capabilities' => array( 'create_posts' => 'do_not_allow', 'edit_posts' => 'manage_options', 'edit_others_posts' => 'manage_options', 'edit_private_posts' => 'manage_options', 'publish_posts' => 'manage_options', 'read_private_posts' => 'manage_options', 'delete_posts' => 'manage_options', 'delete_others_posts' => 'manage_options', 'delete_private_posts' => 'manage_options', 'delete_published_posts' => 'manage_options' ),
    ) );
} );
// The dark green mark needs a light treatment against WordPress's dark admin sidebar.
add_action( 'admin_enqueue_scripts', function () {
    wp_add_inline_style( 'common', '#adminmenu #menu-posts-showne_message .wp-menu-image{display:flex;align-items:center;justify-content:center}#adminmenu #menu-posts-showne_message .wp-menu-image img{display:block;filter:brightness(0) invert(1);width:24px;height:24px;object-fit:contain;padding:0;margin:0}' );
} );

add_action( 'rest_api_init', function () {
    register_rest_route( 'showne-contact/v1', '/submit', array(
        'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => 'showne_contact_submit',
    ) );
} );
function showne_contact_submit( WP_REST_Request $request ) {
    return showne_contact_process( $request, showne_contact_get_schema(), 0 );
}
/** Try to discard an incomplete new submission and allow the visitor to retry. */
function showne_contact_discard_incomplete( $id, $rate_key ) {
    if ( ! wp_delete_post( $id, true ) ) {
        // The database may be unavailable: never claim that the partial record was removed.
        // This operational failure needs a server-side record even if database writes fail; no message content is logged.
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log( 'Formvoro: unable to remove incomplete submission ID ' . absint( $id ) . '.' );
    }
    delete_transient( $rate_key );
}
/** Acquire a cross-request database lock; fail closed if the database cannot provide it. */
function showne_contact_acquire_submission_lock( $key ) {
    global $wpdb;
    $name = 'formvoro_' . substr( hash( 'sha256', $key ), 0, 48 );
    // Advisory locks must use the same database connection and cannot use object caching.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $result = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $name ) );
    if ( '1' === (string) $result ) return $name;
    if ( '0' === (string) $result ) return new WP_Error( 'submission_in_progress', __( 'A similar message is already being processed. Please wait.', 'formvoro' ), array( 'status' => 429 ) );
    return new WP_Error( 'submission_unavailable', __( 'Your message could not be processed. Please try again or email us directly.', 'formvoro' ), array( 'status' => 503 ) );
}
/** Release an acquired advisory lock; the database also releases it when the connection closes. */
function showne_contact_release_submission_lock( $name ) {
    global $wpdb;
    // Lock state is connection-specific and must not be cached.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
}
/** Some database versions allow only one advisory lock per connection; verify both are held. */
function showne_contact_owns_submission_lock( $name ) {
    global $wpdb;
    // Advisory lock ownership is connection-specific and cannot be cached.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT IS_USED_LOCK(%s) = CONNECTION_ID()', $name ) );
}
function showne_contact_process( WP_REST_Request $request, $schema, $form_id = 0 ) {
    $data = $request->get_json_params();
    if ( ! is_array( $data ) ) $data = $request->get_body_params();
    if ( isset( $data['consent'] ) && '1' === $data['consent'] ) $data['consent'] = true;
    if ( ! is_array( $data ) ) return new WP_Error( 'invalid', __( 'Please check your message and try again.', 'formvoro' ), array( 'status' => 400 ) );
    if ( ! empty( $data['website'] ) ) return new WP_Error( 'invalid', __( 'Please check your message and try again.', 'formvoro' ), array( 'status' => 400 ) );
    foreach ( array( 'name', 'email', 'message' ) as $field ) {
        if ( ! isset( $data[$field] ) || ! is_string( $data[$field] ) ) return new WP_Error( 'invalid', __( 'Please complete all required fields.', 'formvoro' ), array( 'status' => 400 ) );
    }
    if ( isset( $data['subject'] ) && ! is_string( $data['subject'] ) ) return new WP_Error( 'invalid', __( 'Please check the required fields and your email address.', 'formvoro' ), array( 'status' => 400 ) );
    $subject_required = true;
    foreach ( $schema as $field ) if ( 'subject' === $field['id'] ) { $subject_required = ! empty( $field['required'] ); break; }
    $name = sanitize_text_field( $data['name'] );
    $email = sanitize_email( $data['email'] );
    $subject = sanitize_text_field( $data['subject'] ?? '' );
    $message = sanitize_textarea_field( $data['message'] );
    if ( '' === $name || ! is_email( trim( $data['email'] ) ) || ! is_email( $email ) || ( $subject_required && '' === $subject ) || '' === $message || ! isset( $data['consent'] ) || true !== $data['consent'] || mb_strlen( $name ) > 150 || strlen( $email ) > 254 || mb_strlen( $subject ) > 200 || mb_strlen( $message ) > 10000 ) {
        return new WP_Error( 'invalid', __( 'Please check the required fields and your email address.', 'formvoro' ), array( 'status' => 400 ) );
    }
    $extra = array(); $attachment_required = false; $attachment_enabled = false;
    foreach ( $schema as $field ) {
        $id = $field['id']; $type = $field['type'];
        if ( 'attachment' === $id ) { $attachment_required = $field['required']; $attachment_enabled = true; continue; }
        if ( in_array( $id, array( 'name', 'email', 'subject', 'message', 'consent' ), true ) ) continue;
        // Hidden values are public and fixed in the form configuration, never trusted from a visitor's request.
        if ( 'hidden' === $type ) {
            $value = $field['default_value'] ?? '';
            if ( '' !== $value ) $extra[] = array( 'label' => $field['label'], 'value' => $value );
            continue;
        }
        if ( isset( $field['condition'] ) ) {
            $parent = $field['condition']['field'];
            if ( ! isset( $data[$parent] ) || ! is_string( $data[$parent] ) || $data[$parent] !== $field['condition']['equals'] ) continue;
        }
        $raw = isset( $data[$id] ) ? $data[$id] : '';
        $custom_error = isset( $field['custom_error'] ) && is_string( $field['custom_error'] ) ? $field['custom_error'] : '';
        if ( 'checkbox' === $type ) {
            if ( '' === $raw ) $raw = array();
            if ( ! is_array( $raw ) ) return new WP_Error( 'invalid_field', $custom_error ?: __( 'Please check the form fields.', 'formvoro' ), array( 'status' => 400 ) );
            $values = array();
            foreach ( $raw as $choice ) {
                if ( ! is_string( $choice ) || ! in_array( $choice, $field['options'], true ) ) return new WP_Error( 'invalid_field', $custom_error ?: __( 'Please check your selected options.', 'formvoro' ), array( 'status' => 400 ) );
                $values[] = $choice;
            }
            $value = implode( ', ', array_unique( $values ) );
        } else {
            if ( ! is_string( $raw ) ) return new WP_Error( 'invalid_field', $custom_error ?: __( 'Please check the form fields.', 'formvoro' ), array( 'status' => 400 ) );
            $value = 'textarea' === $type ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
            if ( mb_strlen( $value ) > ( $field['max_length'] ?? 2000 ) ) return new WP_Error( 'invalid_field', $custom_error ?: __( 'A field is too long.', 'formvoro' ), array( 'status' => 400 ) );
            if ( '' !== $value && in_array( $type, array( 'select', 'radio' ), true ) && ! in_array( $value, $field['options'], true ) ) return new WP_Error( 'invalid_field', $custom_error ?: __( 'Please check your selected option.', 'formvoro' ), array( 'status' => 400 ) );
            if ( '' !== $value && 'email' === $type && ! is_email( $value ) ) return new WP_Error( 'invalid_field', $custom_error ?: __( 'Please check the email address.', 'formvoro' ), array( 'status' => 400 ) );
            if ( '' !== $value && 'url' === $type && ! wp_http_validate_url( $value ) ) return new WP_Error( 'invalid_field', $custom_error ?: __( 'Please enter a valid website URL.', 'formvoro' ), array( 'status' => 400 ) );
        }
        if ( $field['required'] && '' === $value ) return new WP_Error( 'invalid_field', $custom_error ?: __( 'Please complete all required fields.', 'formvoro' ), array( 'status' => 400 ) );
        if ( '' !== $value ) $extra[] = array( 'label' => $field['label'], 'value' => $value );
    }
    foreach ( $extra as $entry ) $message .= "\n\n" . $entry['label'] . ': ' . $entry['value'];
    $blocked_emails = preg_split( '/\R/u', (string) showne_contact_option( 'showne_contact_blocked_emails', '' ) );
    foreach ( $blocked_emails as $blocked ) {
        $blocked = sanitize_email( trim( $blocked ) );
        if ( $blocked && strtolower( $blocked ) === strtolower( $email ) ) return new WP_Error( 'blocked', __( 'This submission cannot be accepted.', 'formvoro' ), array( 'status' => 403 ) );
    }
    $blocked_terms = preg_split( '/\R/u', (string) showne_contact_option( 'showne_contact_blocked_terms', '' ) );
    if ( false === $blocked_terms ) return new WP_Error( 'invalid', __( 'Please check your message and try again.', 'formvoro' ), array( 'status' => 400 ) );
    foreach ( $blocked_terms as $term ) {
        $term = trim( $term );
        if ( '' === $term ) continue;
        // Literal Unicode matching works even when the optional mbstring extension is missing.
        $match = preg_match( '~' . preg_quote( $term, '~' ) . '~iu', $subject . "\n" . $message );
        if ( false === $match ) return new WP_Error( 'invalid', __( 'Please check your message and try again.', 'formvoro' ), array( 'status' => 400 ) );
        if ( 1 === $match ) return new WP_Error( 'blocked', __( 'This submission cannot be accepted.', 'formvoro' ), array( 'status' => 403 ) );
    }
    $files = $request->get_file_params();
    if ( ! $attachment_enabled && isset( $files['attachment'] ) && isset( $files['attachment']['error'] ) && UPLOAD_ERR_NO_FILE !== $files['attachment']['error'] ) return new WP_Error( 'attachment_disabled', __( 'Attachments are not enabled.', 'formvoro' ), array( 'status' => 400 ) );
    $attachment = $attachment_enabled && isset( $files['attachment'] ) ? showne_contact_validate_attachment( $files['attachment'] ) : null;
    if ( is_wp_error( $attachment ) ) return $attachment;
    if ( $attachment_required && ! $attachment ) return new WP_Error( 'attachment_required', __( 'Please add the required attachment.', 'formvoro' ), array( 'status' => 400 ) );
    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
    $rate_key = 'showne_contact_' . hash_hmac( 'sha256', $ip . '|' . strtolower( $email ), wp_salt( 'nonce' ) );
    $duplicate_key = 'showne_dup_' . hash_hmac( 'sha256', (string) $form_id . "\n" . strtolower( $email ) . "\n" . $subject . "\n" . $message, wp_salt( 'nonce' ) );
    $locks = array();
    try {
        foreach ( array( $rate_key, $duplicate_key ) as $key ) {
            $lock = showne_contact_acquire_submission_lock( $key );
            if ( is_wp_error( $lock ) ) return $lock;
            $locks[] = $lock;
        }
        foreach ( $locks as $lock ) {
            if ( ! showne_contact_owns_submission_lock( $lock ) ) return new WP_Error( 'submission_unavailable', __( 'Your message could not be processed. Please try again or email us directly.', 'formvoro' ), array( 'status' => 503 ) );
        }
        if ( get_transient( $rate_key ) ) return new WP_Error( 'rate_limit', __( 'Please wait a moment before sending another message.', 'formvoro' ), array( 'status' => 429 ) );
        if ( get_transient( $duplicate_key ) ) return new WP_Error( 'duplicate', __( 'This message was already submitted recently.', 'formvoro' ), array( 'status' => 409 ) );
        if ( ! set_transient( $rate_key, 1, MINUTE_IN_SECONDS ) ) return new WP_Error( 'submission_unavailable', __( 'Your message could not be processed. Please try again or email us directly.', 'formvoro' ), array( 'status' => 503 ) );
        $id = wp_insert_post( wp_slash( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'post_title' => '' === $subject ? __( 'No subject', 'formvoro' ) : $subject, 'post_content' => $message ) ), true );
        if ( is_wp_error( $id ) || ! $id ) {
            delete_transient( $rate_key );
            return new WP_Error( 'save_failed', __( 'Your message could not be saved. Please email us directly.', 'formvoro' ), array( 'status' => 500 ) );
        }
        if ( $attachment && ! add_post_meta( $id, '_showne_contact_attachment', $attachment, true ) ) {
            showne_contact_discard_incomplete( $id, $rate_key );
            return new WP_Error( 'attachment_save_failed', __( 'The attachment could not be saved. Please try again.', 'formvoro' ), array( 'status' => 500 ) );
        }
        if ( $form_id && ! add_post_meta( $id, '_formvoro_form_id', absint( $form_id ), true ) ) {
            showne_contact_discard_incomplete( $id, $rate_key );
            return new WP_Error( 'save_failed', __( 'Your message could not be saved. Please try again.', 'formvoro' ), array( 'status' => 500 ) );
        }
        if ( ! add_post_meta( $id, '_showne_contact_name', wp_slash( $name ), true ) || ! add_post_meta( $id, '_showne_contact_email', $email, true ) ) {
            showne_contact_discard_incomplete( $id, $rate_key );
            return new WP_Error( 'save_failed', __( 'Your message could not be saved. Please try again.', 'formvoro' ), array( 'status' => 500 ) );
        }
        if ( ! set_transient( $duplicate_key, 1, 10 * MINUTE_IN_SECONDS ) ) {
            showne_contact_discard_incomplete( $id, $rate_key );
            return new WP_Error( 'save_failed', __( 'Your message could not be saved. Please email us directly.', 'formvoro' ), array( 'status' => 500 ) );
        }
        $form_name = $form_id ? get_the_title( $form_id ) : 'Contact';
        $sent = showne_contact_notify( $id, $name, $email, $subject, $message, true, $form_name );
        return rest_ensure_response( array( 'saved' => true, 'email_sent' => 'yes' === $sent, 'notification' => $sent ) );
    } finally {
        foreach ( array_reverse( $locks ) as $lock ) showne_contact_release_submission_lock( $lock );
    }
}
add_action( 'add_meta_boxes_showne_message', function () {
    add_meta_box( 'showne_message_details', __( 'Sender and delivery', 'formvoro' ), function ( $post ) {
        $name = get_post_meta( $post->ID, '_showne_contact_name', true );
        $email = get_post_meta( $post->ID, '_showne_contact_email', true );
        $sent = get_post_meta( $post->ID, '_showne_contact_mail_sent', true );
        echo '<p><strong>' . esc_html__( 'Name:', 'formvoro' ) . '</strong> ' . esc_html( $name ) . '</p><p><strong>' . esc_html__( 'Email:', 'formvoro' ) . '</strong> <a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a></p>';
        if ( is_email( $email ) ) echo '<p><button type="button" class="button formvoro-copy-email" data-formvoro-copy="' . esc_attr( $email ) . '">' . esc_html__( 'Copy email', 'formvoro' ) . '</button> <span class="formvoro-copy-email-status" role="status" aria-live="polite"></span></p>';
        echo '<p><strong>' . esc_html__( 'Mail accepted by WordPress:', 'formvoro' ) . '</strong> ' . esc_html( 'yes' === $sent ? __( 'Yes', 'formvoro' ) : __( 'No', 'formvoro' ) ) . '</p>';
    }, 'showne_message', 'side' );
} );

require_once __DIR__ . '/privacy.php';
require_once __DIR__ . '/retention.php';
require_once __DIR__ . '/forms.php';
if ( is_admin() ) { require_once __DIR__ . '/admin.php'; require_once __DIR__ . '/export.php'; require_once __DIR__ . '/builder-admin.php'; require_once __DIR__ . '/settings-transfer.php'; }
}
