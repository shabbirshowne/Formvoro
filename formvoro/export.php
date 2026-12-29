<?php
if ( ! defined( 'ABSPATH' ) ) exit;
function showne_contact_export_form() {
    echo '<form class="formvoro-export" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><fieldset><legend>' . esc_html__( 'Export messages', 'formvoro' ) . '</legend><p class="formvoro-export-help">' . esc_html__( 'Choose filters and a format for your download.', 'formvoro' ) . '</p><input type="hidden" name="action" value="showne_contact_export">';
    wp_nonce_field( 'showne_contact_export' );
    echo '<div class="formvoro-export-grid"><label><span>' . esc_html__( 'From', 'formvoro' ) . '</span><input type="date" name="date_from"></label><label><span>' . esc_html__( 'To', 'formvoro' ) . '</span><input type="date" name="date_to"></label><label><span>' . esc_html__( 'Status', 'formvoro' ) . '</span><select name="filter_status"><option value="">' . esc_html__( 'All statuses', 'formvoro' ) . '</option>';
    foreach ( showne_contact_message_status_labels() as $status => $label ) echo '<option value="' . esc_attr( $status ) . '">' . esc_html( $label ) . '</option>';
    echo '</select></label><label><span>' . esc_html__( 'Form', 'formvoro' ) . '</span><select name="filter_form"><option value="">' . esc_html__( 'All forms', 'formvoro' ) . '</option><option value="contact">' . esc_html__( 'Contact', 'formvoro' ) . '</option>';
    $forms = get_posts( array( 'post_type' => 'formvoro_form', 'post_status' => array( 'publish', 'draft', 'private', 'trash' ), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
    foreach ( $forms as $form ) echo '<option value="' . esc_attr( (string) $form->ID ) . '">' . esc_html( get_the_title( $form ) ?: __( 'Untitled form', 'formvoro' ) ) . '</option>';
    echo '</select></label><label><span>' . esc_html__( 'Format', 'formvoro' ) . '</span><select name="format"><option value="csv">CSV</option><option value="json">JSON</option></select></label><button class="button formvoro-export-submit" type="submit">' . esc_html__( 'Download export', 'formvoro' ) . '</button></div></fieldset></form>';
}
function showne_contact_export_cell( $value ) {
    $value = (string) $value;
    // A malformed UTF-8 byte must not bypass formula protection when the /u check fails.
    $unicode_formula = preg_match( '/^[\s\x{FEFF}\p{Z}\x00-\x1f]*[=+@\-]/u', $value );
    $byte_formula = preg_match( '/^(?:[\x00-\x20]|\xEF\xBB\xBF)*[=+@\-]/', $value );
    $leading_control = preg_match( '/^[\t\r\n]/', $value );
    return ( 1 === $unicode_formula || 1 === $byte_formula || 1 === $leading_control ) ? "'" . $value : $value;
}
function showne_contact_export_date( $value ) {
    if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $value ) ) return '';
    $d = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
    return $d && $d->format( 'Y-m-d' ) === $value ? $value : '';
}
add_action( 'admin_post_showne_contact_export', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'showne_contact_export' );
    $format = isset( $_POST['format'] ) && 'json' === $_POST['format'] ? 'json' : 'csv';
    $raw_from = isset( $_POST['date_from'] ) && is_string( $_POST['date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) : '';
    $raw_to = isset( $_POST['date_to'] ) && is_string( $_POST['date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) : '';
    $from = showne_contact_export_date( $raw_from );
    $to = showne_contact_export_date( $raw_to );
    if ( ( '' !== $raw_from && ! $from ) || ( '' !== $raw_to && ! $to ) || ( $from && $to && $from > $to ) ) wp_die( esc_html__( 'Invalid date range.', 'formvoro' ), '', array( 'response' => 400 ) );
    $status = isset( $_POST['filter_status'] ) && is_string( $_POST['filter_status'] ) ? sanitize_key( wp_unslash( $_POST['filter_status'] ) ) : '';
    if ( $status && ! in_array( $status, array( 'new', 'read', 'replied', 'resolved', 'archived', 'spam' ), true ) ) wp_die( esc_html__( 'Invalid status.', 'formvoro' ), '', array( 'response' => 400 ) );
    // Date and ID together give deterministic pagination and let the database choose the metadata index.
    $args = array( 'post_type' => 'showne_message', 'post_status' => 'private', 'posts_per_page' => 100, 'orderby' => array( 'date' => 'ASC', 'ID' => 'ASC' ) );
    if ( $from || $to ) { $range = array( 'inclusive' => true ); if ( $from ) $range['after'] = $from . ' 00:00:00'; if ( $to ) $range['before'] = $to . ' 23:59:59'; $args['date_query'] = array( $range ); }
    $meta = array( 'relation' => 'AND' );
    if ( $status ) $meta[] = 'new' === $status ? array( 'relation' => 'OR', array( 'key' => '_showne_status', 'value' => 'new' ), array( 'key' => '_showne_status', 'compare' => 'NOT EXISTS' ) ) : array( 'key' => '_showne_status', 'value' => $status );
    $form = isset( $_POST['filter_form'] ) && is_string( $_POST['filter_form'] ) ? sanitize_text_field( wp_unslash( $_POST['filter_form'] ) ) : '';
    if ( '' !== $form && 'contact' !== $form && ( ! ctype_digit( $form ) || (int) $form < 1 ) ) wp_die( esc_html__( 'Invalid form.', 'formvoro' ), '', array( 'response' => 400 ) );
    if ( 'contact' === $form ) $meta[] = array( 'key' => '_formvoro_form_id', 'compare' => 'NOT EXISTS' );
    elseif ( '' !== $form ) $meta[] = array( 'key' => '_formvoro_form_id', 'value' => (string) absint( $form ) );
    // Filters operate on existing WordPress metadata; exports stream in batches of 100.
    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
    if ( count( $meta ) > 1 ) $args['meta_query'] = $meta;
    nocache_headers(); header( 'Content-Type: ' . ( 'json' === $format ? 'application/json' : 'text/csv' ) . '; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="contact-messages-' . gmdate( 'Y-m-d' ) . '.' . $format . '"' );
    $out = fopen( 'php://output', 'w' ); $first = true; $page = 1;
    if ( 'csv' === $format ) {
        fputcsv( $out, array( 'ID', 'Date', 'Form', 'Name', 'Email', 'Subject', 'Message', 'Status', 'Notification' ) );
    } else {
        // The stream is php://output, not a filesystem write.
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
        fwrite( $out, '[' );
    }
    do {
        $args['paged'] = $page++; $posts = get_posts( $args );
        foreach ( $posts as $post ) {
            if ( ! current_user_can( 'edit_post', $post->ID ) ) continue;
            $row = array( 'id' => $post->ID, 'date' => $post->post_date, 'form' => showne_contact_message_form_name( $post->ID ), 'name' => get_post_meta( $post->ID, '_showne_contact_name', true ), 'email' => get_post_meta( $post->ID, '_showne_contact_email', true ), 'subject' => $post->post_title, 'message' => $post->post_content, 'status' => get_post_meta( $post->ID, '_showne_status', true ) ?: 'new', 'notification' => get_post_meta( $post->ID, '_showne_contact_mail_sent', true ) );
            if ( 'csv' === $format ) fputcsv( $out, array_map( 'showne_contact_export_cell', array_values( $row ) ) );
            else {
                if ( ! $first ) {
                    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Streaming a JSON download.
                    fwrite( $out, ',' );
                }
                $first = false;
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Streaming a JSON download.
                fwrite( $out, wp_json_encode( $row ) );
            }
        }
    } while ( count( $posts ) === 100 );
    if ( 'json' === $format ) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Streaming a JSON download.
        fwrite( $out, ']' );
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the response stream.
    fclose( $out );
    exit;
} );

add_filter( 'bulk_actions-edit-showne_message', function ( $actions ) {
    if ( current_user_can( 'manage_options' ) ) {
        $actions['showne_export_selected'] = 'Export selected as CSV';
        $actions['showne_export_selected_json'] = 'Export selected as JSON';
    }
    return $actions;
} );
add_filter( 'handle_bulk_actions-edit-showne_message', function ( $redirect, $action, $ids ) {
    if ( ! in_array( $action, array( 'showne_export_selected', 'showne_export_selected_json' ), true ) || ! current_user_can( 'manage_options' ) ) return $redirect;
    $ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
    if ( ! $ids || count( $ids ) > 200 ) return add_query_arg( 'showne_export_error', 'selection', $redirect );
    $url = add_query_arg( array( 'action' => 'showne_contact_export_selected', 'ids' => implode( ',', $ids ), 'format' => 'showne_export_selected_json' === $action ? 'json' : 'csv' ), admin_url( 'admin-post.php' ) );
    return wp_nonce_url( $url, 'showne_contact_export_selected' );
}, 10, 3 );
add_action( 'admin_post_showne_contact_export_selected', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'showne_contact_export_selected' );
    $raw = isset( $_GET['ids'] ) && is_string( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '';
    if ( ! preg_match( '/^[0-9]+(?:,[0-9]+){0,199}$/D', $raw ) ) wp_die( esc_html__( 'Invalid selection.', 'formvoro' ), '', array( 'response' => 400 ) );
    $ids = array_values( array_unique( array_map( 'absint', explode( ',', $raw ) ) ) );
    $posts = get_posts( array( 'post_type' => 'showne_message', 'post_status' => 'private', 'posts_per_page' => 200, 'post__in' => $ids, 'orderby' => 'post__in' ) );
    $requested_format = isset( $_GET['format'] ) && is_string( $_GET['format'] ) ? sanitize_key( wp_unslash( $_GET['format'] ) ) : '';
    $format = 'json' === $requested_format ? 'json' : 'csv';
    nocache_headers(); header( 'Content-Type: ' . ( 'json' === $format ? 'application/json' : 'text/csv' ) . '; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="contact-selected-' . gmdate( 'Y-m-d' ) . '.' . $format . '"' );
    $out = fopen( 'php://output', 'w' );
    $keys = array( 'id', 'date', 'form', 'name', 'email', 'subject', 'message', 'status', 'notification' );
    $first = true;
    if ( 'csv' === $format ) fputcsv( $out, array( 'ID', 'Date', 'Form', 'Name', 'Email', 'Subject', 'Message', 'Status', 'Notification' ) );
    else {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Streaming a JSON download.
        fwrite( $out, '[' );
    }
    foreach ( $posts as $post ) {
        if ( ! current_user_can( 'edit_post', $post->ID ) ) continue;
        $row = array( $post->ID, $post->post_date, showne_contact_message_form_name( $post->ID ), get_post_meta( $post->ID, '_showne_contact_name', true ), get_post_meta( $post->ID, '_showne_contact_email', true ), $post->post_title, $post->post_content, get_post_meta( $post->ID, '_showne_status', true ) ?: 'new', get_post_meta( $post->ID, '_showne_contact_mail_sent', true ) );
        if ( 'csv' === $format ) fputcsv( $out, array_map( 'showne_contact_export_cell', $row ) );
        else {
            if ( ! $first ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Streaming a JSON download.
                fwrite( $out, ',' );
            }
            $first = false;
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Streaming a JSON download.
            fwrite( $out, wp_json_encode( array_combine( $keys, $row ) ) );
        }
    }
    if ( 'json' === $format ) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Streaming a JSON download.
        fwrite( $out, ']' );
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the response stream.
    fclose( $out ); exit;
} );
add_action( 'admin_notices', function () {
    $screen = get_current_screen();
    if ( ! $screen || 'edit-showne_message' !== $screen->id ) return;
    // Read-only admin navigation or display filter; no state is changed by this parameter.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $error = isset( $_GET['showne_export_error'] ) && is_string( $_GET['showne_export_error'] ) ? sanitize_key( wp_unslash( $_GET['showne_export_error'] ) ) : '';
    if ( 'selection' === $error ) echo '<div class="notice notice-error is-dismissible"><p>Select between 1 and 200 messages to export.</p></div>';
} );
