<?php
if (0!==strpos(ABSPATH,'/tmp/formvoro-dash.') || !file_exists(ABSPATH.'stage-prefix.txt')) throw new Exception('Test installation required');
$subject=getenv('FORMVORO_RACE_SUBJECT');
if(!$subject || !preg_match('/^Race test [a-f0-9]{12}$/',$subject)) throw new Exception('Invalid test subject');
$email='concurrency-'.substr($subject,-12).'@example.invalid'; $_SERVER['REMOTE_ADDR']=getenv('FORMVORO_RACE_IP') ?: '127.0.0.1';
$key='showne_contact_'.hash_hmac('sha256',$_SERVER['REMOTE_ADDR'].'|'.$email,wp_salt('nonce'));
add_filter('pre_set_transient_'.$key,function($v){usleep(2000000);return $v;});
add_filter('pre_wp_mail','__return_false');
$r=new WP_REST_Request('POST','/showne-contact/v1/submit');$r->set_header('content-type','application/json');
$r->set_body(wp_json_encode(array('name'=>'Synthetic Test','email'=>$email,'subject'=>$subject,'message'=>'Synthetic concurrency test','consent'=>true,'website'=>'')));
$result=showne_contact_submit($r);
echo is_wp_error($result)?'rejected '. $result->get_error_code()."\n":"saved\n";
