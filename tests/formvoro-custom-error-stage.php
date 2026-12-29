<?php
/** Test custom validation messages on a disposable WordPress installation. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
$schema = showne_contact_default_schema();
$schema[] = array( 'id' => 'company', 'type' => 'text', 'label' => 'Company', 'required' => true, 'custom_error' => '<b>Enter your company</b>' );
$valid = showne_contact_validate_config( $schema );
if ( is_wp_error( $valid ) || 'Enter your company' !== $valid[6]['custom_error'] ) throw new Exception( 'Custom message was not sanitized.' );
$invalid = $schema; $invalid[6]['custom_error'] = str_repeat( 'a', 201 );
if ( ! is_wp_error( showne_contact_validate_config( $invalid ) ) ) throw new Exception( 'Overlong custom message was accepted.' );
$invalid = $schema; $invalid[0]['custom_error'] = 'Not supported';
if ( ! is_wp_error( showne_contact_validate_config( $invalid ) ) ) throw new Exception( 'Core-field custom message was accepted.' );
$request = new WP_REST_Request( 'POST', '/showne-contact/v1/submit' );
$request->set_header( 'content-type', 'application/json' );
$request->set_body( wp_json_encode( array( 'name' => 'Synthetic', 'email' => 'custom-error@example.invalid', 'subject' => 'Test', 'message' => 'Test message', 'consent' => true ) ) );
$error = showne_contact_process( $request, $valid );
if ( ! is_wp_error( $error ) || 'Enter your company' !== $error->get_error_message() ) throw new Exception( 'Custom validation message was not returned.' );
unset( $valid[6]['custom_error'] );
$error = showne_contact_process( $request, $valid );
if ( ! is_wp_error( $error ) || 'Please complete all required fields.' !== $error->get_error_message() ) throw new Exception( 'Default validation message changed.' );
echo "PASS custom validation message, sanitization, bounds and legacy fallback\n";
