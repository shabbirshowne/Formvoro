<?php
$schema=showne_contact_default_schema();
foreach (array('select','radio','checkbox') as $type) $schema[]=array('id'=>'choice_'.$type,'type'=>$type,'label'=>'Choice '.$type,'placeholder'=>'','required'=>false,'options'=>array('One','Two'),'description'=>'Helpful '.$type);
$v=showne_contact_validate_config($schema);
if (is_wp_error($v)) throw new Exception('Schema rejected: '.$v->get_error_message());
$id=wp_insert_post(array('post_type'=>'formvoro_form','post_status'=>'publish','post_title'=>'Temporary choice test'),true);
if (is_wp_error($id)) throw new Exception('Cannot create test form');
try { update_post_meta($id,'_formvoro_schema',$v); $html=do_shortcode('[formvoro id="'.$id.'"]'); foreach(array('select','radio','checkbox') as $type){ if(strpos($html,'Helpful '.$type)===false || !preg_match('/aria-describedby="[^"]*choice_'.$type.'-help"/',$html))throw new Exception('Missing description: '.$type); } echo "PASS actual WordPress shortcode: helper text and accessible associations for all choice fields\n"; } finally {wp_delete_post($id,true);}
