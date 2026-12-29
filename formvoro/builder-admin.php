<?php
if ( ! defined( 'ABSPATH' ) ) exit;
add_action( 'admin_menu', function () {
    add_submenu_page( 'edit.php?post_type=showne_message', __( 'Formvoro – Form builder', 'formvoro' ), __( 'Form builder', 'formvoro' ), 'manage_options', 'showne-contact-builder', 'showne_contact_builder_page' );
} );
add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( false === strpos( $hook, 'showne-contact-builder' ) ) return;
    wp_enqueue_script( 'showne-contact-builder', plugins_url( 'builder-admin.js', __FILE__ ), array( 'wp-i18n' ), '1.0.0-dev.6', true );
    wp_set_script_translations( 'showne-contact-builder', 'formvoro', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_localize_script( 'showne-contact-builder', 'showneBuilder', array( 'fields' => showne_contact_get_schema(), 'submitLabel' => showne_contact_submit_label() ) );
} );
function showne_contact_builder_page() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    showne_contact_admin_header( 'builder' );
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $result = isset( $_GET['result'] ) && is_string( $_GET['result'] ) ? sanitize_key( wp_unslash( $_GET['result'] ) ) : '';
    if ( 'saved' === $result ) echo '<div class="notice notice-success"><p>' . esc_html__( 'Form settings saved.', 'formvoro' ) . '</p></div>';
    if ( 'write_failed' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Saving failed and restoration was attempted. Review the form fields.', 'formvoro' ) . '</p></div>';
    if ( 'invalid' === $result ) echo '<div class="notice notice-error"><p>' . esc_html__( 'Form settings could not be saved. Check field identifiers and options.', 'formvoro' ) . '</p></div>';
    echo '<div class="showne-contact-panel"><h2>' . esc_html__( 'Contact form fields', 'formvoro' ) . '</h2><p>' . esc_html__( 'Reorder fields, change labels and add questions. The subject can be optional; name, email, message and consent remain required.', 'formvoro' ) . '</p><form id="showne-builder-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'showne_contact_builder' );
    echo '<input type="hidden" name="action" value="showne_contact_builder"><input type="hidden" name="schema" id="showne-builder-schema"><div id="showne-builder-fields"></div><p><button type="button" class="button" id="showne-builder-add">' . esc_html__( 'Add field', 'formvoro' ) . '</button></p><p id="showne-builder-error" role="alert"></p><button type="submit" class="button button-primary">' . esc_html__( 'Save form', 'formvoro' ) . '</button></form><noscript>' . esc_html__( 'JavaScript is required to edit the form.', 'formvoro' ) . '</noscript></div></div>';
}
add_action( 'admin_post_showne_contact_builder', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'showne_contact_builder' );
    // The bounded JSON is decoded and every field is validated below; text sanitization here would corrupt JSON.
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $raw = isset( $_POST['schema'] ) && is_string( $_POST['schema'] ) ? wp_unslash( $_POST['schema'] ) : '';
    $decoded = strlen( $raw ) <= 60000 ? json_decode( $raw, true ) : null;
    $schema = showne_contact_validate_config( $decoded );
    $result = is_wp_error( $schema ) ? 'invalid' : 'saved';
    if ( ! is_wp_error( $schema ) && ! showne_contact_update_options( array( 'showne_contact_form_schema' => $schema ) ) ) $result = 'write_failed';
    wp_safe_redirect( admin_url( 'edit.php?post_type=showne_message&page=showne-contact-builder&result=' . $result ) ); exit;
} );
