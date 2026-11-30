<?php
namespace CalicoMCP\Personal;
use CalicoMCP\Abilities\Ability_Pack;
use CalicoMCP\Abilities\Packs\Yoast\YSOA_Helpers;
if(!defined('ABSPATH'))exit;
/** One item's explicit SEO patch under Guard's lock, revision and Undo checkpoint. */
class SEO_Patch extends Ability_Pack {
    const TEXT=array('seo_title'=>'title','meta_description'=>'metadesc','keyword'=>'focuskw','og_title'=>'opengraph-title','og_description'=>'opengraph-description','twitter_title'=>'twitter-title','twitter_description'=>'twitter-description','breadcrumb_title'=>'bctitle','canonical_url'=>'canonical','page_type'=>'schema_page_type','article_type'=>'schema_article_type');
    const ADVANCED=array('breadcrumb_title','canonical_url','page_type','article_type','noindex','nofollow','is_cornerstone');
    public function category(){return array('slug'=>'calicomcp-seo-patch','label'=>'SEO patch','description'=>'Guarded per-item Yoast field updates.');}
    public function abilities(){
        $fields=array();foreach(self::TEXT as $key=>$meta)$fields[$key]=array('type'=>'string','maxLength'=>20000);
        foreach(array('noindex','nofollow','is_cornerstone')as $key)$fields[$key]=array('type'=>'boolean');
        foreach(array('og_image_id','twitter_image_id')as $key)$fields[$key]=array('type'=>'integer','minimum'=>0);
        return array(Toolbox::tool('seo-patch','Update supplied Yoast fields on one existing item in one guarded operation. Omitted fields stay unchanged; empty strings clear overrides. Advanced fields need Advanced Yoast. Validate all fields before saving, verify readback, and record one Undo. Read get-meta-fields first; this does not reindex Yoast or verify frontend rendering.',array('post_id'=>Toolbox::id(),'fields'=>array('type'=>'object','description'=>'Only the SEO fields to change; omitted fields are preserved.','minProperties'=>1,'properties'=>$fields,'additionalProperties'=>false)),array('post_id','fields'),array(__CLASS__,'apply'),false,'calicomcp-seo-patch'));
    }
    public static function plan($a){
        if(!class_exists('WPSEO_Meta'))return new \WP_Error('yoast_unavailable','Yoast SEO is not active.');
        $id=(int)$a['post_id'];$fields=$a['fields']??array();$plan=array();
        if(!is_array($fields)||!$fields)return new \WP_Error('seo_patch_empty','Supply at least one declared SEO field.');
        foreach($fields as $key=>$value){
            if(in_array($key,self::ADVANCED,true)&&!Policy::allowed('calicomcp/update-canonical'))return new \WP_Error('seo_advanced_denied','Advanced Yoast permission is required for '.$key.'. Nothing saved.');
            if(isset(self::TEXT[$key])){
                if(!is_string($value)||strlen($value)>20000)return new \WP_Error('seo_patch_value','Use bounded text for '.$key.'.');
                $normal=wp_strip_all_tags($value);if($normal!==$value)return new \WP_Error('seo_patch_markup','SEO text must not contain markup. Nothing saved.');
                if($key==='canonical_url'&&$value!==''&&(!filter_var($value,FILTER_VALIDATE_URL)||!in_array(wp_parse_url($value,PHP_URL_SCHEME),array('https','http'),true)||esc_url_raw($value)!==$value))return new \WP_Error('seo_patch_url','Use a complete HTTP(S) canonical URL, or empty to clear.');
                if(in_array($key,array('page_type','article_type'),true)&&$value!==''&&!in_array($value,YSOA_Helpers::allowed_values(self::TEXT[$key]),true))return new \WP_Error('seo_patch_schema','Use a schema type offered by the installed Yoast version.');
                $plan[self::TEXT[$key]]=$value;
            }elseif(in_array($key,array('noindex','nofollow','is_cornerstone'),true)){
                if(!is_bool($value))return new \WP_Error('seo_patch_value','Use a boolean for '.$key.'.');
                $meta=array('noindex'=>'meta-robots-noindex','nofollow'=>'meta-robots-nofollow','is_cornerstone'=>'is_cornerstone');
                $plan[$meta[$key]]=$key==='noindex'?($value?'1':'2'):($key==='nofollow'?($value?'1':'0'):($value?'1':'false'));
            }elseif(in_array($key,array('og_image_id','twitter_image_id'),true)){
                if(!is_int($value)||$value<0||($value>0&&(!wp_attachment_is_image($value)||!current_user_can('read_post',$value))))return new \WP_Error('seo_patch_image','Use a readable image attachment ID, or zero to clear.');
                $prefix=$key==='og_image_id'?'opengraph':'twitter';
                $url=$value?wp_get_attachment_image_url($value,'full'):'';
                if($value&&!$url)return new \WP_Error('seo_patch_image','The attachment has no image URL.');
                $plan[$prefix.'-image-id']=$value?(string)$value:'';$plan[$prefix.'-image']=$url?:'';
            }else return new \WP_Error('seo_patch_field','Unknown SEO field. Nothing saved.');
        }
        foreach($plan as $key=>$value)if(!Events::can_edit_meta($id,'_yoast_wpseo_'.$key))return new \WP_Error('seo_patch_denied','WordPress metadata authorization refused '.$key.'. Nothing saved.');
        return $plan;
    }
    public static function apply($a){
        $plan=self::plan($a);if(is_wp_error($plan))return $plan;$id=(int)$a['post_id'];$before=array();
        foreach($plan as $key=>$value)$before[$key]=get_post_meta($id,'_yoast_wpseo_'.$key,false);
        foreach($plan as $key=>$value){
            if(!YSOA_Helpers::set_meta($key,$value,$id)){
                $restored=true;foreach($before as $restore_key=>$rows){$meta='_yoast_wpseo_'.$restore_key;delete_post_meta($id,$meta);foreach($rows as $row)add_post_meta($id,$meta,wp_slash($row));if(get_post_meta($id,$meta,false)!==$rows)$restored=false;}
                return new \WP_Error($restored?'seo_patch_rolled_back':'seo_patch_recovery_required',$restored?'SEO readback failed; the supplied fields were restored. Read the item before retrying.':'SEO readback and rollback could not be verified. Inspect the item and recovery checkpoint before retrying.');
            }
        }
        $readback=array();foreach($plan as $key=>$value)$readback[$key]=YSOA_Helpers::get_meta($key,$id);
        return array('id'=>$id,'saved'=>true,'yoast_values'=>$readback,'verification'=>'Stored metadata readback only; frontend output and search indexing were not checked.');
    }
}
