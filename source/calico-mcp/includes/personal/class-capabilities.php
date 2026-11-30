<?php
namespace CalicoMCP\Personal;
use CalicoMCP\Abilities\Ability_Pack;
use CalicoMCP\Common\Repositories\NHI_Store;
use CalicoMCP\Common\Services\MCP\MCP_Server;
if(!defined('ABSPATH'))exit;
/** Authenticated diagnostics only; never exports credentials or changes grants. */
class Capabilities extends Ability_Pack {
    public function category(){return array('slug'=>'calicomcp-connection','label'=>'Connection capabilities','description'=>'Inspect effective site operations and permission blockers.');}
    public function abilities(){return array(Toolbox::tool('capabilities-get','Read plugin version, current server tools, permission/dependency/role blockers and a catalog fingerprint. Optionally compare canonical ability names visible to the client. This cannot refresh the AI app catalog or grant access.',array('client_tools'=>array('type'=>'array','maxItems'=>200,'uniqueItems'=>true,'items'=>array('type'=>'string','maxLength'=>150),'description'=>'Optional canonical calicomcp/ability-name strings currently visible in the client.')) ,array(),array(__CLASS__,'get'),true,'calicomcp-connection'));}
    public static function get($a=array()) {
        if(!Policy::is_owner(get_current_user_id()))return new \WP_Error('capability_report_denied','Only the configured administrator may inspect capabilities.');
        $user=wp_get_current_user();$grants=NHI_Store::resolve_for_roles((array)$user->roles);
        $registry=array();foreach(wp_get_abilities()as $ability)$registry[]=$ability->get_name();
        $server=MCP_Server::catalog_names_for_user($user->ID);sort($server);$rows=array();
        foreach(Policy::groups()as $group=>$slugs)foreach($slugs as $slug){
            $name='calicomcp/'.$slug;$code='available';
            if(!Policy::enabled())$code='access_disabled';
            elseif(!Policy::allowed($name)){
                $settings=Policy::settings();$code=Policy::writer($name)&&empty($settings[$group])?'permission_disabled':'dependency_or_prerequisite_unavailable';
            }elseif(!in_array($name,$registry,true))$code='not_registered';
            elseif($grants!==null&&!in_array($name,$grants,true))$code='role_grant_missing';
            elseif(!in_array($name,$server,true))$code=Policy::listed($name,$server)?'server_filtered':'alias_hidden';
            $reasons=array('available'=>'Server operation is available; item-specific rights and revision checks still apply.','access_disabled'=>'Enable AI access for the configured administrator before connecting.','permission_disabled'=>'Review the corresponding editing permission in WordPress.','dependency_or_prerequisite_unavailable'=>'A required plugin or prerequisite permission is unavailable.','not_registered'=>'This operation is not registered by the current plugins/schema. Discover/select a custom type when applicable.','role_grant_missing'=>'Saved server grants are older than the current tool set. Review and Save access, then reconnect if credentials expire.','alias_hidden'=>'An authorized replacement is exposed instead of this legacy alias.','server_filtered'=>'A server-side tool filter excluded this operation.');
            $rows[]=array('ability'=>$name,'permission_group'=>$group,'state'=>$code,'reason'=>$reasons[$code]);
        }
        $out=array('plugin_version'=>CALICOMCP_VERSION,'wordpress_version'=>get_bloginfo('version'),'site_url'=>home_url('/'),'access_enabled'=>Policy::enabled(),'tools'=>$server,'catalog_fingerprint'=>hash('sha256',CALICOMCP_VERSION.'|'.implode('|',$server)),'abilities'=>$rows,'selected_custom_types'=>array_keys(Events::scope()),'dependencies'=>array('elementor'=>Elementor::available(),'yoast'=>class_exists('WPSEO_Meta'),'jetengine'=>function_exists('jet_engine')),'note'=>'This is the current server catalog, not proof the AI app has refreshed it. For role_grant_missing, review and Save access in WordPress, then reconnect if tokens expire. For available server tools missing from the client, refresh/reload the app tools. Recreating an app is not the first repair step.');
        if(isset($a['client_tools']))$out['server_tools_missing_from_client']=array_values(array_diff($server,$a['client_tools']));
        return $out;
    }
    public static function render(){
        if(!Policy::is_owner(get_current_user_id()))return;
        $r=self::get();if(is_wp_error($r))return;
        echo '<div class="cmcp-card"><details><summary>Available tools and permission diagnostics</summary><p>Plugin '.esc_html($r['plugin_version']).' · '.count($r['tools']).' server tools. Catalog fingerprint: <code>'.esc_html(substr($r['catalog_fingerprint'],0,16)).'</code></p><p>'.esc_html($r['note']).'</p><table><thead><tr><th>Operation</th><th>Permission group</th><th>State</th></tr></thead><tbody>';
        foreach($r['abilities']as $row)echo '<tr><td><code>'.esc_html($row['ability']).'</code></td><td>'.esc_html($row['permission_group']).'</td><td>'.esc_html($row['reason']).'</td></tr>';
        echo '</tbody></table></details></div>';
    }
}
