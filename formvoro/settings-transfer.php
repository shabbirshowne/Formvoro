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
    showne_contact_tutorial();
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

/** Self-contained help for administrators, including sites without GitHub access. */
function showne_contact_tutorial() {
    $lessons = array(
        array(
            __( 'Choose the right form', 'formvoro' ),
            __( 'Already have a contact page using the Formvoro API? Edit its fields in Form builder. For a new WordPress page, open Forms and add a form. Give it a clear name such as Workshop inquiry. Save a draft while you work.', 'formvoro' ),
            __( 'Changing the Contact page path in Settings only changes the dashboard shortcut. It does not create a page or install a form.', 'formvoro' ),
        ),
        array(
            __( 'Edit fields and preview the result', 'formvoro' ),
            __( 'The label is the question visitors see. Use a placeholder for an example and a description for instructions. Required blocks empty answers. Name, email, message and consent must stay required. You can make Subject optional.', 'formvoro' ),
            __( 'Use Add field for extra questions. Choose half width for two short questions or full width for a message. Move up and Move down change the order. Preview each screen size, then save. Preview never sends mail.', 'formvoro' ),
        ),
        array(
            __( 'Show a follow-up question', 'formvoro' ),
            __( 'Add a dropdown called Topic. Enter Workshop and Other on separate lines. Add a short text field below it called Workshop name. In its visibility rule choose Topic and the Workshop option. Save and test both choices.', 'formvoro' ),
            __( 'Radio buttons and dropdowns allow one choice. Checkboxes allow several. Defaults preselect answers. Clear obsolete defaults before removing choices. Hidden values are public, so never store secrets there.', 'formvoro' ),
        ),
        array(
            __( 'Publish and test on a page', 'formvoro' ),
            __( 'Publish your additional form. In Forms, copy its shortcode. Add a Shortcode block to a WordPress page, paste the code and update the page. Test while signed out with an address you control.', 'formvoro' ),
            __( 'Check Submissions for the saved message. Disable a form to pause new entries without removing past messages. Duplicate creates a separate draft with its own ID.', 'formvoro' ),
        ),
        array(
            __( 'Set up email and confirmations', 'formvoro' ),
            __( 'In Settings, set Notification email to your team inbox and enable administrator notifications. Use {subject} in the subject line and {message} in the body. Save changes before sending a test email.', 'formvoro' ),
            __( 'Automatic confirmation sends a separate email to the visitor. Use a sender authorized by your mail provider. On-screen confirmation changes the success text only. Verify both inboxes after a real test submission.', 'formvoro' ),
        ),
        array(
            __( 'Read messages and download files', 'formvoro' ),
            __( 'Open Submissions, filter by form or date and select a subject. Read the message and download trusted attachments from the message panel. One PDF, PNG or JPEG up to 1 MB is supported. Files stay in WordPress and are not attached to notifications.', 'formvoro' ),
            __( 'Star important messages, assign a category and save private notes. Reply by email opens your mail app. Set Replied manually after sending. Archive keeps a record. Permanent deletion removes the stored attachment too.', 'formvoro' ),
        ),
        array(
            __( 'Control spam and retention', 'formvoro' ),
            __( 'Enter one blocked email or phrase per line in Settings. Matching messages are rejected before storage. Avoid common words that could block genuine inquiries.', 'formvoro' ),
            __( 'Retention is off by default. Enabling it and confirming a period of 30 to 3650 days schedules older messages to move to Trash. Check your backup first. Turning retention off does not restore trashed messages.', 'formvoro' ),
        ),
        array(
            __( 'Export messages or transfer a form', 'formvoro' ),
            __( 'On Dashboard choose dates, status, form and CSV for spreadsheets or JSON for software. Download export contains message records. Keep it private. It cannot restore the database.', 'formvoro' ),
            __( 'Export form in Forms copies one form. Import a form below creates a disabled draft. Import configuration replaces main fields and notification settings. Download the current configuration before replacing it. Never upload an inbox export here.', 'formvoro' ),
        ),
        array(
            __( 'Understand counts and troubleshoot delivery', 'formvoro' ),
            __( 'Analytics counts saved messages using your site timezone. Notification failures indicate a mail handoff problem. If a submission is present but mail is missing, check the recipient, spam folder and mail provider before retrying.', 'formvoro' ),
            __( 'Diagnostics shows system versions and configuration. Download the report and review it before sharing. If saving fails, check the database and cache. Look for an existing message before submitting again.', 'formvoro' ),
        ),
    );
    ?>
    <section class="showne-contact-panel fv-tutorial" id="fv-tutorial" aria-labelledby="fv-guide-heading">
        <h2 id="fv-guide-heading"><?php esc_html_e( 'Formvoro tutorial', 'formvoro' ); ?></h2>
        <p><?php esc_html_e( 'Start with your first form or open a topic for help. Reading a lesson changes no settings.', 'formvoro' ); ?></p>
        <?php foreach ( $lessons as $index => $lesson ) : ?>
            <details>
                <summary><span aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span><?php echo esc_html( $lesson[0] ); ?></summary>
                <p><?php echo esc_html( $lesson[1] ); ?></p>
                <p><?php echo esc_html( $lesson[2] ); ?></p>
            </details>
        <?php endforeach; ?>
    </section>
    <?php
}
