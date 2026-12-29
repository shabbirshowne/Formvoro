<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/** Allow hosting-specific cache adapters without coupling the plugin to a database implementation. */
function showne_contact_option( $key, $default ) {
    // The hook uses the Formvoro product prefix rather than the retained legacy filename prefix.
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
    return apply_filters( 'formvoro_option_value', get_option( $key, $default ), $key, $default );
}
function showne_contact_success_message() {
    $default = __( 'Your message has been received. Thank you!', 'formvoro' );
    $value = showne_contact_option( 'showne_contact_success_message', $default );
    if ( ! is_string( $value ) ) return $default;
    $value = sanitize_text_field( $value );
    return '' === $value ? $default : mb_substr( $value, 0, 300 );
}
/** Use the configured public button label, falling back safely for older installs. */
function showne_contact_submit_label() {
    $default = __( 'Send message', 'formvoro' );
    $value = showne_contact_option( 'showne_contact_submit_label', $default );
    if ( ! is_string( $value ) ) return $default;
    $value = sanitize_text_field( $value );
    return '' === $value ? $default : mb_substr( $value, 0, 80 );
}
/** Apply related options and attempt to restore prior values if a write fails. */
function showne_contact_update_options( $values ) {
    $before = array(); $written = array();
    foreach ( $values as $key => $value ) $before[$key] = showne_contact_option( $key, null );
    foreach ( $values as $key => $value ) {
        foreach ( array( $key, 'alloptions', 'notoptions' ) as $cache_key ) wp_cache_delete( $cache_key, 'options' );
        update_option( $key, $value, false );
        $written[] = $key;
        if ( (string) maybe_serialize( showne_contact_option( $key, null ) ) !== (string) maybe_serialize( $value ) ) {
            foreach ( array_reverse( $written ) as $restore_key ) {
                foreach ( array( $restore_key, 'alloptions', 'notoptions' ) as $cache_key ) wp_cache_delete( $cache_key, 'options' );
                if ( null === $before[$restore_key] ) delete_option( $restore_key ); else update_option( $restore_key, $before[$restore_key], false );
            }
            return false;
        }
    }
    return true;
}
function showne_contact_expand( $template, $fields ) {
    $replacements = array();
    foreach ( $fields as $key => $value ) $replacements[ '{' . $key . '}' ] = (string) $value;
    return strtr( $template, $replacements );
}
/** Record handoff outcomes without storing mail credentials or message content. */
function showne_contact_log_notification( $id, $type, $result ) {
    $history = get_post_meta( $id, '_showne_contact_notification_history', true );
    if ( ! is_array( $history ) ) $history = array();
    $history[] = array( 'type' => $type, 'result' => $result, 'time' => current_time( 'mysql' ) );
    update_post_meta( $id, '_showne_contact_notification_history', array_slice( $history, -50 ) );
}
function showne_contact_notify( $id, $name, $email, $subject, $message, $send_confirmation = true, $form_name = 'Contact' ) {
    $fields = array( 'name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message, 'submission_id' => $id, 'submission_date' => get_the_date( '', $id ), 'form_name' => $form_name, 'website_name' => get_bloginfo( 'name' ), 'website_url' => home_url( '/' ) );
    $recipient = showne_contact_option( 'showne_contact_recipient', get_option( 'admin_email' ) );
    if ( ! is_email( $recipient ) ) $recipient = get_option( 'admin_email' );
    $enabled = '1' === showne_contact_option( 'showne_contact_notify_enabled', '1' );
    $result = 'disabled';
    if ( $enabled ) {
        $subject_template = showne_contact_option( 'showne_contact_notify_subject', '[Website contact] {subject}' );
        $body_template = showne_contact_option( 'showne_contact_notify_body', "Name: {name}\nEmail: {email}\nSubject: {subject}\n\n{message}" );
        $mail_subject = sanitize_text_field( showne_contact_expand( $subject_template, $fields ) );
        $body = showne_contact_expand( $body_template, $fields );
        $result = wp_mail( $recipient, $mail_subject, $body, array( 'Reply-To: ' . $email ) ) ? 'yes' : 'no';
    }
    update_post_meta( $id, '_showne_contact_mail_sent', $result );
    update_post_meta( $id, '_showne_contact_mail_time', current_time( 'mysql' ) );
    showne_contact_log_notification( $id, 'administrator', $result );
    if ( $send_confirmation && '1' === showne_contact_option( 'showne_contact_autoreply_enabled', '0' ) ) {
        $reply_subject = sanitize_text_field( showne_contact_expand( showne_contact_option( 'showne_contact_autoreply_subject', 'Thanks for your message' ), $fields ) );
        $reply_body = showne_contact_expand( showne_contact_option( 'showne_contact_autoreply_body', "Hello {name},\n\nThank you for getting in touch." ), $fields );
        $from = showne_contact_option( 'showne_contact_autoreply_from', '' );
        $from_name = showne_contact_option( 'showne_contact_autoreply_from_name', '' );
        $from_name = is_string( $from_name ) ? str_replace( array( '<', '>' ), '', sanitize_text_field( $from_name ) ) : '';
        $from_name = mb_substr( trim( $from_name ), 0, 100 );
        $headers = array();
        if ( is_string( $from ) && is_email( $from ) && sanitize_email( $from ) === $from ) $headers[] = 'From: ' . ( '' === $from_name ? $from : $from_name . ' <' . $from . '>' );
        $auto = wp_mail( $email, $reply_subject, $reply_body, $headers ) ? 'yes' : 'no';
        update_post_meta( $id, '_showne_contact_autoreply_sent', $auto );
        showne_contact_log_notification( $id, 'confirmation', $auto );
    }
    return $result;
}
