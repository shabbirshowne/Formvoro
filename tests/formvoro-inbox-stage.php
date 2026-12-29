<?php
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) throw new Exception( 'Isolated test installation required.' );
wp_set_current_user( get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0]->ID );
require_once WP_PLUGIN_DIR . '/formvoro/admin.php';
set_current_screen( 'edit-showne_message' );
global $post, $wp_the_query;
foreach ( array( 1, 2, 3 ) as $day ) {
    $ids[$day] = wp_insert_post( array( 'post_type'=>'showne_message','post_title'=>'Synthetic','post_status'=>'private','post_date'=>"2025-01-0$day 12:00:00" ) );
}
$post = get_post( $ids[2] );
$_POST = array( 'showne_workflow_nonce'=>wp_create_nonce( 'showne_workflow_'.$post->ID ),'formvoro_category'=>'Project','showne_starred'=>1 );
wp_update_post( array( 'ID'=>$post->ID,'post_title'=>'Test' ) );
$_POST = array();
foreach ( array( 'fv_star'=>'1','fv_from'=>'2025-01-02','fv_to'=>'2025-01-02','fv_category'=>'Project' ) as $key=>$value ) {
    $_GET = array( $key=>$value );
    $wp_the_query = new WP_Query();
    $actual = $wp_the_query->query( array( 'post_type'=>'showne_message','post_status'=>'private','fields'=>'ids','post__in'=>array_values($ids),'orderby'=>'ID','order'=>'ASC' ) );
    $expected = 'fv_from' === $key ? array($ids[2],$ids[3]) : ('fv_to' === $key ? array($ids[1],$ids[2]) : array($ids[2]));
    if ( $actual !== $expected ) throw new Exception( $key );
}
$_GET = array();
if ( get_adjacent_post(false,'',true)->ID !== $ids[1] || get_adjacent_post(false,'',false)->ID !== $ids[3] ) throw new Exception('adjacent');
$form = wp_insert_post(array('post_type'=>'formvoro_form','post_title'=>'Preview','post_status'=>'draft'));
$links = apply_filters('post_row_actions',array(),get_post($form));
if ( false === strpos($links['formvoro_preview'],'#formvoro-preview') ) throw new Exception('preview');
echo "PASS inbox filters, previous/next and draft preview link\n";
