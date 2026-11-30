<?php
namespace CalicoMCP\Personal;
if(!defined('ABSPATH'))exit;
/** Reuse explicit CPT selection; never enable Elementor on a type implicitly. */
class Elementor_Access {
    public static function custom($post) { return $post&&!in_array($post->post_type,array('post','page'),true)&&!Shared_Templates::supported($post)&&Events::is_selected_type($post->post_type); }
    public static function supported($post) { return $post&&(in_array($post->post_type,array('post','page'),true)||Shared_Templates::supported($post)||self::custom($post))&&!in_array($post->post_status,array('trash','auto-draft','inherit'),true); }
}
