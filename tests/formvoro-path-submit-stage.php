<?php
require_once WP_PLUGIN_DIR . '/showne-contact/admin.php';
wp_set_current_user(1);
$_POST=array('_wpnonce'=>wp_create_nonce('showne_contact_settings'),'recipient'=>'formvoro@example.invalid','contact_path'=>getenv('TEST_CONTACT_PATH'),'notify_enabled'=>'1','success_message'=>'Message received');
$_REQUEST=$_POST;
do_action('admin_post_showne_contact_settings');
throw new Exception('Settings handler did not exit');
