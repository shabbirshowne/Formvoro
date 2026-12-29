<?php
/** Test forms-list columns using synthetic data on a disposable installation. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) {
    throw new Exception( 'Isolated test installation required.' );
}
$id = wp_insert_post( array( 'post_type' => 'formvoro_form', 'post_status' => 'draft', 'post_title' => 'Synthetic form list test' ), true );
if ( is_wp_error( $id ) || ! $id ) throw new Exception( 'Could not create test form.' );
try {
    $columns = apply_filters( 'manage_formvoro_form_posts_columns', array( 'cb' => '<input type="checkbox">' ) );
    foreach ( array( 'formvoro_id', 'formvoro_shortcode', 'formvoro_modified', 'formvoro_status' ) as $key ) {
        if ( ! isset( $columns[ $key ] ) ) throw new Exception( 'Missing column: ' . $key );
    }
    ob_start();
    do_action( 'manage_formvoro_form_posts_custom_column', 'formvoro_id', $id );
    $rendered_id = ob_get_clean();
    if ( (string) $id !== $rendered_id ) throw new Exception( 'Incorrect form ID.' );
    ob_start();
    do_action( 'manage_formvoro_form_posts_custom_column', 'formvoro_modified', $id );
    $rendered_date = ob_get_clean();
    if ( '' === $rendered_date ) throw new Exception( 'Modified date missing.' );
    echo "PASS form ID and last-modified columns\n";
} finally {
    wp_delete_post( $id, true );
}
