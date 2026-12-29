<?php
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated installation required.' );
add_filter( 'pre_wp_mail', '__return_true' );
$id = wp_insert_post( array( 'post_type'=>'formvoro_form','post_title'=>'Sample','post_status'=>'publish' ) );
update_post_meta( $id, '_formvoro_schema', showne_contact_default_schema() );
$html = do_shortcode( '[formvoro id="' . $id . '"]' );
if ( false === strpos( $html, 'method="post"' ) || false === strpos( $html, 'type="submit" disabled' ) ) throw new Exception('Unsafe fallback');
foreach ( array( '0', 'Folder \\test\\notes' ) as $index => $body ) {
    $req = new WP_REST_Request( 'POST', '/showne-contact/v1/forms/' . $id . '/submit' );
    $req->set_body_params( array( 'name'=>'Example','email'=>"demo$index@example.invalid",'message'=>$body,'subject'=>'Demo','consent'=>'1','id'=>'999999' ) );
    $result = rest_do_request( $req );
    if ( empty( $result->get_data()['saved'] ) ) throw new Exception('Failed REST submission');
    $items = get_posts( array('post_type'=>'showne_message','post_status'=>'private','meta_key'=>'_formvoro_form_id','meta_value'=>$id) );
    if ( count($items)!==1 || $items[0]->post_content !== $body ) throw new Exception('Storage mismatch');
    wp_delete_post( $items[0]->ID, true );
}
wp_delete_post( $id, true );
echo "PASS route binding, zero and literal backslashes, no-script fallback\n";
