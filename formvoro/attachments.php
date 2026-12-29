<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/** Validate file contents before saving; no files are written to a public uploads directory. */
function showne_contact_validate_attachment( $file ) {
    if ( ! is_array( $file ) || ! isset( $file['error'] ) || ! is_int( $file['error'] ) ) return new WP_Error( 'attachment_invalid', __( 'The attachment could not be read.', 'formvoro' ), array( 'status' => 400 ) );
    if ( UPLOAD_ERR_NO_FILE === $file['error'] ) return null;
    if ( UPLOAD_ERR_OK !== $file['error'] || empty( $file['tmp_name'] ) || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) return new WP_Error( 'attachment_invalid', __( 'The attachment could not be uploaded.', 'formvoro' ), array( 'status' => 400 ) );
    if ( empty( $file['size'] ) || (int) $file['size'] > 1048576 ) return new WP_Error( 'attachment_size', __( 'Attachments must be no larger than 1 MB.', 'formvoro' ), array( 'status' => 400 ) );
    $name = isset( $file['name'] ) && is_string( $file['name'] ) ? sanitize_file_name( $file['name'] ) : '';
    $extension = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
    $allowed = array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf' );
    if ( ! isset( $allowed[$extension] ) ) return new WP_Error( 'attachment_type', __( 'Only PDF, PNG and JPEG files are allowed.', 'formvoro' ), array( 'status' => 400 ) );
    $bytes = file_get_contents( $file['tmp_name'], false, null, 0, 1048577 );
    if ( false === $bytes || strlen( $bytes ) === 0 || strlen( $bytes ) > 1048576 || strlen( $bytes ) !== (int) $file['size'] ) return new WP_Error( 'attachment_invalid', __( 'The attachment could not be verified.', 'formvoro' ), array( 'status' => 400 ) );
    if ( ! class_exists( 'finfo' ) ) return new WP_Error( 'attachment_unavailable', __( 'Attachments are temporarily unavailable.', 'formvoro' ), array( 'status' => 503 ) );
    $finfo = new finfo( FILEINFO_MIME_TYPE );
    if ( $allowed[$extension] !== $finfo->buffer( $bytes ) ) return new WP_Error( 'attachment_type', __( 'The file contents do not match its extension.', 'formvoro' ), array( 'status' => 400 ) );
    if ( 'application/pdf' === $allowed[$extension] && 0 !== strpos( $bytes, '%PDF-' ) ) return new WP_Error( 'attachment_type', __( 'The PDF could not be verified.', 'formvoro' ), array( 'status' => 400 ) );
    if ( 'image/png' === $allowed[$extension] || 'image/jpeg' === $allowed[$extension] ) {
        $image = @getimagesizefromstring( $bytes );
        if ( ! $image || ! isset( $image['mime'] ) || $image['mime'] !== $allowed[$extension] || $image[0] > 12000 || $image[1] > 12000 ) return new WP_Error( 'attachment_type', __( 'The image could not be verified.', 'formvoro' ), array( 'status' => 400 ) );
    }
    return array( 'name' => $name, 'mime' => $allowed[$extension], 'data' => base64_encode( $bytes ), 'size' => strlen( $bytes ) );
}
add_action( 'admin_post_showne_contact_download', function () {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    check_admin_referer( 'showne_contact_download' );
    $id = isset( $_GET['message_id'] ) ? absint( $_GET['message_id'] ) : 0;
    if ( ! $id || 'showne_message' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) wp_die( esc_html__( 'Access denied.', 'formvoro' ), '', array( 'response' => 403 ) );
    $attachment = get_post_meta( $id, '_showne_contact_attachment', true );
    if ( ! is_array( $attachment ) || empty( $attachment['data'] ) || empty( $attachment['name'] ) ) wp_die( esc_html__( 'Attachment unavailable.', 'formvoro' ), '', array( 'response' => 404 ) );
    $bytes = base64_decode( $attachment['data'], true );
    if ( false === $bytes || strlen( $bytes ) > 1048576 ) wp_die( esc_html__( 'Attachment unavailable.', 'formvoro' ), '', array( 'response' => 404 ) );
    nocache_headers(); header( 'Content-Type: application/octet-stream' ); header( 'X-Content-Type-Options: nosniff' );
    header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $attachment['name'] ) . '"' );
    header( 'Content-Length: ' . strlen( $bytes ) );
    // Binary downloads cannot be HTML-escaped; access and nonce were checked above.
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo $bytes;
    exit;
} );
