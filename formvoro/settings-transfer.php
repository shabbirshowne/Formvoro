<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/** Settings exports intentionally omit retention and blocklists. */
function showne_contact_transfer_defaults() {
    return array(
        'recipient' => get_option( 'admin_email' ),
        'notify_enabled' => '1',
        'notify_subject' => '[Website contact] {subject}',
        'notify_body' => "Name: {name}\nEmail: {email}\nSubject: {subject}\n\n{message}",
        'autoreply_enabled' => '0',
        'autoreply_from' => '',
        'autoreply_from_name' => '',
        'autoreply_subject' => 'Thanks for your message',
        'autoreply_body' => "Hello {name},\n\nThank you for getting in touch.",
        'success_message' => 'Your message has been received. Thank you!',
        'submit_label' => 'Send message',
    );
}
function showne_contact_transfer_validate( $document ) {
    if ( ! is_array( $document ) || ! isset( $document['format'], $document['version'], $document['settings'], $document['schema'] ) || 'formvoro-settings' !== $document['format'] || 1 !== $document['version'] || ! is_array( $document['settings'] ) ) return new WP_Error( 'invalid_document', __( 'Invalid settings file.', 'formvoro' ) );
    $defaults = showne_contact_transfer_defaults(); $clean = array();
    foreach ( $defaults as $key => $default ) {
        // Older version-one backups do not contain this setting; leave the existing value unchanged.
        if ( in_array( $key, array( 'success_message', 'autoreply_from', 'autoreply_from_name', 'submit_label' ), true ) && ! array_key_exists( $key, $document['settings'] ) ) continue;
        if ( ! array_key_exists( $key, $document['settings'] ) || ! is_string( $document['settings'][$key] ) ) return new WP_Error( 'invalid_setting', __( 'A setting is missing or invalid.', 'formvoro' ) );
        $value = $document['settings'][$key];
        if ( in_array( $key, array( 'notify_enabled', 'autoreply_enabled' ), true ) ) {
            if ( ! in_array( $value, array( '0', '1' ), true ) ) return new WP_Error( 'invalid_setting', __( 'A notification setting is invalid.', 'formvoro' ) );
        } elseif ( 'autoreply_from_name' === $key ) {
            $value = trim( str_replace( array( '<', '>' ), '', sanitize_text_field( $value ) ) );
            if ( mb_strlen( $value ) > 100 ) return new WP_Error( 'invalid_setting', __( 'The automatic reply sender name is too long.', 'formvoro' ) );
        } elseif ( 'autoreply_from' === $key ) {
            $value = trim( $value );
            if ( '' !== $value && ( ! is_email( $value ) || sanitize_email( $value ) !== $value ) ) return new WP_Error( 'invalid_setting', __( 'The automatic reply sender email is invalid.', 'formvoro' ) );
        } elseif ( 'recipient' === $key ) {
            $value = sanitize_email( $value );
            if ( ! is_email( $value ) ) return new WP_Error( 'invalid_setting', __( 'The notification email is invalid.', 'formvoro' ) );
        } elseif ( 'submit_label' === $key ) {
            $value = sanitize_text_field( $value );
            if ( '' === $value || mb_strlen( $value ) > 80 ) return new WP_Error( 'invalid_setting', __( 'The button label is invalid.', 'formvoro' ) );
        } elseif ( 'success_message' === $key ) {
            $value = sanitize_text_field( $value );
            if ( '' === $value || mb_strlen( $value ) > 300 ) return new WP_Error( 'invalid_setting', __( 'The confirmation message is invalid.', 'formvoro' ) );
        } elseif ( in_array( $key, array( 'notify_subject', 'autoreply_subject' ), true ) ) {
            $value = sanitize_text_field( $value );
            if ( mb_strlen( $value ) > 200 ) return new WP_Error( 'invalid_setting', __( 'A notification subject is too long.', 'formvoro' ) );
        } else {
            $value = sanitize_textarea_field( $value );
            if ( mb_strlen( $value ) > 10000 ) return new WP_Error( 'invalid_setting', __( 'A notification message is too long.', 'formvoro' ) );
        }
        $clean[$key] = $value;
    }
    $schema = showne_contact_validate_config( $document['schema'] );
    if ( is_wp_error( $schema ) ) return $schema;
    return array( 'settings' => $clean, 'schema' => $schema );
}
add_action( 'admin_menu', function () {
    add_submenu_page( 'edit.php?post_type=showne_message', __( 'Formvoro tools', 'formvoro' ), __( 'Tools', 'formvoro' ), 'manage_options', 'showne-contact-tools', 'showne_contact_tools_page' );
} );
function showne_contact_tools_page() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    showne_contact_admin_header( 'tools' );
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $result = isset( $_GET['result'] ) && is_string( $_GET['result'] ) ? sanitize_key( wp_unslash( $_GET['result'] ) ) : '';
    if ( 'imported' === $result ) echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings imported. Review them before using the form.', 'formvoro' ) . '</p></div>';
    if ( 'invalid' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Import failed. Check the file format, values and confirmation.', 'formvoro' ) . '</p></div>';
    if ( 'write_failed' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'The import failed and restoration was attempted. Review all settings before using the form.', 'formvoro' ) . '</p></div>';
    echo '<div class="showne-contact-panel"><h2>' . esc_html__( 'Configuration backup', 'formvoro' ) . '</h2><p>' . esc_html__( 'Includes form fields and notification settings. It excludes submissions, attachments, blocklists and retention settings. Protect the exported file because it includes the notification address.', 'formvoro' ) . '</p>';
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'showne_contact_settings_export' );
    echo '<input type="hidden" name="action" value="showne_contact_settings_export"><button type="submit" class="button">' . esc_html__( 'Download configuration', 'formvoro' ) . '</button></form><hr>';
    echo '<h2>' . esc_html__( 'Import configuration', 'formvoro' ) . '</h2><p>' . esc_html__( 'Import replaces the current form fields and notification settings. Existing messages and retention settings are not changed.', 'formvoro' ) . '</p><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'showne_contact_settings_import' );
    echo '<input type="hidden" name="action" value="showne_contact_settings_import"><p><label for="showne-settings-file">' . esc_html__( 'Configuration JSON (maximum 128 KB)', 'formvoro' ) . '</label><br><input id="showne-settings-file" type="file" name="settings_file" accept="application/json,.json" required></p><p><label><input type="checkbox" name="confirm_replace" value="1" required> ' . esc_html__( 'I understand that the current form and notification configuration will be replaced.', 'formvoro' ) . '</label></p><button class="button button-primary" type="submit">' . esc_html__( 'Import configuration', 'formvoro' ) . '</button></form><hr><h2>' . esc_html__( 'Import a form', 'formvoro' ) . '</h2><p>' . esc_html__( 'Creates a new disabled draft. Existing forms, settings and messages stay unchanged.', 'formvoro' ) . '</p><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'formvoro_import_form' );
    echo '<input type="hidden" name="action" value="formvoro_import_form"><p><label for="formvoro-import-file">' . esc_html__( 'Form JSON (maximum 128 KB)', 'formvoro' ) . '</label><br><input id="formvoro-import-file" type="file" name="form_file" accept="application/json,.json" required></p><button class="button" type="submit">' . esc_html__( 'Import form as draft', 'formvoro' ) . '</button></form></div></div>';
}
add_action( 'admin_post_showne_contact_settings_export', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'showne_contact_settings_export' );
    $settings = array();
    foreach ( showne_contact_transfer_defaults() as $key => $default ) $settings[$key] = (string) showne_contact_option( 'showne_contact_' . $key, $default );
    $document = array( 'format' => 'formvoro-settings', 'version' => 1, 'settings' => $settings, 'schema' => showne_contact_get_schema() );
    nocache_headers(); header( 'Content-Type: application/json; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="formvoro-configuration-' . gmdate( 'Y-m-d' ) . '.json"' );
    // JSON is a download, not HTML; escaping it as HTML would corrupt the backup.
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo wp_json_encode( $document, JSON_PRETTY_PRINT ); exit;
} );
add_action( 'admin_post_showne_contact_settings_import', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'showne_contact_settings_import' );
    $redirect = admin_url( 'edit.php?post_type=showne_message&page=showne-contact-tools&result=' );
    // Verify the upload status, actual temporary upload and bounded size before reading it below.
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $file = isset( $_FILES['settings_file'] ) && is_array( $_FILES['settings_file'] ) ? $_FILES['settings_file'] : array();
    if ( empty( $_POST['confirm_replace'] ) || ! isset( $file['error'], $file['tmp_name'], $file['size'] ) || UPLOAD_ERR_OK !== $file['error'] || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) || (int) $file['size'] < 1 || (int) $file['size'] > 131072 ) { wp_safe_redirect( $redirect . 'invalid' ); exit; }
    $raw = file_get_contents( $file['tmp_name'], false, null, 0, 131073 );
    if ( false === $raw || strlen( $raw ) !== (int) $file['size'] || strlen( $raw ) > 131072 ) { wp_safe_redirect( $redirect . 'invalid' ); exit; }
    $clean = showne_contact_transfer_validate( json_decode( $raw, true ) );
    if ( is_wp_error( $clean ) ) { wp_safe_redirect( $redirect . 'invalid' ); exit; }
    $values = array();
    foreach ( $clean['settings'] as $key => $value ) $values['showne_contact_' . $key] = $value;
    $values['showne_contact_form_schema'] = $clean['schema'];
    if ( ! showne_contact_update_options( $values ) ) { wp_safe_redirect( $redirect . 'write_failed' ); exit; }
    wp_safe_redirect( $redirect . 'imported' ); exit;
} );
