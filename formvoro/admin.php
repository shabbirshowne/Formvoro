<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/** Validate a local contact page path without allowing external redirects. */
function showne_contact_validate_page_path( $path ) {
    if ( ! is_string( $path ) || strlen( $path ) > 512 || ! preg_match( '~^/(?!/)~', $path ) || preg_match( '~[\\\\\x00-\x20\x7f]|%(?:0[0-9a-f]|1[0-9a-f]|7f|5c)~i', $path ) ) return false;
    $parts = wp_parse_url( $path );
    if ( false === $parts || isset( $parts['scheme'] ) || isset( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) return false;
    return $path;
}
add_action( 'admin_menu', function () {
    add_submenu_page( 'edit.php?post_type=showne_message', __( 'Formvoro – Dashboard', 'formvoro' ), __( 'Dashboard', 'formvoro' ), 'manage_options', 'showne-contact-overview', 'showne_contact_overview' );
    add_submenu_page( 'edit.php?post_type=showne_message', __( 'Formvoro – Settings', 'formvoro' ), __( 'Settings', 'formvoro' ), 'manage_options', 'showne-contact-settings', 'showne_contact_settings_page' );
} );
add_action( 'admin_menu', function () {
    global $submenu;
    $parent = 'edit.php?post_type=showne_message';
    if ( ! isset( $submenu[$parent] ) ) return;
    $rank = array( 'showne-contact-overview' => 0, 'edit.php?post_type=formvoro_form' => 10, $parent => 20, 'showne-contact-builder' => 30, 'showne-contact-analytics' => 40, 'showne-contact-diagnostics' => 50, 'showne-contact-settings' => 90, 'showne-contact-tools' => 100 );
    $ordered = array(); $position = 0;
    foreach ( $submenu[$parent] as $item ) {
        if ( isset( $item[2] ) && $parent === $item[2] ) $item[0] = __( 'Submissions', 'formvoro' );
        if ( isset( $item[2] ) && 'edit.php?post_type=formvoro_form' === $item[2] ) $item[0] = __( 'Forms', 'formvoro' );
        $ordered[] = array( 'rank' => isset( $item[2], $rank[$item[2]] ) ? $rank[$item[2]] : 80, 'position' => $position++, 'item' => $item );
    }
    usort( $ordered, function ( $a, $b ) { return $a['rank'] === $b['rank'] ? $a['position'] <=> $b['position'] : $a['rank'] <=> $b['rank']; } );
    $submenu[$parent] = array_column( $ordered, 'item' );
}, 100 );
add_action( 'admin_post_showne_contact_settings', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'showne_contact_settings' );
    $value = isset( $_POST['recipient'] ) && is_string( $_POST['recipient'] ) ? sanitize_email( wp_unslash( $_POST['recipient'] ) ) : '';
    if ( ! is_email( $value ) ) { wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings&result=invalid' ) ); exit; }
    $old_retention = showne_contact_retention_days();
    $retention = isset( $_POST['retention_enabled'] ) && isset( $_POST['retention_days'] ) ? absint( $_POST['retention_days'] ) : 0;
    if ( $retention && ( ( defined( 'EMPTY_TRASH_DAYS' ) && EMPTY_TRASH_DAYS <= 0 ) || $retention < 30 || $retention > 3650 || ( ( ! $old_retention || $retention < $old_retention ) && empty( $_POST['retention_confirm'] ) ) ) ) {
        wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings&result=retention_invalid' ) ); exit;
    }
    $values = array(
        'showne_contact_retention_days' => $retention,
        'showne_contact_recipient' => $value,
        'showne_contact_notify_enabled' => isset( $_POST['notify_enabled'] ) ? '1' : '0',
        'showne_contact_autoreply_enabled' => isset( $_POST['autoreply_enabled'] ) ? '1' : '0',
    );
    if ( isset( $_POST['autoreply_from'] ) ) {
        // Compare the original address to its sanitized form below so injected headers are rejected rather than silently altered.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $from = is_string( $_POST['autoreply_from'] ) ? trim( wp_unslash( $_POST['autoreply_from'] ) ) : false;
        if ( false === $from || ( '' !== $from && ( ! is_email( $from ) || sanitize_email( $from ) !== $from ) ) ) { wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings&result=sender_invalid' ) ); exit; }
        $values['showne_contact_autoreply_from'] = $from;
    }
    if ( isset( $_POST['autoreply_from_name'] ) ) {
        $from_name = is_string( $_POST['autoreply_from_name'] ) ? trim( str_replace( array( '<', '>' ), '', sanitize_text_field( wp_unslash( $_POST['autoreply_from_name'] ) ) ) ) : '';
        if ( mb_strlen( $from_name ) > 100 ) { wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings&result=sender_name_invalid' ) ); exit; }
        $values['showne_contact_autoreply_from_name'] = $from_name;
    }
    if ( isset( $_POST['contact_path'] ) ) {
        $path = is_string( $_POST['contact_path'] ) ? showne_contact_validate_page_path( sanitize_text_field( wp_unslash( $_POST['contact_path'] ) ) ) : false;
        if ( false === $path ) { wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings&result=contact_path_invalid' ) ); exit; }
        $values['showne_contact_page_path'] = $path;
    }
    if ( isset( $_POST['success_message'] ) ) {
        $message = is_string( $_POST['success_message'] ) ? sanitize_text_field( wp_unslash( $_POST['success_message'] ) ) : '';
        if ( '' === $message || mb_strlen( $message ) > 300 ) { wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings&result=confirmation_invalid' ) ); exit; }
        $values['showne_contact_success_message'] = $message;
    }
    if ( isset( $_POST['submit_label'] ) ) {
        $label = is_string( $_POST['submit_label'] ) ? sanitize_text_field( wp_unslash( $_POST['submit_label'] ) ) : '';
        if ( '' === $label || mb_strlen( $label ) > 80 ) { wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings&result=submit_label_invalid' ) ); exit; }
        $values['showne_contact_submit_label'] = $label;
    }
    foreach ( array( 'notify_subject', 'autoreply_subject' ) as $field ) {
        $text = isset( $_POST[$field] ) && is_string( $_POST[$field] ) ? sanitize_text_field( wp_unslash( $_POST[$field] ) ) : '';
        $values['showne_contact_' . $field] = mb_substr( $text, 0, 200 );
    }
    foreach ( array( 'notify_body', 'autoreply_body' ) as $field ) {
        $text = isset( $_POST[$field] ) && is_string( $_POST[$field] ) ? sanitize_textarea_field( wp_unslash( $_POST[$field] ) ) : '';
        $values['showne_contact_' . $field] = mb_substr( $text, 0, 10000 );
    }
    foreach ( array( 'blocked_emails', 'blocked_terms' ) as $field ) {
        $text = isset( $_POST[$field] ) && is_string( $_POST[$field] ) ? sanitize_textarea_field( wp_unslash( $_POST[$field] ) ) : '';
        $values['showne_contact_' . $field] = mb_substr( $text, 0, 5000 );
    }
    if ( ! showne_contact_update_options( $values ) ) {
        wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings&result=write_failed' ) ); exit;
    }
    if ( ! $retention ) wp_clear_scheduled_hook( 'showne_contact_retention' );
    wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings&result=saved' ) ); exit;
} );
function showne_contact_admin_header( $current ) {
    echo '<div class="wrap showne-contact-admin"><h1 class="formvoro-brand"><img src="' . esc_url( plugins_url( 'assets/formvoro-logo-transparent.png', FORMVORO_PLUGIN_FILE ) ) . '" alt="" width="40" height="40"><span>Formvoro</span></h1><p>' . esc_html__( 'Manage messages received through your contact page.', 'formvoro' ) . '</p><nav class="nav-tab-wrapper" aria-label="Formvoro navigation">';
    foreach ( array( 'overview' => array( __( 'Dashboard', 'formvoro' ), 'edit.php?post_type=showne_message&page=showne-contact-overview' ), 'forms' => array( __( 'Forms', 'formvoro' ), 'edit.php?post_type=formvoro_form' ), 'messages' => array( __( 'Submissions', 'formvoro' ), 'edit.php?post_type=showne_message' ), 'builder' => array( __( 'Form builder', 'formvoro' ), 'edit.php?post_type=showne_message&page=showne-contact-builder' ), 'analytics' => array( __( 'Analytics', 'formvoro' ), 'edit.php?post_type=showne_message&page=showne-contact-analytics' ), 'diagnostics' => array( __( 'Diagnostics', 'formvoro' ), 'edit.php?post_type=showne_message&page=showne-contact-diagnostics' ), 'settings' => array( __( 'Settings', 'formvoro' ), 'edit.php?post_type=showne_message&page=showne-contact-settings' ), 'tools' => array( __( 'Tools', 'formvoro' ), 'edit.php?post_type=showne_message&page=showne-contact-tools' ) ) as $key => $tab ) {
        echo '<a class="nav-tab ' . ( $key === $current ? 'nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( $tab[1] ) ) . '">' . esc_html( $tab[0] ) . '</a>';
    }
    echo '</nav>';
}
/** Count unread messages using the posts type/status index and indexed metadata lookups. */
function showne_contact_unread_count() {
    global $wpdb;
    // Live inbox counts must reflect updates immediately; the site may have stale object-cache entries.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $count = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->posts} p WHERE p.post_type = %s AND p.post_status = %s AND (EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = %s AND m.meta_value = %s) OR NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} n WHERE n.post_id = p.ID AND n.meta_key = %s))",
        'showne_message', 'private', '_showne_status', 'new', '_showne_status'
    ) );
    return null === $count ? null : (int) $count;
}
function showne_contact_overview() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ) );
    $counts = wp_count_posts( 'showne_message' );
    $total = isset( $counts->private ) ? (int) $counts->private : 0;
    $recent = get_posts( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'posts_per_page' => 8, 'orderby' => 'date', 'order' => 'DESC' ) );
    $today = new WP_Query( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'date_query' => array( array( 'after' => current_time( 'Y-m-d' ) . ' 00:00:00', 'inclusive' => true ) ), 'posts_per_page' => 1, 'fields' => 'ids' ) );
    $unread = showne_contact_unread_count();
    showne_contact_admin_header( 'overview' );
    echo '<div class="showne-contact-summary"><div><span>' . esc_html__( 'New messages', 'formvoro' ) . '</span><strong>' . esc_html( null === $unread ? 'Unavailable' : $unread ) . '</strong></div><div><span>' . esc_html__( 'Received today', 'formvoro' ) . '</span><strong>' . esc_html( $today->found_posts ) . '</strong></div><div><span>' . esc_html__( 'Saved messages', 'formvoro' ) . '</span><strong>' . esc_html( $total ) . '</strong></div><div><span>' . esc_html__( 'Notification recipient', 'formvoro' ) . '</span><strong>' . esc_html( showne_contact_option( 'showne_contact_recipient', get_option( 'admin_email' ) ) ) . '</strong></div></div>';
    echo '<div class="showne-contact-panel"><h2>' . esc_html__( 'Recent messages', 'formvoro' ) . '</h2>';
    if ( ! $recent ) echo '<p>' . esc_html__( 'No messages yet. New submissions will appear here.', 'formvoro' ) . '</p>';
    else { echo '<ul class="showne-contact-recent">'; foreach ( $recent as $post ) { echo '<li><a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '"><strong>' . esc_html( get_the_title( $post ) ) . '</strong><span>' . esc_html( get_post_meta( $post->ID, '_showne_contact_name', true ) ) . ' · ' . esc_html( get_the_date( '', $post ) ) . '</span></a></li>'; } echo '</ul>'; }
    showne_contact_export_form();
    $contact_path = showne_contact_validate_page_path( showne_contact_option( 'showne_contact_page_path', '/contact' ) );
    echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'edit.php?post_type=showne_message' ) ) . '">' . esc_html__( 'View all messages', 'formvoro' ) . '</a>';
    if ( false !== $contact_path ) echo ' <a class="button" href="' . esc_url( home_url( $contact_path ) ) . '">' . esc_html__( 'Open contact page', 'formvoro' ) . '</a>';
    echo '</p></div></div>';
}
function showne_contact_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ) );
    showne_contact_admin_header( 'settings' );
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $result = isset( $_GET['result'] ) && is_string( $_GET['result'] ) ? sanitize_key( wp_unslash( $_GET['result'] ) ) : '';
    if ( 'saved' === $result ) echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved.', 'formvoro' ) . '</p></div>';
    if ( 'invalid' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Please enter a valid email address.', 'formvoro' ) . '</p></div>';
    if ( 'sender_invalid' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Enter a valid automatic reply sender email, or leave it blank.', 'formvoro' ) . '</p></div>';
    if ( 'sender_name_invalid' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Enter a sender name of up to 100 characters.', 'formvoro' ) . '</p></div>';
    if ( 'contact_path_invalid' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Enter a local contact page path beginning with /.', 'formvoro' ) . '</p></div>';
    if ( 'confirmation_invalid' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Enter a confirmation message of up to 300 characters.', 'formvoro' ) . '</p></div>';
    if ( 'submit_label_invalid' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Enter a button label of up to 80 characters.', 'formvoro' ) . '</p></div>';
    if ( 'write_failed' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Saving failed and restoration was attempted. Review the settings.', 'formvoro' ) . '</p></div>';
    if ( 'retention_invalid' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Choose 30–3650 days, confirm the change and make sure WordPress Trash is enabled.', 'formvoro' ) . '</p></div>';
    if ( 'test_accepted' === $result ) echo '<div class="notice notice-success"><p>' . esc_html__( 'WordPress accepted the test email. Inbox delivery is not confirmed.', 'formvoro' ) . '</p></div>';
    if ( 'test_failed' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'WordPress could not send the test email.', 'formvoro' ) . '</p></div>';
    echo '<div class="showne-contact-panel formvoro-settings-panel"><form class="formvoro-settings" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><section class="formvoro-settings-section"><h2>' . esc_html__( 'Email notifications', 'formvoro' ) . '</h2><p class="formvoro-help">' . esc_html__( 'Messages are saved even if email fails. WordPress cannot confirm inbox delivery.', 'formvoro' ) . '</p>';
    wp_nonce_field( 'showne_contact_settings' );
    echo '<input type="hidden" name="action" value="showne_contact_settings"><label for="showne-recipient"><strong>' . esc_html__( 'Notification email', 'formvoro' ) . '</strong></label><p><input class="regular-text" type="email" required id="showne-recipient" name="recipient" value="' . esc_attr( showne_contact_option( 'showne_contact_recipient', get_option( 'admin_email' ) ) ) . '"></p>';
    echo '<p><label><input type="checkbox" name="notify_enabled" value="1" ' . checked( showne_contact_option( 'showne_contact_notify_enabled', '1' ), '1', false ) . '> ' . esc_html__( 'Enable administrator notifications', 'formvoro' ) . '</label></p>';
    echo '<p><label for="notify-subject">' . esc_html__( 'Subject', 'formvoro' ) . '</label><br><input class="large-text" id="notify-subject" name="notify_subject" maxlength="200" value="' . esc_attr( showne_contact_option( 'showne_contact_notify_subject', '[Website contact] {subject}' ) ) . '"></p>';
    echo '<p><label for="notify-body">' . esc_html__( 'Message', 'formvoro' ) . '</label><br><textarea class="large-text" rows="6" id="notify-body" name="notify_body">' . esc_textarea( showne_contact_option( 'showne_contact_notify_body', "Name: {name}\nEmail: {email}\nSubject: {subject}\n\n{message}" ) ) . '</textarea></p>';
    echo '</section><section class="formvoro-settings-section"><h2>' . esc_html__( 'Contact page', 'formvoro' ) . '</h2><p class="formvoro-help">' . esc_html__( 'Choose the local page opened from the dashboard, for example /contact.', 'formvoro' ) . '</p><p><label for="formvoro-contact-path">' . esc_html__( 'Contact page path', 'formvoro' ) . '</label><br><input class="large-text" id="formvoro-contact-path" name="contact_path" maxlength="512" required value="' . esc_attr( showne_contact_option( 'showne_contact_page_path', '/contact' ) ) . '"></p></section>';
    echo '<section class="formvoro-settings-section"><h2>' . esc_html__( 'On-screen confirmation', 'formvoro' ) . '</h2><p><label for="formvoro-success">' . esc_html__( 'Message after a successful submission', 'formvoro' ) . '</label><br><input class="large-text" id="formvoro-success" name="success_message" maxlength="300" required value="' . esc_attr( showne_contact_success_message() ) . '"></p></section>';
    echo '<section class="formvoro-settings-section"><h2>' . esc_html__( 'Submit button', 'formvoro' ) . '</h2><p><label for="formvoro-submit-label">' . esc_html__( 'Button label', 'formvoro' ) . '</label><br><input class="large-text" id="formvoro-submit-label" name="submit_label" maxlength="80" required value="' . esc_attr( showne_contact_submit_label() ) . '"></p></section>';
    echo '<section class="formvoro-settings-section"><h2>' . esc_html__( 'Automatic confirmation', 'formvoro' ) . '</h2><p><label><input type="checkbox" name="autoreply_enabled" value="1" ' . checked( showne_contact_option( 'showne_contact_autoreply_enabled', '0' ), '1', false ) . '> ' . esc_html__( 'Send confirmation to the sender', 'formvoro' ) . '</label></p>';
    echo '<p><label for="autoreply-from">' . esc_html__( 'Sender email (optional)', 'formvoro' ) . '</label><br><input class="large-text" type="email" id="autoreply-from" name="autoreply_from" maxlength="254" value="' . esc_attr( showne_contact_option( 'showne_contact_autoreply_from', '' ) ) . '"></p><p class="formvoro-help">' . esc_html__( 'Use an address authorized by your mail provider. Your mail plugin or server may override the sender.', 'formvoro' ) . '</p>';
    echo '<p><label for="autoreply-from-name">' . esc_html__( 'Sender name (optional)', 'formvoro' ) . '</label><br><input class="large-text" type="text" id="autoreply-from-name" name="autoreply_from_name" maxlength="100" value="' . esc_attr( showne_contact_option( 'showne_contact_autoreply_from_name', '' ) ) . '"></p>';
    echo '<p><label for="auto-subject">' . esc_html__( 'Confirmation subject', 'formvoro' ) . '</label><br><input class="large-text" id="auto-subject" name="autoreply_subject" maxlength="200" value="' . esc_attr( showne_contact_option( 'showne_contact_autoreply_subject', 'Thanks for your message' ) ) . '"></p>';
    echo '<p><label for="auto-body">' . esc_html__( 'Confirmation message', 'formvoro' ) . '</label><br><textarea class="large-text" rows="5" id="auto-body" name="autoreply_body">' . esc_textarea( showne_contact_option( 'showne_contact_autoreply_body', "Hello {name},\n\nThank you for getting in touch." ) ) . '</textarea></p>';
    $retention = showne_contact_retention_days();
    echo '</section><section class="formvoro-settings-section"><h2>' . esc_html__( 'Message retention', 'formvoro' ) . '</h2><p class="formvoro-help">' . esc_html__( 'Disabled by default. Older messages are moved to WordPress Trash daily when enabled; WordPress may later permanently delete them.', 'formvoro' ) . '</p>';
    echo '<p><label><input type="checkbox" name="retention_enabled" value="1" ' . checked( (bool) $retention, true, false ) . '> ' . esc_html__( 'Automatically move old messages to Trash', 'formvoro' ) . '</label></p>';
    echo '<p><label for="retention-days">' . esc_html__( 'Keep for days (30–3650)', 'formvoro' ) . '</label><br><input type="number" id="retention-days" name="retention_days" min="30" max="3650" value="' . esc_attr( $retention ?: 365 ) . '"></p>';
    echo '<p><label><input type="checkbox" name="retention_confirm" value="1"> ' . esc_html__( 'I understand older messages will be moved to Trash when I enable or shorten retention.', 'formvoro' ) . '</label></p>';
    echo '</section><section class="formvoro-settings-section"><h2>' . esc_html__( 'Spam protection', 'formvoro' ) . '</h2><p class="formvoro-help">' . esc_html__( 'Enter one exact email address or phrase per line. Matching submissions are rejected.', 'formvoro' ) . '</p>';
    echo '<p><label for="blocked-emails">' . esc_html__( 'Blocked email addresses', 'formvoro' ) . '</label><br><textarea class="large-text" rows="4" id="blocked-emails" name="blocked_emails">' . esc_textarea( showne_contact_option( 'showne_contact_blocked_emails', '' ) ) . '</textarea></p>';
    echo '<p><label for="blocked-terms">' . esc_html__( 'Blocked phrases', 'formvoro' ) . '</label><br><textarea class="large-text" rows="4" id="blocked-terms" name="blocked_terms">' . esc_textarea( showne_contact_option( 'showne_contact_blocked_terms', '' ) ) . '</textarea></p>';
    echo '</section><p class="formvoro-help">' . esc_html__( 'Available variables: {name}, {email}, {subject}, {message}, {submission_id}, {submission_date}, {form_name}, {website_name}, {website_url}.', 'formvoro' ) . '</p>';
    submit_button( __( 'Save changes', 'formvoro' ) ); echo '</form><form class="formvoro-test-mail" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'showne_contact_test_mail' );
    echo '<input type="hidden" name="action" value="showne_contact_test_mail">';
    submit_button( __( 'Send test email', 'formvoro' ), 'secondary' ); echo '</form></div></div>';
}
add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( false === strpos( $hook, 'showne-contact-' ) ) return;
    wp_enqueue_style( 'showne-contact-admin', plugins_url( 'admin.css', __FILE__ ), array(), '1.1.9' );
} );

add_filter( 'manage_showne_message_posts_columns', function ( $columns ) {
    return array( 'cb' => $columns['cb'], 'title' => __( 'Subject', 'formvoro' ), 'showne_sender' => __( 'Sender', 'formvoro' ), 'showne_mail' => __( 'Notification', 'formvoro' ), 'showne_state' => __( 'Status', 'formvoro' ), 'date' => __( 'Date', 'formvoro' ) );
} );
/** Return translated display labels while keeping stored status values stable. */
function showne_contact_message_status_labels() {
    return array( 'new' => __( 'New', 'formvoro' ), 'read' => __( 'Read', 'formvoro' ), 'replied' => __( 'Replied', 'formvoro' ), 'resolved' => __( 'Resolved', 'formvoro' ), 'archived' => __( 'Archived', 'formvoro' ), 'spam' => __( 'Spam', 'formvoro' ) );
}
add_action( 'manage_showne_message_posts_custom_column', function ( $column, $post_id ) {
    if ( 'showne_sender' === $column ) {
        echo esc_html( get_post_meta( $post_id, '_showne_contact_name', true ) ) . '<br>' . esc_html( get_post_meta( $post_id, '_showne_contact_email', true ) );
    } elseif ( 'showne_state' === $column ) {
        $status = get_post_meta( $post_id, '_showne_status', true ) ?: 'new';
        $labels = showne_contact_message_status_labels();
        echo esc_html( isset( $labels[ $status ] ) ? $labels[ $status ] : $status );
        if ( '1' === get_post_meta( $post_id, '_showne_starred', true ) ) echo ' ★';
    } elseif ( 'showne_mail' === $column ) {
        $status = get_post_meta( $post_id, '_showne_contact_mail_sent', true );
        echo esc_html( 'yes' === $status ? __( 'Accepted by mail system', 'formvoro' ) : ( 'no' === $status ? __( 'Failed', 'formvoro' ) : __( 'Unknown', 'formvoro' ) ) );
    }
}, 10, 2 );

add_action( 'add_meta_boxes_showne_message', function () {
    add_meta_box( 'formvoro_message_content', __( 'Message and attachment', 'formvoro' ), function ( $post ) {
        echo '<h3>' . esc_html__( 'Message', 'formvoro' ) . '</h3><div style="white-space:pre-wrap;overflow-wrap:anywhere">' . esc_html( $post->post_content ) . '</div>';
        $attachment = get_post_meta( $post->ID, '_showne_contact_attachment', true );
        if ( is_array( $attachment ) && ! empty( $attachment['name'] ) && current_user_can( 'manage_options' ) && current_user_can( 'edit_post', $post->ID ) ) {
            $download = wp_nonce_url( admin_url( 'admin-post.php?action=showne_contact_download&message_id=' . $post->ID ), 'showne_contact_download' );
            echo '<p><strong>' . esc_html__( 'Attachment:', 'formvoro' ) . '</strong> <a href="' . esc_url( $download ) . '">' . esc_html( $attachment['name'] ) . '</a></p>';
        }
    }, 'showne_message', 'normal', 'high' );
    add_meta_box( 'showne_workflow', __( 'Message workflow', 'formvoro' ), function ( $post ) {
        wp_nonce_field( 'showne_workflow_' . $post->ID, 'showne_workflow_nonce' );
        foreach ( array( 1 => __( 'Previous', 'formvoro' ), 0 => __( 'Next', 'formvoro' ) ) as $previous => $label ) {
            $neighbor = get_adjacent_post( false, '', (bool) $previous );
            if ( $neighbor && current_user_can( 'edit_post', $neighbor->ID ) ) {
                echo '<a class="button" href="' . esc_url( get_edit_post_link( $neighbor->ID, 'raw' ) ) . '">' . esc_html( $label ) . '</a> ';
            }
        }
        $status = get_post_meta( $post->ID, '_showne_status', true ) ?: 'new';
        $starred = get_post_meta( $post->ID, '_showne_starred', true );
        echo '<p><label>' . esc_html__( 'Category', 'formvoro' ) . '<input class="widefat" name="formvoro_category" maxlength="80" value="' . esc_attr( get_post_meta( $post->ID, '_formvoro_category', true ) ) . '"></label></p>';
        $notes = get_post_meta( $post->ID, '_showne_notes', true );
        echo '<p><label for="showne_status">' . esc_html__( 'Status', 'formvoro' ) . '</label><br><select id="showne_status" name="showne_status">';
        foreach ( showne_contact_message_status_labels() as $value => $label ) echo '<option value="' . esc_attr( $value ) . '" ' . selected( $status, $value, false ) . '>' . esc_html( $label ) . '</option>';
        echo '</select></p><p><label><input type="checkbox" name="showne_starred" value="1" ' . checked( $starred, '1', false ) . '> ' . esc_html__( 'Star this message', 'formvoro' ) . '</label></p>';
        echo '<p><label for="showne_notes">' . esc_html__( 'Private notes', 'formvoro' ) . '</label><textarea id="showne_notes" name="showne_notes" rows="5" class="widefat">' . esc_textarea( $notes ) . '</textarea></p>';
        $email = get_post_meta( $post->ID, '_showne_contact_email', true );
        if ( is_email( $email ) ) echo '<p><a class="button" href="' . esc_url( 'mailto:' . $email . '?subject=' . rawurlencode( 'Re: ' . $post->post_title ) ) . '">' . esc_html__( 'Reply by email', 'formvoro' ) . '</a></p><p>' . esc_html__( 'Set Replied manually after sending.', 'formvoro' ) . '</p>';
    }, 'showne_message', 'side' );
} );
add_action( 'save_post_showne_message', function ( $post_id ) {
    if ( ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['showne_workflow_nonce'] ) || ! is_string( $_POST['showne_workflow_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['showne_workflow_nonce'] ) ), 'showne_workflow_' . $post_id ) ) return;
    if ( wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) return;
    $status = isset( $_POST['showne_status'] ) && is_string( $_POST['showne_status'] ) ? sanitize_key( wp_unslash( $_POST['showne_status'] ) ) : 'new';
    if ( in_array( $status, array( 'new', 'read', 'replied', 'resolved', 'archived', 'spam' ), true ) ) update_post_meta( $post_id, '_showne_status', $status );
    update_post_meta( $post_id, '_showne_starred', isset( $_POST['showne_starred'] ) ? '1' : '0' );
    if ( isset( $_POST['formvoro_category'] ) && is_string( $_POST['formvoro_category'] ) ) {
        $category = sanitize_text_field( wp_unslash( $_POST['formvoro_category'] ) );
        if ( strlen( $category ) <= 320 ) update_post_meta( $post_id, '_formvoro_category', wp_slash( $category ) );
    }
    $notes = isset( $_POST['showne_notes'] ) && is_string( $_POST['showne_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['showne_notes'] ) ) : '';
    update_post_meta( $post_id, '_showne_notes', $notes );
} );

function showne_contact_inbox_filters() {
    $filters = array();
    foreach ( array( 'fv_from', 'fv_to', 'fv_star', 'fv_category' ) as $key ) {
        // Read-only list filters.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $filters[ $key ] = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
    }
    foreach ( array( 'fv_from', 'fv_to' ) as $key ) {
        $date = DateTimeImmutable::createFromFormat( '!Y-m-d', $filters[ $key ] );
        if ( ! $date || $date->format( 'Y-m-d' ) !== $filters[ $key ] ) {
            $filters[ $key ] = '';
        }
    }
    return $filters;
}
add_action( 'restrict_manage_posts', function ( $post_type ) {
    if ( 'showne_message' !== $post_type ) return;
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $current = isset( $_GET['showne_status'] ) && is_string( $_GET['showne_status'] ) ? sanitize_key( wp_unslash( $_GET['showne_status'] ) ) : '';
    echo '<label class="screen-reader-text" for="showne_status_filter">' . esc_html__( 'Filter by status', 'formvoro' ) . '</label><select name="showne_status" id="showne_status_filter"><option value="">' . esc_html__( 'All statuses', 'formvoro' ) . '</option>';
    foreach ( showne_contact_message_status_labels() as $value => $label ) echo '<option value="' . esc_attr( $value ) . '" ' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
    echo '</select>';
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $current_form = isset( $_GET['formvoro_form'] ) && is_string( $_GET['formvoro_form'] ) ? sanitize_text_field( wp_unslash( $_GET['formvoro_form'] ) ) : '';
    if ( 'main' === $current_form ) $current_form = 'contact';
    echo '<label class="screen-reader-text" for="formvoro_form_filter">' . esc_html__( 'Filter by form', 'formvoro' ) . '</label><select name="formvoro_form" id="formvoro_form_filter"><option value="">' . esc_html__( 'All forms', 'formvoro' ) . '</option><option value="contact" ' . selected( $current_form, 'contact', false ) . '>' . esc_html__( 'Contact', 'formvoro' ) . '</option>';
    $forms = get_posts( array( 'post_type' => 'formvoro_form', 'post_status' => array( 'publish', 'draft', 'private', 'trash' ), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
    foreach ( $forms as $form ) echo '<option value="' . esc_attr( (string) $form->ID ) . '" ' . selected( $current_form, (string) $form->ID, false ) . '>' . esc_html( get_the_title( $form ) ?: __( 'Untitled form', 'formvoro' ) ) . '</option>';
    echo '</select>';
    $filters = showne_contact_inbox_filters();
    foreach ( array( 'fv_from' => __( 'From', 'formvoro' ), 'fv_to' => __( 'To', 'formvoro' ) ) as $key => $label ) {
        echo '<label>' . esc_html( $label ) . ' <input type="date" name="' . esc_attr( $key ) . '" value="' . esc_attr( $filters[ $key ] ) . '"></label> ';
    }
    echo '<label>' . esc_html__( 'Category', 'formvoro' ) . ' <input type="text" size="12" name="fv_category" value="' . esc_attr( $filters['fv_category'] ) . '"></label> ';
    echo '<label><input type="checkbox" name="fv_star" value="1" ' . checked( $filters['fv_star'], '1', false ) . '> ' . esc_html__( 'Starred only', 'formvoro' ) . '</label>';
} );
add_action( 'pre_get_posts', function ( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || 'showne_message' !== $query->get( 'post_type' ) ) return;
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $status = isset( $_GET['showne_status'] ) && is_string( $_GET['showne_status'] ) ? sanitize_key( wp_unslash( $_GET['showne_status'] ) ) : '';
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $form = isset( $_GET['formvoro_form'] ) && is_string( $_GET['formvoro_form'] ) ? sanitize_text_field( wp_unslash( $_GET['formvoro_form'] ) ) : '';
    $conditions = array();
    $filters = showne_contact_inbox_filters();
    if ( '1' === $filters['fv_star'] ) $conditions[] = array( 'key' => '_showne_starred', 'value' => '1' );
    if ( '' !== $filters['fv_category'] ) $conditions[] = array( 'key' => '_formvoro_category', 'value' => $filters['fv_category'] );
    if ( $filters['fv_from'] || $filters['fv_to'] ) {
        $range = array( 'inclusive' => true );
        if ( $filters['fv_from'] ) $range['after'] = $filters['fv_from'] . ' 00:00:00';
        if ( $filters['fv_to'] ) $range['before'] = $filters['fv_to'] . ' 23:59:59';
        $dates = (array) $query->get( 'date_query', array() );
        $query->set( 'date_query', $dates ? array( $dates, $range ) : array( $range ) );
    }
    if ( in_array( $status, array( 'new', 'read', 'replied', 'resolved', 'archived', 'spam' ), true ) ) $conditions[] = 'new' === $status ? array( 'relation' => 'OR', array( 'key' => '_showne_status', 'value' => 'new' ), array( 'key' => '_showne_status', 'compare' => 'NOT EXISTS' ) ) : array( 'key' => '_showne_status', 'value' => $status );
    if ( in_array( $form, array( 'contact', 'main' ), true ) ) $conditions[] = array( 'key' => '_formvoro_form_id', 'compare' => 'NOT EXISTS' );
    elseif ( ctype_digit( $form ) && (int) $form > 0 ) $conditions[] = array( 'key' => '_formvoro_form_id', 'value' => (string) absint( $form ) );
    if ( ! $conditions ) return;
    $existing = $query->get( 'meta_query' );
    if ( is_array( $existing ) && $existing ) array_unshift( $conditions, $existing );
    $query->set( 'meta_query', array_merge( array( 'relation' => 'AND' ), $conditions ) );
} );
add_action( 'admin_post_showne_contact_test_mail', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'showne_contact_test_mail' );
    $recipient = showne_contact_option( 'showne_contact_recipient', get_option( 'admin_email' ) );
    $sent = is_email( $recipient ) && wp_mail( $recipient, 'Formvoro test email', 'This is a test of the WordPress mail configuration for your contact form.' );
    wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings&result=' . ( $sent ? 'test_accepted' : 'test_failed' ) ) ); exit;
} );
add_action( 'admin_post_showne_contact_retry', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'showne_contact_retry' );
    $id = isset( $_POST['message_id'] ) ? absint( $_POST['message_id'] ) : 0;
    if ( ! $id || 'showne_message' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    $post = get_post( $id );
    $result = showne_contact_notify( $id, get_post_meta( $id, '_showne_contact_name', true ), get_post_meta( $id, '_showne_contact_email', true ), $post->post_title, $post->post_content, false, showne_contact_message_form_name( $id ) );
    wp_safe_redirect( add_query_arg( 'showne_retry', $result, get_edit_post_link( $id, 'raw' ) ) ); exit;
} );

add_action( 'admin_menu', function () {
    add_submenu_page( null, __( 'Retry notification', 'formvoro' ), __( 'Retry notification', 'formvoro' ), 'manage_options', 'showne-contact-retry', function () {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
        // Read-only admin navigation or display filter; no state is changed by this parameter.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $id = isset( $_GET['message_id'] ) ? absint( $_GET['message_id'] ) : 0;
        if ( ! $id || 'showne_message' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) wp_die( esc_html__( 'Message unavailable.', 'formvoro' ), '', array( 'response' => 404 ) );
        echo '<div class="wrap"><h1>' . esc_html__( 'Retry notification', 'formvoro' ) . '</h1><p>' . esc_html__( 'This will send the selected message again to the configured administrator address. The sender will not receive another confirmation.', 'formvoro' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'showne_contact_retry' );
        echo '<input type="hidden" name="action" value="showne_contact_retry"><input type="hidden" name="message_id" value="' . esc_attr( $id ) . '">';
        submit_button( __( 'Send notification again', 'formvoro' ) );
        echo '</form><p><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html__( 'Back to message', 'formvoro' ) . '</a></p></div>';
    } );
} );
add_action( 'add_meta_boxes_showne_message', function () {
    add_meta_box( 'showne_notification_management', __( 'Notification', 'formvoro' ), function ( $post ) {
        $status = get_post_meta( $post->ID, '_showne_contact_mail_sent', true );
        $time = get_post_meta( $post->ID, '_showne_contact_mail_time', true );
        echo '<p>' . esc_html( 'yes' === $status ? __( 'Accepted by WordPress mail. Inbox delivery is not confirmed.', 'formvoro' ) : ( 'no' === $status ? __( 'The notification failed.', 'formvoro' ) : ( 'disabled' === $status ? __( 'Notifications were disabled.', 'formvoro' ) : __( 'Delivery status is unknown.', 'formvoro' ) ) ) ) . '</p>';
        if ( $time ) echo '<p>' . esc_html__( 'Last attempt:', 'formvoro' ) . ' ' . esc_html( $time ) . '</p>';
        $history = get_post_meta( $post->ID, '_showne_contact_notification_history', true );
        if ( is_array( $history ) && $history ) {
            echo '<details><summary>' . esc_html__( 'Notification history', 'formvoro' ) . '</summary><ul>';
            foreach ( array_reverse( $history ) as $entry ) {
                if ( ! is_array( $entry ) ) continue;
                $kind = isset( $entry['type'] ) && 'confirmation' === $entry['type'] ? __( 'Confirmation', 'formvoro' ) : __( 'Administrator', 'formvoro' );
                $result = isset( $entry['result'] ) && 'yes' === $entry['result'] ? __( 'Accepted by WordPress', 'formvoro' ) : ( isset( $entry['result'] ) && 'disabled' === $entry['result'] ? __( 'Disabled', 'formvoro' ) : __( 'Failed', 'formvoro' ) );
                echo '<li>' . esc_html( $kind . ': ' . $result . ' — ' . ( $entry['time'] ?? '' ) ) . '</li>';
            }
            echo '</ul></details>';
        }

        if ( current_user_can( 'manage_options' ) ) echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=showne-contact-retry&message_id=' . $post->ID ) ) . '">' . esc_html__( 'Retry notification', 'formvoro' ) . '</a></p>';
    }, 'showne_message', 'side' );
} );

add_filter( 'posts_search', function ( $search, $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || 'showne_message' !== $query->get( 'post_type' ) || ! $query->get( 's' ) ) return $search;
    global $wpdb;
    $term = '%' . $wpdb->esc_like( $query->get( 's' ) ) . '%';
    return $wpdb->prepare( " AND ({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} AS sc_search WHERE sc_search.post_id = {$wpdb->posts}.ID AND sc_search.meta_key IN ('_showne_contact_name','_showne_contact_email') AND sc_search.meta_value LIKE %s)) ", $term, $term, $term );
}, 10, 2 );

add_action( 'admin_menu', function () {
    add_submenu_page( 'edit.php?post_type=showne_message', __( 'Formvoro – Analytics', 'formvoro' ), __( 'Analytics', 'formvoro' ), 'manage_options', 'showne-contact-analytics', 'showne_contact_analytics_page' );
    add_submenu_page( 'edit.php?post_type=showne_message', __( 'Formvoro – Diagnostics', 'formvoro' ), __( 'Diagnostics', 'formvoro' ), 'manage_options', 'showne-contact-diagnostics', 'showne_contact_diagnostics_page' );
} );
function showne_contact_count_messages( $args = array() ) {
    $query = new WP_Query( array_merge( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => false ), $args ) );
    return (int) $query->found_posts;
}
function showne_contact_analytics_page() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    $now = current_datetime();
    $start_week = $now->modify( '-' . ( (int) $now->format( 'N' ) - 1 ) . ' days' )->format( 'Y-m-d' );
    $ranges = array( array( __( 'Today', 'formvoro' ), $now->format( 'Y-m-d' ) ), array( __( 'This week', 'formvoro' ), $start_week ), array( __( 'This month', 'formvoro' ), $now->format( 'Y-m-01' ) ) );
    showne_contact_admin_header( 'analytics' );
    echo '<div class="showne-contact-summary">';
    foreach ( $ranges as list( $label, $start ) ) {
        $count = showne_contact_count_messages( array( 'date_query' => array( array( 'after' => $start . ' 00:00:00', 'inclusive' => true ) ) ) );
        echo '<div><span>' . esc_html( $label ) . '</span><strong>' . esc_html( $count ) . '</strong></div>';
    }
    // The count uses actual notification metadata; WordPress provides indexes for its lookups.
    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
    $failed = showne_contact_count_messages( array( 'meta_query' => array( array( 'key' => '_showne_contact_mail_sent', 'value' => 'no' ) ) ) );
    echo '<div><span>' . esc_html__( 'Notification failures', 'formvoro' ) . '</span><strong>' . esc_html( $failed ) . '</strong></div></div><div class="showne-contact-panel"><h2>' . esc_html__( 'About these numbers', 'formvoro' ) . '</h2><p>' . esc_html__( 'Counts use saved messages and the WordPress site timezone. Notification failures record WordPress mail handoff failures; they do not measure inbox delivery.', 'formvoro' ) . '</p></div></div>';
}
function showne_contact_diagnostics_page() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    $details = showne_contact_diagnostic_values();
    showne_contact_admin_header( 'diagnostics' );
    echo '<div class="showne-contact-panel"><h2>' . esc_html__( 'System information', 'formvoro' ) . '</h2><dl class="showne-contact-diagnostics">';
    foreach ( $details as $label => $value ) echo '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
    echo '</dl><p>' . esc_html__( 'Email status shows configuration only. Use the test email button in Settings to test WordPress mail handoff.', 'formvoro' ) . '</p>';
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'showne_contact_diagnostic_export' );
    echo '<input type="hidden" name="action" value="showne_contact_diagnostic_export"><button class="button" type="submit">' . esc_html__( 'Download diagnostic report', 'formvoro' ) . '</button></form></div>';
    ?>
    <section class="showne-contact-panel fv-about" aria-labelledby="fv-about-title">
        <header>
            <img src="<?php echo esc_url( plugins_url( 'assets/formvoro-logo-transparent.png', FORMVORO_PLUGIN_FILE ) ); ?>" alt="" width="48" height="48">
            <div>
                <h2 id="fv-about-title"><?php esc_html_e( 'About Formvoro', 'formvoro' ); ?></h2>
                <p><?php esc_html_e( 'One inbox for all your WordPress forms.', 'formvoro' ); ?></p>
            </div>
            <span>v<?php echo esc_html( $details['Plugin version'] ); ?></span>
        </header>
        <p><?php esc_html_e( 'Build contact forms, manage submissions, and track email notifications in WordPress.', 'formvoro' ); ?></p>
        <dl>
            <div><dt><?php esc_html_e( 'Developer & maintainer', 'formvoro' ); ?></dt><dd><a class="fv-developer" href="https://shabbirshowne.com/">Shabbir Showne</a></dd></div>
            <div><dt><?php esc_html_e( 'Website', 'formvoro' ); ?></dt><dd><a href="https://shabbirshowne.com/">shabbirshowne.com</a></dd></div>
            <div><dt><?php esc_html_e( 'License', 'formvoro' ); ?></dt><dd><a href="https://www.gnu.org/licenses/old-licenses/gpl-2.0.html">GPL-2.0-or-later</a></dd></div>
        </dl>
        <footer>
            <details><summary class="button"><?php esc_html_e( 'Documentation', 'formvoro' ); ?></summary>
                <p><?php esc_html_e( 'Create a form in Forms, publish it, then paste its shortcode into a page. Use Form builder to edit the main contact form.', 'formvoro' ); ?></p>
                <p><?php esc_html_e( 'Open Submissions to read messages and download attachments. Configure notifications in Settings and back up your configuration in Tools.', 'formvoro' ); ?></p>
            </details>
            <a class="button" href="https://shabbirshowne.com/contact"><?php esc_html_e( 'Support & feedback', 'formvoro' ); ?></a>
            <details><summary class="button"><?php esc_html_e( 'Changelog', 'formvoro' ); ?></summary>
                <p><?php esc_html_e( '1.0.0-dev includes inbox filters, message navigation, form previews, configuration backups and the About panel.', 'formvoro' ); ?></p>
            </details>
            <small>© 2026 Shabbir Showne</small>
        </footer>
    </section>
    </div>
    <?php
}
/** Diagnostic data intentionally excludes email addresses, URLs, submissions and secrets. */
function showne_contact_diagnostic_values() {
    global $wpdb;
    $database_ok = $wpdb->check_connection( false );
    return array( 'Plugin version' => '1.0.0-dev', 'WordPress version' => get_bloginfo( 'version' ), 'PHP version' => PHP_VERSION, 'Database connection' => $database_ok ? 'Available' : 'Unavailable', 'Notification status' => '1' === showne_contact_option( 'showne_contact_notify_enabled', '1' ) ? 'Enabled' : 'Disabled', 'Spam protection' => 'Honeypot, validation and rate limiting', 'Timezone' => wp_timezone_string() );
}
add_action( 'admin_post_showne_contact_diagnostic_export', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'showne_contact_diagnostic_export' );
    nocache_headers();
    header( 'Content-Type: application/json; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="formvoro-diagnostics-' . gmdate( 'Y-m-d' ) . '.json"' );
    // JSON is a download, not HTML; HTML escaping would corrupt the report.
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo wp_json_encode( showne_contact_diagnostic_values(), JSON_PRETTY_PRINT );
    exit;
} );

add_filter( 'bulk_actions-edit-showne_message', function ( $actions ) {
    $actions['showne_mark_read'] = __( 'Mark as read', 'formvoro' );
    $actions['showne_mark_new'] = __( 'Mark as new', 'formvoro' );
    $actions['showne_mark_resolved'] = __( 'Mark as resolved', 'formvoro' );
    $actions['showne_mark_archived'] = __( 'Archive', 'formvoro' );
    $actions['showne_mark_spam'] = __( 'Mark as spam', 'formvoro' );
    return $actions;
} );
add_filter( 'handle_bulk_actions-edit-showne_message', function ( $redirect, $action, $ids ) {
    $allowed = array( 'showne_mark_read' => 'read', 'showne_mark_new' => 'new', 'showne_mark_resolved' => 'resolved', 'showne_mark_archived' => 'archived', 'showne_mark_spam' => 'spam' );
    if ( ! isset( $allowed[$action] ) ) return $redirect;
    $changed = 0;
    foreach ( $ids as $id ) {
        $id = absint( $id );
        if ( 'showne_message' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) continue;
        // WordPress returns false for a failed write or an unchanged value. Neither is an update.
        if ( false !== update_post_meta( $id, '_showne_status', $allowed[$action] ) ) $changed++;
    }
    return add_query_arg( 'showne_bulk_updated', $changed, $redirect );
}, 10, 3 );
add_action( 'admin_notices', function () {
    $screen = get_current_screen();
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( ! $screen || 'edit-showne_message' !== $screen->id || ! isset( $_GET['showne_bulk_updated'] ) ) return;
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $count = absint( $_GET['showne_bulk_updated'] );
    /* translators: %d is the number of messages updated. */
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%d message updated.', '%d messages updated.', $count, 'formvoro' ), $count ) ) . '</p></div>';
} );

add_filter( 'plugin_action_links_' . plugin_basename( FORMVORO_PLUGIN_FILE ), function ( $links ) {
    if ( ! current_user_can( 'manage_options' ) ) return $links;
    array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-settings' ) ) . '">' . esc_html__( 'Settings', 'formvoro' ) . '</a>', '<a href="' . esc_url( admin_url( 'edit.php?post_type=showne_message' ) ) . '">' . esc_html__( 'Submissions', 'formvoro' ) . '</a>' );
    return $links;
} );
