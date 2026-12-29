<?php
require_once WP_PLUGIN_DIR . "/showne-contact/export.php";
require_once WP_PLUGIN_DIR . "/showne-contact/admin.php";
$accepted=array('/contact','/contact-us/','/contact?topic=business#form','/');
$rejected=array('https://evil.example','//evil.example','/\\evil.example',"/contact\r\nX",'/contact%0d%0aX','/contact%5cevil',str_repeat('a',513),array('/contact'));
foreach($accepted as $s) if(showne_contact_validate_page_path($s)!==$s) throw new Exception('Valid path rejected');
foreach($rejected as $s) if(false!==showne_contact_validate_page_path($s)) throw new Exception('Unsafe path accepted');
wp_set_current_user(1);
ob_start();showne_contact_settings_page();$html=ob_get_clean();
if(strpos($html,'name="contact_path"')===false || strpos($html,'value="/contact"')===false)throw new Exception('Default path missing');
update_option('showne_contact_page_path','/contact-us/');
try {ob_start();showne_contact_overview();$html=ob_get_clean();if(strpos($html,'/contact-us/')===false)throw new Exception('Configured path not used');echo "PASS local paths validated and dashboard uses configured path\n";}finally{delete_option('showne_contact_page_path');}
