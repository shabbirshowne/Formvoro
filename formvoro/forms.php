<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'init', function () {
    register_post_type( 'formvoro_form', array(
        'labels' => array( 'name' => __( 'Additional forms', 'formvoro' ), 'singular_name' => __( 'Form', 'formvoro' ), 'add_new_item' => __( 'Add form', 'formvoro' ), 'edit_item' => __( 'Edit form', 'formvoro' ) ),
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'edit.php?post_type=showne_message', 'show_in_rest' => false,
        'supports' => array( 'title' ), 'capability_type' => 'post', 'map_meta_cap' => true,
        'capabilities' => array( 'edit_posts' => 'manage_options', 'edit_others_posts' => 'manage_options', 'edit_private_posts' => 'manage_options', 'publish_posts' => 'manage_options', 'read_private_posts' => 'manage_options', 'delete_posts' => 'manage_options', 'delete_others_posts' => 'manage_options', 'delete_private_posts' => 'manage_options', 'delete_published_posts' => 'manage_options' ),
    ) );
} );
function showne_contact_form_schema_for_id( $id ) {
    $post = get_post( $id );
    if ( ! $post || 'formvoro_form' !== $post->post_type || 'publish' !== $post->post_status ) return null;
    $schema = get_post_meta( $id, '_formvoro_schema', true );
    $validated = showne_contact_validate_config( $schema );
    return is_array( $validated ) ? $validated : null;
}
add_action( 'rest_api_init', function () {
    register_rest_route( 'showne-contact/v1', '/forms/(?P<id>\d+)/submit', array(
        'methods' => 'POST', 'permission_callback' => '__return_true',
        'callback' => function ( WP_REST_Request $request ) {
            $id = absint( $request->get_url_params()['id'] ?? 0 ); $schema = showne_contact_form_schema_for_id( $id );
            if ( ! $schema ) return new WP_Error( 'form_unavailable', __( 'This form is unavailable.', 'formvoro' ), array( 'status' => 404 ) );
            return showne_contact_process( $request, $schema, $id );
        },
    ) );
} );
add_shortcode( 'formvoro', function ( $attributes ) {
    $attributes = shortcode_atts( array( 'id' => 0 ), $attributes, 'formvoro' );
    $id = absint( $attributes['id'] ); $schema = showne_contact_form_schema_for_id( $id );
    if ( ! $schema ) return '<p>' . esc_html__( 'This form is unavailable.', 'formvoro' ) . '</p>';
    wp_enqueue_script( 'formvoro-frontend', plugins_url( 'forms.js', __FILE__ ), array( 'wp-i18n' ), '1.0.0', true );
    wp_set_script_translations( 'formvoro-frontend', 'formvoro', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_enqueue_style( 'formvoro-frontend', plugins_url( 'forms.css', __FILE__ ), array(), '1.0.0' );
    $instance = wp_unique_id( 'formvoro-' . $id . '-' );
    ob_start();
    ?>
    <form class="formvoro-form" method="post" data-endpoint="<?php echo esc_url( rest_url( 'showne-contact/v1/forms/' . $id . '/submit' ) ); ?>" data-success-message="<?php echo esc_attr( showne_contact_success_message() ); ?>" enctype="multipart/form-data">
        <?php foreach ( $schema as $field ) : $field_id = $instance . $field['id']; $required = ! empty( $field['required'] ); ?>
            <?php if ( 'hidden' === $field['type'] ) : ?><input type="hidden" name="<?php echo esc_attr( $field['id'] ); ?>" value="<?php echo esc_attr( $field['default_value'] ?? '' ); ?>"><?php continue; endif; ?>
            <div class="formvoro-field<?php echo esc_attr( isset( $field['width'] ) && 'half' === $field['width'] ? ' formvoro-field-half' : '' ); ?>" <?php if ( isset( $field['condition'] ) ) : ?>data-condition-field="<?php echo esc_attr( $field['condition']['field'] ); ?>" data-condition-equals="<?php echo esc_attr( $field['condition']['equals'] ); ?>" hidden<?php endif; ?>>
            <?php if ( 'consent' === $field['type'] ) : ?>
                <label class="formvoro-consent"><input type="checkbox" name="consent" value="1" required><span><?php echo esc_html( $field['label'] ); ?> <?php $policy = get_privacy_policy_url(); if ( $policy ) : ?><a href="<?php echo esc_url( $policy ); ?>"><?php esc_html_e( 'Privacy Policy', 'formvoro' ); ?></a><?php else : echo esc_html__( 'privacy policy', 'formvoro' ); endif; ?></span></label>
            <?php elseif ( 'file' === $field['type'] ) : ?>
                <label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $field['label'] ); ?> <?php esc_html_e( '(PDF, PNG, JPEG; max 1 MB)', 'formvoro' ); ?></label><input id="<?php echo esc_attr( $field_id ); ?>" name="attachment" type="file" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" <?php echo $required ? 'required' : ''; ?>>
            <?php elseif ( in_array( $field['type'], array( 'radio', 'checkbox' ), true ) ) : ?>
                <fieldset data-formvoro-required="<?php echo $required ? '1' : '0'; ?>" <?php if ( ! empty( $field['description'] ) ) : ?>aria-describedby="<?php echo esc_attr( $field_id . '-help' ); ?>"<?php endif; ?>><legend><?php echo esc_html( $field['label'] ); ?><?php echo $required ? ' *' : ''; ?></legend><?php foreach ( $field['options'] as $option ) : ?><label><input type="<?php echo esc_attr( $field['type'] ); ?>" name="<?php echo esc_attr( $field['id'] . ( 'checkbox' === $field['type'] ? '[]' : '' ) ); ?>" value="<?php echo esc_attr( $option ); ?>" <?php echo $required && 'radio' === $field['type'] ? 'required' : ''; ?> <?php if ( 'radio' === $field['type'] ) checked( $field['default_value'] ?? '', $option ); else checked( in_array( $option, $field['default_values'] ?? array(), true ) ); ?>> <?php echo esc_html( $option ); ?></label><?php endforeach; ?></fieldset>
            <?php elseif ( 'select' === $field['type'] ) : ?>
                <label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $field['label'] ); ?><?php echo $required ? ' *' : ''; ?></label><select id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field['id'] ); ?>" <?php if ( ! empty( $field['description'] ) ) : ?>aria-describedby="<?php echo esc_attr( $field_id . '-help' ); ?>"<?php endif; ?> <?php echo $required ? 'required' : ''; ?>><option value=""><?php esc_html_e( 'Select an option', 'formvoro' ); ?></option><?php foreach ( $field['options'] as $option ) : ?><option value="<?php echo esc_attr( $option ); ?>" <?php selected( $field['default_value'] ?? '', $option ); ?>><?php echo esc_html( $option ); ?></option><?php endforeach; ?></select>
            <?php elseif ( 'textarea' === $field['type'] ) : ?>
                <label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $field['label'] ); ?><?php echo $required ? ' *' : ''; ?></label><textarea id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field['id'] ); ?>" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>" maxlength="<?php echo esc_attr( 'message' === $field['id'] ? 10000 : ( $field['max_length'] ?? 2000 ) ); ?>" <?php if ( ! empty( $field['description'] ) ) : ?>aria-describedby="<?php echo esc_attr( $field_id . '-help' ); ?>"<?php endif; ?> <?php echo $required ? 'required' : ''; ?>><?php echo esc_textarea( $field['default_value'] ?? '' ); ?></textarea>
            <?php else : $input_type = 'phone' === $field['type'] ? 'tel' : $field['type']; ?>
                <?php $core_limits = array( 'name' => 150, 'email' => 254, 'subject' => 200 ); $max_length = $core_limits[$field['id']] ?? ( $field['max_length'] ?? 2000 ); ?>
                <label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $field['label'] ); ?><?php echo $required ? ' *' : ''; ?></label><input id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field['id'] ); ?>" type="<?php echo esc_attr( $input_type ); ?>" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>" value="<?php echo esc_attr( $field['default_value'] ?? '' ); ?>" maxlength="<?php echo esc_attr( $max_length ); ?>" <?php if ( ! empty( $field['description'] ) ) : ?>aria-describedby="<?php echo esc_attr( $field_id . '-help' ); ?>"<?php endif; ?> <?php echo $required ? 'required' : ''; ?>>
            <?php endif; ?>
            <?php if ( ! empty( $field['description'] ) ) : ?><p class="formvoro-field-help" id="<?php echo esc_attr( $field_id . '-help' ); ?>"><?php echo esc_html( $field['description'] ); ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="formvoro-honeypot" aria-hidden="true"><label><?php esc_html_e( 'Leave empty', 'formvoro' ); ?><input name="website" tabindex="-1" autocomplete="off"></label></div>
        <button type="submit" disabled><?php echo esc_html( showne_contact_submit_label() ); ?></button><p class="formvoro-status" role="status" aria-live="polite"></p><noscript><?php esc_html_e( 'JavaScript is required to submit this form.', 'formvoro' ); ?></noscript>
    </form>
    <?php
    return ob_get_clean();
} );

add_action( 'admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    if ( ! $screen || 'formvoro_form' !== $screen->post_type || 'post' !== $screen->base ) return;
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
    $schema = $post_id ? get_post_meta( $post_id, '_formvoro_schema', true ) : null;
    if ( ! is_array( $schema ) || is_wp_error( showne_contact_validate_config( $schema ) ) ) $schema = showne_contact_default_schema();
    wp_enqueue_script( 'showne-contact-builder', plugins_url( 'builder-admin.js', __FILE__ ), array( 'wp-i18n' ), '1.0.0', true );
    wp_set_script_translations( 'showne-contact-builder', 'formvoro', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_localize_script( 'showne-contact-builder', 'showneBuilder', array( 'fields' => $schema, 'submitLabel' => showne_contact_submit_label() ) );
    wp_enqueue_style( 'showne-contact-admin', plugins_url( 'admin.css', __FILE__ ), array(), '1.1.12' );
} );
add_action( 'add_meta_boxes_formvoro_form', function () {
    add_meta_box( 'formvoro_form_fields', __( 'Form fields', 'formvoro' ), function ( $post ) {
        wp_nonce_field( 'formvoro_form_save_' . $post->ID, 'formvoro_form_nonce' );
        echo '<p>' . esc_html__( 'Name, email, message and consent remain required. The subject can be optional.', 'formvoro' ) . '</p><input type="hidden" name="formvoro_schema" id="showne-builder-schema"><div id="showne-builder-fields"></div><p><button type="button" class="button" id="showne-builder-add">' . esc_html__( 'Add field', 'formvoro' ) . '</button></p><p id="showne-builder-error" role="alert"></p><noscript>' . esc_html__( 'JavaScript is required to edit the fields.', 'formvoro' ) . '</noscript>';
        if ( $post->ID && 'auto-draft' !== $post->post_status ) { echo '<p><strong>' . esc_html__( 'Shortcode:', 'formvoro' ) . '</strong> '; showne_contact_form_shortcode_control( $post->ID ); echo '</p><p>' . esc_html__( 'Only published forms accept submissions. Moving a form to Trash does not delete its existing messages.', 'formvoro' ) . '</p>'; }
    }, 'formvoro_form', 'normal', 'high' );
} );
add_action( 'save_post_formvoro_form', function ( $post_id, $post ) {
    static $updating = false;
    if ( $updating || wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) return;
    if ( ! isset( $_POST['formvoro_form_nonce'] ) || ! is_string( $_POST['formvoro_form_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['formvoro_form_nonce'] ) ), 'formvoro_form_save_' . $post_id ) ) return;
    // Preserve the JSON until it is decoded and passed through schema validation below.
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $raw = isset( $_POST['formvoro_schema'] ) && is_string( $_POST['formvoro_schema'] ) ? wp_unslash( $_POST['formvoro_schema'] ) : '';
    $schema = showne_contact_validate_config( strlen( $raw ) <= 60000 ? json_decode( $raw, true ) : null );
    if ( is_wp_error( $schema ) ) {
        set_transient( 'formvoro_form_error_' . get_current_user_id(), __( 'Invalid fields. Check identifiers and choice options; the previous valid configuration was kept.', 'formvoro' ), 60 );
        $old = get_post_meta( $post_id, '_formvoro_schema', true );
        if ( 'publish' === $post->post_status && ( ! is_array( $old ) || is_wp_error( showne_contact_validate_config( $old ) ) ) ) {
            $updating = true; wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) ); $updating = false;
        }
        return;
    }
    $saved = update_post_meta( $post_id, '_formvoro_schema', wp_slash( $schema ) );
    if ( false === $saved && get_post_meta( $post_id, '_formvoro_schema', true ) !== $schema ) {
        set_transient( 'formvoro_form_error_' . get_current_user_id(), __( 'The form fields could not be saved. Check the previous configuration and try again.', 'formvoro' ), 60 );
        $old = get_post_meta( $post_id, '_formvoro_schema', true );
        if ( 'publish' === $post->post_status && ( ! is_array( $old ) || is_wp_error( showne_contact_validate_config( $old ) ) ) ) {
            $updating = true; wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) ); $updating = false;
        }
    }
}, 10, 2 );
add_action( 'admin_notices', function () {
    $screen = get_current_screen();
    if ( ! $screen || 'formvoro_form' !== $screen->post_type ) return;
    $key = 'formvoro_form_error_' . get_current_user_id(); $message = get_transient( $key );
    if ( $message ) { delete_transient( $key ); echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>'; }
} );
add_filter( 'manage_formvoro_form_posts_columns', function ( $columns ) {
    return array( 'cb' => $columns['cb'], 'title' => __( 'Form', 'formvoro' ), 'formvoro_id' => __( 'Form ID', 'formvoro' ), 'formvoro_submissions' => __( 'Submissions', 'formvoro' ), 'formvoro_shortcode' => __( 'Shortcode', 'formvoro' ), 'formvoro_modified' => __( 'Last modified', 'formvoro' ), 'date' => __( 'Date', 'formvoro' ) );
} );
/** Count private submissions for the displayed forms in one bounded query. */
function showne_contact_form_submission_counts( $ids ) {
    global $wpdb;
    $ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
    if ( ! $ids ) return array();
    $ids = array_slice( $ids, 0, 999 );
    $placeholders = implode( ',', array_fill( 0, count( $ids ), '%s' ) );
    $params = array_merge( array( 'showne_message', 'private', '_formvoro_form_id' ), array_map( 'strval', $ids ) );
    // Count distinct private messages for only the forms on this screen; live inbox counts must not use stale cache.
    // The interpolated list contains only generated %s placeholders; every value is passed to prepare as an array.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
    $rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.meta_value AS form_id, COUNT(DISTINCT p.ID) AS total FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type = %s AND p.post_status = %s AND m.meta_key = %s AND m.meta_value IN ($placeholders) GROUP BY m.meta_value", $params ), ARRAY_A );
    if ( null === $rows || '' !== $wpdb->last_error ) return null;
    $counts = array_fill_keys( $ids, 0 );
    foreach ( $rows as $row ) if ( isset( $counts[(int) $row['form_id']] ) ) $counts[(int) $row['form_id']] = (int) $row['total'];
    return $counts;
}
add_action( 'manage_formvoro_form_posts_custom_column', function ( $column, $id ) {
    if ( 'formvoro_shortcode' === $column ) showne_contact_form_shortcode_control( $id );
    if ( 'formvoro_id' === $column ) echo esc_html( $id );
    if ( 'formvoro_modified' === $column ) echo esc_html( get_post_modified_time( get_option( 'date_format' ), false, $id ) );
    if ( 'formvoro_submissions' === $column ) {
        global $wp_query;
        static $counts = null, $loaded = false;
        if ( ! $loaded ) {
            $loaded = true; $ids = array();
            if ( isset( $wp_query->posts ) && is_array( $wp_query->posts ) ) foreach ( $wp_query->posts as $post ) if ( $post instanceof WP_Post && 'formvoro_form' === $post->post_type ) $ids[] = $post->ID;
            if ( ! $ids ) $ids[] = $id;
            $counts = showne_contact_form_submission_counts( $ids );
        }
        if ( ! is_array( $counts ) || ! array_key_exists( (int) $id, $counts ) ) { echo esc_html__( 'Unavailable', 'formvoro' ); return; }
        $url = add_query_arg( array( 'post_type' => 'showne_message', 'formvoro_form' => absint( $id ) ), admin_url( 'edit.php' ) );
        echo '<a href="' . esc_url( $url ) . '">' . esc_html( number_format_i18n( $counts[(int) $id] ) ) . '</a>';
    }
}, 10, 2 );

function showne_contact_message_form_name( $message_id ) {
    $id = absint( get_post_meta( $message_id, '_formvoro_form_id', true ) );
    if ( ! $id ) return __( 'Contact', 'formvoro' );
    $form = get_post( $id );
    /* translators: %d: ID of a deleted form. */
    return $form && 'formvoro_form' === $form->post_type ? get_the_title( $form ) : sprintf( __( 'Deleted form #%d', 'formvoro' ), $id );
}
add_filter( 'manage_showne_message_posts_columns', function ( $columns ) {
    $result = array();
    foreach ( $columns as $key => $label ) { $result[$key] = $label; if ( 'showne_sender' === $key ) $result['formvoro_form'] = __( 'Form', 'formvoro' ); }
    return $result;
}, 20 );
add_action( 'manage_showne_message_posts_custom_column', function ( $column, $id ) {
    if ( 'formvoro_form' === $column ) echo esc_html( showne_contact_message_form_name( $id ) );
}, 10, 2 );
add_action( 'admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    if ( ! $screen || ! ( ( 'formvoro_form' === $screen->post_type && in_array( $screen->base, array( 'post', 'edit' ), true ) ) || ( 'showne_message' === $screen->post_type && 'post' === $screen->base ) ) ) return;
    wp_enqueue_script( 'formvoro-admin-forms', plugins_url( 'forms-admin.js', __FILE__ ), array( 'wp-i18n' ), '1.0.0', true );
    wp_set_script_translations( 'formvoro-admin-forms', 'formvoro', plugin_dir_path( __FILE__ ) . 'languages' );
    wp_enqueue_style( 'showne-contact-admin', plugins_url( 'admin.css', __FILE__ ), array(), '1.1.12' );
} );
function showne_contact_form_shortcode_control( $id ) {
    $value = '[formvoro id="' . absint( $id ) . '"]';
    echo '<span class="formvoro-shortcode"><input type="text" readonly value="' . esc_attr( $value ) . '" aria-label="' . esc_attr__( 'Shortcode', 'formvoro' ) . '"><button type="button" class="button formvoro-copy-shortcode">' . esc_html__( 'Copy', 'formvoro' ) . '</button><span class="formvoro-copy-status" aria-live="polite"></span></span>';
}
add_filter( 'manage_formvoro_form_posts_columns', function ( $columns ) {
    $columns['formvoro_status'] = __( 'Status', 'formvoro' );
    return $columns;
}, 20 );
add_action( 'manage_formvoro_form_posts_custom_column', function ( $column, $id ) {
    if ( 'formvoro_status' === $column ) echo 'publish' === get_post_status( $id ) ? esc_html__( 'Enabled', 'formvoro' ) : esc_html__( 'Disabled', 'formvoro' );
}, 10, 2 );
add_filter( 'post_row_actions', function ( $actions, $post ) {
    if ( 'formvoro_form' !== $post->post_type || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $post->ID ) ) return $actions;
    $url = add_query_arg( array( 'page' => 'showne-contact-duplicate', 'form_id' => $post->ID ), admin_url( 'admin.php' ) );
    $actions['formvoro_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'formvoro' ) . '</a>';
    $export = wp_nonce_url( add_query_arg( array( 'action' => 'formvoro_export_form', 'form_id' => $post->ID ), admin_url( 'admin-post.php' ) ), 'formvoro_export_form_' . $post->ID );
    $actions['formvoro_export'] = '<a href="' . esc_url( $export ) . '">' . esc_html__( 'Export form', 'formvoro' ) . '</a>';
    if ( in_array( $post->post_status, array( 'publish', 'draft' ), true ) ) {
        $actions['formvoro_preview'] = '<a href="' . esc_url( get_edit_post_link( $post->ID, 'raw' ) . '#formvoro-preview' ) . '">' . esc_html__( 'Preview', 'formvoro' ) . '</a>';
        $url = add_query_arg( array( 'page' => 'formvoro-form-status', 'form_id' => $post->ID ), admin_url( 'admin.php' ) );
        $actions['formvoro_status'] = '<a href="' . esc_url( $url ) . '">' . esc_html( 'publish' === $post->post_status ? __( 'Disable', 'formvoro' ) : __( 'Enable', 'formvoro' ) ) . '</a>';
    }
    return $actions;
}, 10, 2 );
/** Export a single form without submissions, settings, or attachments. */
add_action( 'admin_post_formvoro_export_form', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    // The form identifier selects a read-only download; nonce and object permissions are verified below.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
    check_admin_referer( 'formvoro_export_form_' . $id );
    $post = get_post( $id );
    if ( ! $post || 'formvoro_form' !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) wp_die( esc_html__( 'Form unavailable.', 'formvoro' ), '', array( 'response' => 404 ) );
    $schema = showne_contact_validate_config( get_post_meta( $id, '_formvoro_schema', true ) );
    if ( is_wp_error( $schema ) ) wp_die( esc_html__( 'This form does not have a valid configuration.', 'formvoro' ), '', array( 'response' => 400 ) );
    nocache_headers();
    header( 'Content-Type: application/json; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="formvoro-form-' . absint( $id ) . '.json"' );
    // JSON is a download and must not be HTML-escaped.
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo wp_json_encode( array( 'format' => 'formvoro-form', 'version' => 1, 'name' => $post->post_title, 'schema' => $schema ), JSON_PRETTY_PRINT );
    exit;
} );
/** Validate an imported form and create a new disabled draft. */
function showne_contact_import_form_document( $document ) {
    if ( ! current_user_can( 'manage_options' ) ) return new WP_Error( 'formvoro_forbidden', __( 'Access denied.', 'formvoro' ) );
    if ( ! is_array( $document ) || ( $document['format'] ?? '' ) !== 'formvoro-form' || ( $document['version'] ?? null ) !== 1 || ! isset( $document['name'], $document['schema'] ) || ! is_string( $document['name'] ) ) return new WP_Error( 'formvoro_invalid', __( 'Invalid form file.', 'formvoro' ) );
    $name = sanitize_text_field( $document['name'] );
    if ( '' === $name || mb_strlen( $name ) > 150 ) return new WP_Error( 'formvoro_invalid', __( 'The form name is invalid.', 'formvoro' ) );
    $schema = showne_contact_validate_config( $document['schema'] );
    if ( is_wp_error( $schema ) ) return $schema;
    $id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'draft', 'post_title' => wp_slash( $name ) ), true );
    if ( is_wp_error( $id ) || ! $id ) return new WP_Error( 'formvoro_import_failed', __( 'The form could not be created.', 'formvoro' ) );
    if ( ! add_post_meta( $id, '_formvoro_schema', wp_slash( $schema ), true ) ) {
        wp_delete_post( $id, true );
        return new WP_Error( 'formvoro_import_failed', __( 'The form configuration could not be saved.', 'formvoro' ) );
    }
    return $id;
}
add_action( 'admin_post_formvoro_import_form', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'formvoro_import_form' );
    // Validate the actual uploaded temporary file and bound its size before reading it.
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $file = isset( $_FILES['form_file'] ) && is_array( $_FILES['form_file'] ) ? $_FILES['form_file'] : array();
    if ( ! isset( $file['error'], $file['tmp_name'], $file['size'] ) || UPLOAD_ERR_OK !== $file['error'] || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) || (int) $file['size'] < 1 || (int) $file['size'] > 131072 ) wp_die( esc_html__( 'Invalid form file.', 'formvoro' ), '', array( 'response' => 400 ) );
    $raw = file_get_contents( $file['tmp_name'], false, null, 0, 131073 );
    if ( false === $raw || strlen( $raw ) !== (int) $file['size'] || strlen( $raw ) > 131072 ) wp_die( esc_html__( 'Invalid form file.', 'formvoro' ), '', array( 'response' => 400 ) );
    $result = showne_contact_import_form_document( json_decode( $raw, true ) );
    if ( is_wp_error( $result ) ) wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) );
    wp_safe_redirect( get_edit_post_link( $result, 'raw' ) );
    exit;
} );
/** Switch a form between published and draft while preserving its submissions. */
function showne_contact_set_form_enabled( $id, $enabled ) {
    $post = get_post( $id );
    if ( ! current_user_can( 'manage_options' ) || ! $post || 'formvoro_form' !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) return new WP_Error( 'formvoro_forbidden', __( 'Form unavailable.', 'formvoro' ) );
    $expected = $enabled ? 'draft' : 'publish';
    if ( $expected !== $post->post_status ) return new WP_Error( 'formvoro_status_changed', __( 'The form status changed. Refresh the forms list and try again.', 'formvoro' ) );
    if ( $enabled && is_wp_error( showne_contact_validate_config( get_post_meta( $id, '_formvoro_schema', true ) ) ) ) return new WP_Error( 'formvoro_invalid_schema', __( 'This form does not have a valid configuration.', 'formvoro' ) );
    $result = wp_update_post( array( 'ID' => $id, 'post_status' => $enabled ? 'publish' : 'draft' ), true );
    if ( is_wp_error( $result ) || ! $result || get_post_status( $id ) !== ( $enabled ? 'publish' : 'draft' ) ) return new WP_Error( 'formvoro_update_failed', __( 'The form status could not be changed.', 'formvoro' ) );
    return true;
}
add_action( 'admin_menu', function () {
    add_submenu_page( null, __( 'Change form status', 'formvoro' ), __( 'Change form status', 'formvoro' ), 'manage_options', 'formvoro-form-status', function () {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
        // Read-only navigation; the state-changing action below requires a nonce.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
        $post = get_post( $id );
        if ( ! $post || 'formvoro_form' !== $post->post_type || ! current_user_can( 'edit_post', $id ) || ! in_array( $post->post_status, array( 'draft', 'publish' ), true ) ) wp_die( esc_html__( 'Form unavailable.', 'formvoro' ), '', array( 'response' => 404 ) );
        $enable = 'draft' === $post->post_status;
        echo '<div class="wrap"><h1>' . esc_html( $enable ? __( 'Enable form', 'formvoro' ) : __( 'Disable form', 'formvoro' ) ) . '</h1><p>' . esc_html( $enable ? __( 'This form will accept new submissions after it is enabled.', 'formvoro' ) : __( 'This form will stop accepting new submissions. Existing messages will be kept.', 'formvoro' ) ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'formvoro_form_status' );
        echo '<input type="hidden" name="action" value="formvoro_form_status"><input type="hidden" name="form_id" value="' . esc_attr( $id ) . '"><input type="hidden" name="enable" value="' . esc_attr( $enable ? '1' : '0' ) . '">';
        submit_button( $enable ? __( 'Enable form', 'formvoro' ) : __( 'Disable form', 'formvoro' ) );
        echo '</form><p><a href="' . esc_url( admin_url( 'edit.php?post_type=formvoro_form' ) ) . '">' . esc_html__( 'Back to forms', 'formvoro' ) . '</a></p></div>';
    } );
} );
add_action( 'admin_post_formvoro_form_status', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'formvoro_form_status' );
    $id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
    $requested = isset( $_POST['enable'] ) && is_string( $_POST['enable'] ) ? sanitize_text_field( wp_unslash( $_POST['enable'] ) ) : '';
    if ( ! in_array( $requested, array( '0', '1' ), true ) ) wp_die( esc_html__( 'Invalid form status.', 'formvoro' ), '', array( 'response' => 400 ) );
    $enabled = '1' === $requested;
    $result = showne_contact_set_form_enabled( $id, $enabled );
    if ( is_wp_error( $result ) ) wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) );
    wp_safe_redirect( admin_url( 'edit.php?post_type=formvoro_form' ) ); exit;
} );
add_action( 'admin_menu', function () {
    add_submenu_page( null, __( 'Duplicate form', 'formvoro' ), __( 'Duplicate form', 'formvoro' ), 'manage_options', 'showne-contact-duplicate', function () {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
        // Read-only admin navigation or display filter; no state is changed by this parameter.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
        if ( ! $id || 'formvoro_form' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) wp_die( esc_html__( 'Form unavailable.', 'formvoro' ), '', array( 'response' => 404 ) );
        echo '<div class="wrap"><h1>' . esc_html__( 'Duplicate form', 'formvoro' ) . '</h1><p>' . esc_html__( 'A disabled draft copy will be created. Existing messages are not copied or modified.', 'formvoro' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'formvoro_duplicate' );
        echo '<input type="hidden" name="action" value="formvoro_duplicate"><input type="hidden" name="form_id" value="' . esc_attr( $id ) . '">';
        submit_button( __( 'Create draft copy', 'formvoro' ) ); echo '</form><p><a href="' . esc_url( admin_url( 'edit.php?post_type=formvoro_form' ) ) . '">' . esc_html__( 'Back to forms', 'formvoro' ) . '</a></p></div>';
    } );
} );
add_action( 'admin_post_formvoro_duplicate', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'formvoro_duplicate' );
    $id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
    $post = get_post( $id );
    if ( ! $post || 'formvoro_form' !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) wp_die( esc_html__( 'Form unavailable.', 'formvoro' ), '', array( 'response' => 404 ) );
    $schema = showne_contact_validate_config( get_post_meta( $id, '_formvoro_schema', true ) );
    if ( is_wp_error( $schema ) ) wp_die( esc_html__( 'This form does not have a valid configuration.', 'formvoro' ), '', array( 'response' => 400 ) );
    $copy = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'draft', 'post_title' => wp_slash( $post->post_title . ' (copy)' ) ), true );
    if ( is_wp_error( $copy ) || ! $copy ) wp_die( esc_html__( 'The draft copy could not be created.', 'formvoro' ), '', array( 'response' => 500 ) );
    if ( ! add_post_meta( $copy, '_formvoro_schema', wp_slash( $schema ), true ) ) { wp_delete_post( $copy, true ); wp_die( esc_html__( 'The draft copy could not be saved.', 'formvoro' ), '', array( 'response' => 500 ) ); }
    wp_safe_redirect( get_edit_post_link( $copy, 'raw' ) ); exit;
} );
