<?php
namespace CalicoMCP\Personal;
if(!defined('ABSPATH'))exit;
/** JetEngine gallery value_format=id is one comma-separated attachment-ID value. */
class Gallery {
    public static function supported($field) { return ($field['source']??'')==='jetengine'&&($field['type']??'')==='gallery'&&in_array($field['value_format']??'id',array('','id'),true); }
    public static function ids($value) {
        if($value==='')return array();
        if(!is_string($value)||!preg_match('/^[1-9][0-9]*(?:,[1-9][0-9]*)*$/D',$value))return new \WP_Error('gallery_storage','Expected one JetEngine comma-separated attachment-ID value. Other storage formats are read-only.');
        $raw=explode(',',$value);$ids=array_map('intval',$raw);
        foreach($raw as $i=>$part)if((string)$ids[$i]!==$part)return new \WP_Error('gallery_storage','Gallery ID is out of range.');
        return count($ids)<=100&&count(array_unique($ids))===count($ids)?$ids:new \WP_Error('gallery_storage','Gallery has duplicate IDs or exceeds 100 images.');
    }
    public static function normalize($key,$value) {
        if(!is_array($value)||($value&&array_keys($value)!==range(0,count($value)-1))||count($value)>100)return new \WP_Error('gallery_input',$key.': Supply an ordered array of up to 100 image attachment IDs; [] clears the gallery value without deleting attachments.');
        $seen=array();foreach($value as $id){if(!is_int($id)||$id<1||isset($seen[$id])||!wp_attachment_is_image($id)||!current_user_can('read_post',$id))return new \WP_Error('gallery_image',$key.': Use unique readable image attachment IDs.');$seen[$id]=true;}
        return implode(',',$value);
    }
    public static function stored($id,$key,$value) {
        $rows=get_post_meta($id,$key,false);
        if(count($rows)>1||($rows&&is_wp_error(self::ids($rows[0]))))return new \WP_Error('gallery_storage',$key.': Existing storage is not one supported JetEngine ID value. No write attempted.');
        if(sanitize_meta($key,$value,'post',get_post_type($id))!==$value)return new \WP_Error('gallery_sanitizer','Registered gallery sanitizer would rewrite the supplied value.');
        return true;
    }
}
