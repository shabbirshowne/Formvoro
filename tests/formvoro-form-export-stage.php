<?php
/** Emit only a synthetic exported form; the isolated staging cleanup removes it. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$admin = get_user_by( 'login', 'formvoro_test' );
if ( ! $admin ) throw new Exception( 'Test administrator missing.' );
wp_set_current_user( $admin->ID );
$id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'draft', 'post_title' => 'Synthetic export form' ), true );
if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Could not create synthetic form.' );
update_post_meta( $id, '_formvoro_schema', showne_contact_default_schema() );
$_GET['form_id'] = (string) $id;
$_REQUEST['_wpnonce'] = wp_create_nonce( 'formvoro_export_form_' . $id );
do_action( 'admin_post_formvoro_export_form' );
throw new Exception( 'Export did not terminate.' );
