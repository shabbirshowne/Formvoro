<?php
/** Validate spreadsheet safety only on an isolated WordPress installation. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
require_once WP_PLUGIN_DIR . '/formvoro/export.php';
$unsafe = array( '=1+1', ' +1', "\tordinary", "\rvalue", "\xEF\xBB\xBF=1", "\xC2\xA0=1", "=1\xFF", " \xEF\xBB\xBF+1" );
foreach ( $unsafe as $value ) if ( "'" . $value !== showne_contact_export_cell( $value ) ) throw new Exception( 'Unsafe spreadsheet value was not protected.' );
foreach ( array( 'Normal text', 'name@example.test', '123' ) as $value ) if ( $value !== showne_contact_export_cell( $value ) ) throw new Exception( 'Safe spreadsheet value was changed.' );
echo "PASS spreadsheet formula protection, Unicode and malformed UTF-8\n";
