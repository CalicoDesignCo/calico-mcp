<?php
namespace CalicoMCP\Personal;
use CalicoMCP\Abilities\Ability_Pack;
use CalicoMCP\Abilities\Packs\Elementor\Elementor_Document as Document;
use CalicoMCP\Abilities\Packs\Elementor\Elementor_Write_Engine as Engine;
use CalicoMCP\Abilities\Packs\Elementor\Elementor_Schema as Schema;
use CalicoMCP\Abilities\Packs\Elementor\Elementor_Style_Writer as Styles;
use CalicoMCP\Abilities\Support\Html_Policy;
if(!defined('ABSPATH'))exit;
/** Target declared controls on classic widgets; do not replace document trees. */
class Elementor_Targeted extends Ability_Pack {
    public function category(){return array('slug'=>'calicomcp-elementor-targeted','label'=>'Targeted Elementor edits','description'=>'Patch existing widget repeater rows or copy selected visual controls.');}
    public function abilities(){
        $row=array('type'=>'object','required'=>array('row_id','values'),'additionalProperties'=>false,'properties'=>array(
            'row_id'=>array('type'=>'string','maxLength'=>64,'description'=>'Exact existing _id from the stored widget row.'),
            'values'=>array('type'=>'object','description'=>'Declared text or rich-text child controls and replacement strings.','minProperties'=>1,'maxProperties'=>20,'additionalProperties'=>array('type'=>'string','maxLength'=>200000))
        ));
        $repeat=array('id'=>Toolbox::id(),'element_id'=>Toolbox::text('Exact widget ID.'),'control'=>Toolbox::text('Declared repeater control name.'),'rows'=>array('type'=>'array','description'=>'Existing rows to patch by exact _id; omitted rows and cells are preserved.','minItems'=>1,'maxItems'=>50,'items'=>$row));
        $style=array('id'=>Toolbox::id('Target document.'),'source_id'=>Toolbox::id('Source document, possibly the same as target.'),'source_element_id'=>Toolbox::text('Exact source element ID.'),
            'expected_source_revision'=>array('type'=>'string','description'=>'Fresh revision of the source document.','minLength'=>64,'maxLength'=>64),
            'target_element_ids'=>array('type'=>'array','description'=>'Exact target IDs of the same widget type; exclude source.','minItems'=>1,'maxItems'=>25,'uniqueItems'=>true,'items'=>array('type'=>'string','maxLength'=>64)),
            'controls'=>array('type'=>'array','description'=>'Explicit stored visual control names to copy; omitted controls remain unchanged.','minItems'=>1,'maxItems'=>50,'uniqueItems'=>true,'items'=>array('type'=>'string','maxLength'=>150))
        );
        return array(
            Toolbox::tool('elementor-repeater-patch','Patch text, textarea or rich-text cells in an existing classic widget repeater by exact _id. Preserves omitted cells, row IDs/order, styles, bindings, siblings and the rest of the layout. No row creation/removal. Inspect elementor-page-read and elementor-widget-schema first.',$repeat,array('id','element_id','control','rows'),array(__CLASS__,'repeater'),false,'calicomcp-elementor-targeted'),
            Toolbox::tool('elementor-style-copy','Copy explicitly named visual controls from a freshly read source element to same-type targets in one target document. Requires the source document revision too. Omitted styles, content, bindings, element IDs and layout remain unchanged. Dynamic/global bindings are refused rather than overwritten. Read widget schemas for control names.',$style,array('id','source_id','source_element_id','expected_source_revision','target_element_ids','controls'),array(__CLASS__,'copy_style'),false,'calicomcp-elementor-targeted')
        );
    }
    private static function widget($node){$slug=$node['widgetType']??$node['elType']??'';$widget=Schema::element($slug);return !$widget||Schema::is_atomic($widget)?new \WP_Error('targeted_widget_unsupported','Use a registered classic Elementor widget or container. Atomic props require a separate adapter.'):$widget;}
    private static function bound($settings,$key){return !empty($settings['__dynamic__'][$key])||!empty($settings['__globals__'][$key]);}
    private static function set(&$tree,$path,$key,$value,&$result){
        return Engine::apply_at($tree,$path,static function(&$node)use($key,$value,&$result){
            if(($node['settings'][$key]??null)===$value&&array_key_exists($key,$node['settings']??array()))return true;
            $node['settings'][$key]=$value;$result['changes'][]=array('element_id'=>$node['id'],'control'=>$key,'current'=>$value);
            $result['verify_values'][]=array('element_id'=>$node['id'],'control'=>$key,'value'=>$value);return true;
        });
    }
    public static function repeater($a){return Engine::run($a,static function(&$tree,&$result)use($a){
        $path=Engine::resolve_one($tree,$a['element_id']);if(is_wp_error($path))return $path;$node=Engine::node_at($tree,$path);$widget=self::widget($node);if(is_wp_error($widget))return $widget;
        $controls=$widget->get_controls();$control=$controls[$a['control']]??array();
        if(($control['type']??'')!=='repeater'||in_array($control['tab']??'content',array('style','advanced'),true)||self::bound($node['settings']??array(),$a['control']))return new \WP_Error('repeater_control_denied','Use an unbound declared content repeater control.');
        $rows=$node['settings'][$a['control']]??null;if(!is_array($rows)||!$rows||array_keys($rows)!==range(0,count($rows)-1))return new \WP_Error('repeater_storage','Read an existing ordered repeater with unique _id values.');
        $index=array();foreach($rows as $i=>$row){$key=$row['_id']??null;if(!is_string($key)||$key===''||isset($index[$key]))return new \WP_Error('repeater_storage','Stored row IDs are absent or ambiguous.');$index[$key]=$i;}
        $seen=array();foreach($a['rows']as $patch){$key=$patch['row_id'];if(!isset($index[$key])||isset($seen[$key]))return new \WP_Error('repeater_row_missing','Use each exact existing _id once.');$seen[$key]=true;$i=$index[$key];
            foreach($patch['values']as $field=>$value){$child=$control['fields'][$field]??null;
                // Providers may return numeric field declarations instead of a name-keyed map.
                if(!$child)foreach($control['fields']??array()as $candidate)if(($candidate['name']??'')===$field)$child=$candidate;
                if($field==='_id'||!is_array($child)||in_array($child['tab']??'content',array('style','advanced'),true)||!in_array($child['type']??'',array('text','textarea','wysiwyg'),true)||Schema::is_non_content_name($field)||self::bound($rows[$i],$field))return new \WP_Error('repeater_cell_denied','Use declared unbound text or rich-text child controls only.');
                if(!is_string($value)||strlen($value)>200000)return new \WP_Error('repeater_cell_invalid','Use bounded text.');
                $warnings=array();$normal=Html_Policy::apply($value,Html_Policy::restriction(),'the repeater answer',$warnings);if(is_wp_error($normal))return $normal;
                $result['warnings']=array_merge($result['warnings'],$warnings);$rows[$i][$field]=$normal;
            }
        }
        return self::set($tree,$path,$a['control'],$rows,$result);
    },array('preserve_tree'=>true));}
    private static function style_keys($node,$widget){
        $keys=array();foreach($widget->get_controls()as $key=>$control)if(($control['tab']??'')==='style'&&in_array($control['type']??'',array('color','slider','dimensions','select','choose','switcher','number','font','text','box_shadow','text_shadow'),true)&&!in_array($key,array('custom_css','_css_classes','_element_id'),true))$keys[$key]=true;
        $slug=$node['widgetType']??$node['elType']??'';
        foreach(Styles::PROPERTIES as $property){$key=$property['controls'][$slug]??$property['controls']['*']??null;if($key)$keys[$key]=true;foreach($property['activator'][$slug]??$property['activator']['*']??array()as $activator=>$value)$keys[$activator]=true;}
        foreach(Schema::GROUP_CONTROLS as $group){$keys[$group['activator']]=true;foreach($group['fields']as $key)$keys[$key]=true;}
        foreach(array_keys($keys)as $key){$keys[$key.'_tablet']=true;$keys[$key.'_mobile']=true;}
        return $keys;
    }
    public static function copy_style($a){
        $source=get_post($a['source_id']);if(!Elementor_Access::supported($source)||!current_user_can('read_post',$source->ID))return new \WP_Error('style_source_denied','Use a readable supported source document.');
        if(!hash_equals(Guard::revision(Guard::snapshot($source->ID)),$a['expected_source_revision']))return new \WP_Error('stale_source_revision','Read the source again; its revision changed.');
        $tree=Document::tree($source->ID);if(is_wp_error($tree))return $tree;$path=Engine::resolve_one($tree,$a['source_element_id']);if(is_wp_error($path))return $path;$node=Engine::node_at($tree,$path);$widget=self::widget($node);if(is_wp_error($widget))return $widget;$keys=self::style_keys($node,$widget);$values=array();
        foreach($a['controls']as $key){if(!isset($keys[$key])||!array_key_exists($key,$node['settings']??array())||self::bound($node['settings'],$key))return new \WP_Error('style_control_denied','Use explicitly stored, unbound visual controls; content, custom CSS, dynamic and global bindings are not copied.');$values[$key]=$node['settings'][$key];}
        return Engine::run($a,static function(&$tree,&$result)use($a,$node,$values){
            foreach($a['target_element_ids']as $id){if((int)$a['source_id']===(int)$a['id']&&$id===$a['source_element_id'])return new \WP_Error('style_source_target','Do not include the source in target IDs.');$path=Engine::resolve_one($tree,$id);if(is_wp_error($path))return $path;$target=Engine::node_at($tree,$path);
                if(($target['widgetType']??$target['elType']??'')!==($node['widgetType']??$node['elType']??''))return new \WP_Error('style_type_mismatch','Style copying requires the same widget or element type.');
                foreach($values as $key=>$value){if(self::bound($target['settings']??array(),$key))return new \WP_Error('style_target_bound','A requested target control uses a global or dynamic binding; preserve it or change it explicitly in Elementor.');$r=self::set($tree,$path,$key,$value,$result);if(is_wp_error($r))return $r;}
            }return true;
        },array('preserve_tree'=>true));
    }
}
