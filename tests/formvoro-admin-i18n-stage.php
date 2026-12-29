<?php
/** Exercise translated admin output only on a disposable Formvoro test site. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) {
    throw new Exception( 'Isolated test installation required.' );
}
$admin = get_user_by( 'login', 'formvoro_test' );
if ( ! $admin ) throw new Exception( 'Test administrator missing.' );
wp_set_current_user( $admin->ID );
// WP-CLI does not load admin-only plugin files by default.
require_once WP_PLUGIN_DIR . '/formvoro/admin.php';
require_once WP_PLUGIN_DIR . '/formvoro/builder-admin.php';
require_once WP_PLUGIN_DIR . '/formvoro/settings-transfer.php';
$translate = function ( $translated, $text, $domain ) {
    return 'formvoro' === $domain ? 'Translated: ' . $text : $translated;
};
add_filter( 'gettext', $translate, 10, 3 );
try {
    $labels = showne_contact_message_status_labels();
    if ( ! isset( $labels['new'], $labels['resolved'] ) || 'Translated: New' !== $labels['new'] || 'Translated: Resolved' !== $labels['resolved'] ) {
        throw new Exception( 'Status values or translated labels were not preserved.' );
    }
    foreach ( array(
        'showne_contact_builder_page' => 'Translated: Contact form fields',
        'showne_contact_tools_page' => 'Translated: Configuration backup',
        'showne_contact_settings_page' => 'Translated: Email notifications',
    ) as $callback => $expected ) {
        ob_start();
        call_user_func( $callback );
        $html = ob_get_clean();
        if ( false === strpos( $html, $expected ) ) throw new Exception( 'Missing translated output for ' . $callback );
    }
    echo "PASS translated builder, tools and settings output\n";
} finally {
    remove_filter( 'gettext', $translate, 10 );
}
