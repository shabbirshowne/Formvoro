<?php
/** Check export control structure only on a disposable WordPress test site. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
require_once WP_PLUGIN_DIR . '/formvoro/admin.php';
require_once WP_PLUGIN_DIR . '/formvoro/export.php';
ob_start();
showne_contact_export_form();
$html = ob_get_clean();
foreach ( array( 'name="date_from"', 'name="date_to"', 'name="filter_status"', 'name="filter_form"', 'name="format"', 'name="_wpnonce"', 'formvoro-export-submit' ) as $required ) {
    if ( false === strpos( $html, $required ) ) throw new Exception( 'Missing export control: ' . $required );
}
if ( strpos( $html, 'formvoro-export-submit' ) > strpos( $html, '</fieldset>' ) ) throw new Exception( 'Export action is outside the form.' );
echo "PASS export controls, nonce and submit action\n";
