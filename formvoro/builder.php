<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/** Validate form definitions before any form is persisted or rendered. */
function showne_contact_validate_schema( $schema ) {
    if ( ! is_array( $schema ) || count( $schema ) < 1 || count( $schema ) > 30 ) return new WP_Error( 'schema_count', __( 'A form must have between 1 and 30 fields.', 'formvoro' ) );
    $types = array( 'text', 'textarea', 'email', 'phone', 'url', 'select', 'radio', 'checkbox', 'consent', 'file', 'hidden' );
    $result = array(); $seen = array();
    foreach ( $schema as $field ) {
        if ( ! is_array( $field ) || ! isset( $field['id'], $field['type'], $field['label'] ) || ! is_string( $field['id'] ) || ! is_string( $field['type'] ) || ! is_string( $field['label'] ) ) return new WP_Error( 'schema_field', __( 'Each field needs an identifier, type and label.', 'formvoro' ) );
        $id = sanitize_key( $field['id'] );
        if ( $id !== $field['id'] || ! preg_match( '/^[a-z][a-z0-9_]{0,39}$/D', $id ) || isset( $seen[$id] ) ) return new WP_Error( 'schema_id', __( 'Field identifiers must be unique and contain lowercase letters, numbers or underscores.', 'formvoro' ) );
        if ( ! in_array( $field['type'], $types, true ) ) return new WP_Error( 'schema_type', __( 'This field type is not supported.', 'formvoro' ) );
        $label = sanitize_text_field( $field['label'] );
        if ( '' === $label || mb_strlen( $label ) > 120 ) return new WP_Error( 'schema_label', __( 'Field labels must contain at most 120 characters.', 'formvoro' ) );
        $placeholder = isset( $field['placeholder'] ) && is_string( $field['placeholder'] ) ? sanitize_text_field( $field['placeholder'] ) : '';
        if ( mb_strlen( $placeholder ) > 200 ) return new WP_Error( 'schema_placeholder', __( 'A placeholder is too long.', 'formvoro' ) );
        $item = array( 'id' => $id, 'type' => $field['type'], 'label' => $label, 'placeholder' => $placeholder, 'required' => ! empty( $field['required'] ) );
        if ( 'hidden' === $field['type'] ) {
            if ( in_array( $id, array( 'name', 'email', 'subject', 'message', 'consent', 'attachment', 'website', 'action', '_wpnonce' ), true ) || ! empty( $field['required'] ) ) return new WP_Error( 'schema_hidden', __( 'This hidden field configuration is not supported.', 'formvoro' ) );
            foreach ( array( 'condition', 'width', 'description', 'max_length', 'custom_error', 'default_values', 'options' ) as $key ) if ( array_key_exists( $key, $field ) ) return new WP_Error( 'schema_hidden', __( 'This hidden field configuration is not supported.', 'formvoro' ) );
            if ( isset( $field['default_value'] ) && ! is_string( $field['default_value'] ) ) return new WP_Error( 'schema_hidden', __( 'Hidden field values must be text.', 'formvoro' ) );
            $value = sanitize_text_field( $field['default_value'] ?? '' );
            if ( mb_strlen( $value ) > 200 ) return new WP_Error( 'schema_hidden', __( 'A hidden field value is too long.', 'formvoro' ) );
            $item['default_value'] = $value;
            $seen[$id] = $item; $result[] = $item;
            continue;
        }
        if ( isset( $field['width'] ) ) {
            if ( ! is_string( $field['width'] ) || ! in_array( $field['width'], array( 'full', 'half' ), true ) ) return new WP_Error( 'schema_width', __( 'Field width must be full or half.', 'formvoro' ) );
            if ( 'half' === $field['width'] ) $item['width'] = 'half';
        }
        $custom_text = ! in_array( $id, array( 'name', 'email', 'subject', 'message', 'consent', 'attachment' ), true ) && in_array( $field['type'], array( 'text', 'textarea', 'email', 'phone', 'url' ), true );
        $custom_choice = ! in_array( $id, array( 'name', 'email', 'subject', 'message', 'consent', 'attachment' ), true ) && in_array( $field['type'], array( 'select', 'radio', 'checkbox' ), true );
        $core_text = in_array( $id, array( 'name', 'email', 'subject', 'message' ), true );
        if ( array_key_exists( 'default_values', $field ) && ( ! $custom_choice || 'checkbox' !== $field['type'] || ! is_array( $field['default_values'] ) || count( $field['default_values'] ) > 30 ) ) return new WP_Error( 'schema_default', __( 'Checkbox defaults must be a list of available choices.', 'formvoro' ) );
        if ( isset( $field['custom_error'] ) ) {
            if ( ( ! $custom_text && ! $custom_choice ) || ! is_string( $field['custom_error'] ) ) return new WP_Error( 'schema_custom_error', __( 'Custom validation messages are only available for custom fields.', 'formvoro' ) );
            $custom_error = sanitize_text_field( $field['custom_error'] );
            if ( mb_strlen( $custom_error ) > 200 ) return new WP_Error( 'schema_custom_error', __( 'A custom validation message is too long.', 'formvoro' ) );
            if ( '' !== $custom_error ) $item['custom_error'] = $custom_error;
        }
        if ( isset( $field['description'] ) || isset( $field['default_value'] ) || isset( $field['max_length'] ) ) {
            if ( ! $custom_text && ! $custom_choice && ! $core_text ) return new WP_Error( 'schema_field_settings', __( 'These settings are not available for this field.', 'formvoro' ) );
            if ( $core_text && ( isset( $field['default_value'] ) || isset( $field['max_length'] ) ) ) return new WP_Error( 'schema_field_settings', __( 'Core fields only support descriptions.', 'formvoro' ) );
            if ( ! $custom_text && isset( $field['max_length'] ) ) return new WP_Error( 'schema_field_settings', __( 'Character limits are only available for custom text fields.', 'formvoro' ) );
            if ( ! $custom_text && isset( $field['default_value'] ) && ! in_array( $field['type'], array( 'select', 'radio' ), true ) ) return new WP_Error( 'schema_field_settings', __( 'Default choices are only available for dropdown and radio fields.', 'formvoro' ) );
            if ( isset( $field['description'] ) ) {
                if ( ! is_string( $field['description'] ) ) return new WP_Error( 'schema_description', __( 'Field descriptions must be text.', 'formvoro' ) );
                $description = sanitize_text_field( $field['description'] );
                if ( mb_strlen( $description ) > 300 ) return new WP_Error( 'schema_description', __( 'A field description is too long.', 'formvoro' ) );
                if ( '' !== $description ) $item['description'] = $description;
            }
            if ( isset( $field['max_length'] ) ) {
                $length = $field['max_length'];
                if ( ! is_int( $length ) || $length < 1 || $length > 2000 ) return new WP_Error( 'schema_length', __( 'Character limits must be between 1 and 2000.', 'formvoro' ) );
                $item['max_length'] = $length;
            }
            if ( isset( $field['default_value'] ) ) {
                if ( ! is_string( $field['default_value'] ) ) return new WP_Error( 'schema_default', __( 'Default values must be text.', 'formvoro' ) );
                $default = 'textarea' === $field['type'] ? sanitize_textarea_field( $field['default_value'] ) : sanitize_text_field( $field['default_value'] );
                if ( mb_strlen( $default ) > ( $item['max_length'] ?? 2000 ) || ( '' !== $default && 'email' === $field['type'] && ! is_email( $default ) ) || ( '' !== $default && 'url' === $field['type'] && ! wp_http_validate_url( $default ) ) ) return new WP_Error( 'schema_default', __( 'The default value is invalid or too long.', 'formvoro' ) );
                if ( '' !== $default ) $item['default_value'] = $default;
            }
        }
        if ( in_array( $field['type'], array( 'select', 'radio', 'checkbox' ), true ) ) {
            if ( ! isset( $field['options'] ) || ! is_array( $field['options'] ) || count( $field['options'] ) < 1 || count( $field['options'] ) > 30 ) return new WP_Error( 'schema_options', __( 'Choice fields need between 1 and 30 options.', 'formvoro' ) );
            $options = array();
            foreach ( $field['options'] as $option ) {
                if ( ! is_string( $option ) ) return new WP_Error( 'schema_options', __( 'Choice options must be text.', 'formvoro' ) );
                $option = sanitize_text_field( $option );
                if ( '' === $option || mb_strlen( $option ) > 120 || in_array( $option, $options, true ) ) return new WP_Error( 'schema_options', __( 'Choice options must be unique and no longer than 120 characters.', 'formvoro' ) );
                $options[] = $option;
            }
            $item['options'] = $options;
            if ( isset( $item['default_value'] ) && ! in_array( $item['default_value'], $options, true ) ) return new WP_Error( 'schema_default', __( 'The default choice must match an available option.', 'formvoro' ) );
            if ( isset( $field['default_values'] ) ) {
                $defaults = array();
                foreach ( $field['default_values'] as $default ) {
                    if ( ! is_string( $default ) || ! in_array( $default, $options, true ) || in_array( $default, $defaults, true ) ) return new WP_Error( 'schema_default', __( 'Checkbox defaults must be a list of available choices.', 'formvoro' ) );
                    $defaults[] = $default;
                }
                if ( $defaults ) $item['default_values'] = $defaults;
            }
        }
        if ( isset( $field['condition'] ) ) {
            $condition = $field['condition'];
            if ( ! is_array( $condition ) || ! isset( $condition['field'], $condition['equals'] ) || ! is_string( $condition['field'] ) || ! is_string( $condition['equals'] ) ) return new WP_Error( 'schema_condition', __( 'The field condition is invalid.', 'formvoro' ) );
            $parent = $condition['field']; $expected = $condition['equals'];
            if ( ! isset( $seen[$parent] ) || ! in_array( $seen[$parent]['type'], array( 'select', 'radio' ), true ) || isset( $seen[$parent]['condition'] ) || ! in_array( $expected, $seen[$parent]['options'], true ) ) return new WP_Error( 'schema_condition', __( 'A condition must match an earlier, unconditional choice field.', 'formvoro' ) );
            $item['condition'] = array( 'field' => $parent, 'equals' => $expected );
        }
        $seen[$id] = $item; $result[] = $item;
    }
    return $result;
}

/** Default schema preserves the fields and names used by the existing contact page. */
function showne_contact_default_schema() {
    return array(
        array( 'id' => 'name', 'type' => 'text', 'label' => __( 'Your name', 'formvoro' ), 'placeholder' => __( 'Your name', 'formvoro' ), 'required' => true ),
        array( 'id' => 'email', 'type' => 'email', 'label' => __( 'Email address', 'formvoro' ), 'placeholder' => __( 'Email address', 'formvoro' ), 'required' => true ),
        array( 'id' => 'subject', 'type' => 'text', 'label' => __( 'Subject', 'formvoro' ), 'placeholder' => __( 'Subject', 'formvoro' ), 'required' => true ),
        array( 'id' => 'message', 'type' => 'textarea', 'label' => __( 'Message', 'formvoro' ), 'placeholder' => __( 'Write your message', 'formvoro' ), 'required' => true ),
        array( 'id' => 'attachment', 'type' => 'file', 'label' => __( 'Attachment', 'formvoro' ), 'placeholder' => '', 'required' => false ),
        array( 'id' => 'consent', 'type' => 'consent', 'label' => __( 'I agree to the', 'formvoro' ), 'placeholder' => '', 'required' => true ),
    );
}
function showne_contact_get_schema() {
    $schema = showne_contact_option( 'showne_contact_form_schema', null );
    $validated = is_array( $schema ) ? showne_contact_validate_config( $schema ) : null;
    return is_array( $validated ) ? $validated : showne_contact_default_schema();
}
function showne_contact_validate_config( $schema ) {
    $validated = showne_contact_validate_schema( $schema );
    if ( is_wp_error( $validated ) ) return $validated;
    $required = array( 'name' => 'text', 'email' => 'email', 'subject' => 'text', 'message' => 'textarea', 'consent' => 'consent' );
    $seen = array(); $files = 0;
    foreach ( $validated as $field ) {
        $seen[$field['id']] = $field;
        if ( 'file' === $field['type'] ) $files++;
        if ( isset( $field['condition'] ) && in_array( $field['id'], array( 'name', 'email', 'subject', 'message', 'consent', 'attachment' ), true ) ) return new WP_Error( 'schema_condition', __( 'Core fields cannot be conditional.', 'formvoro' ) );
        if ( in_array( $field['id'], array( 'website', 'action', '_wpnonce' ), true ) ) return new WP_Error( 'schema_reserved', __( 'A field uses a reserved identifier.', 'formvoro' ) );
        if ( 'attachment' === $field['id'] && 'file' !== $field['type'] ) return new WP_Error( 'schema_file', __( 'Attachment must be a file field.', 'formvoro' ) );
        if ( 'file' === $field['type'] && 'attachment' !== $field['id'] ) return new WP_Error( 'schema_file', __( 'The file field must use the attachment identifier.', 'formvoro' ) );
        if ( 'consent' === $field['type'] && 'consent' !== $field['id'] ) return new WP_Error( 'schema_consent', __( 'Only the existing privacy consent field is supported.', 'formvoro' ) );
    }
    foreach ( $required as $id => $type ) if ( ! isset( $seen[$id] ) || $type !== $seen[$id]['type'] || ( 'subject' !== $id && ! $seen[$id]['required'] ) ) return new WP_Error( 'schema_core', __( 'Name, email, message and consent are required; the subject field must be present.', 'formvoro' ) );
    if ( $files > 1 ) return new WP_Error( 'schema_file', __( 'Only one file field is supported.', 'formvoro' ) );
    return $validated;
}
add_action( 'rest_api_init', function () {
    register_rest_route( 'showne-contact/v1', '/config', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () { return rest_ensure_response( array( 'fields' => showne_contact_get_schema(), 'success_message' => showne_contact_success_message(), 'submit_label' => showne_contact_submit_label() ) ); } ) );
} );
