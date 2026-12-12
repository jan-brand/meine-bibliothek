<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SavedSearchController extends Controller
{
    public const KEYS=['q','sort','view','media_id','owner','location','shelf','classification','keyword','language','media_type','year_from','year_to','author','publisher','collection','issn','doi','reading','availability'];
    public function store(Request $r){
        $data=$r->validate(['name'=>['required','string','max:120',Rule::unique('saved_searches')->where('user_id',$r->user()->id)],'filters'=>'array','filters.*'=>'nullable|string|max:255']);
        $filters=array_intersect_key($data['filters']??[],array_flip(self::KEYS));
        $filters=array_filter($filters,fn($value)=>$value!==null&&$value!=='');
        DB::table('saved_searches')->insert(['user_id'=>$r->user()->id,'name'=>$data['name'],'filters'=>json_encode($filters,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Recherchevorlage gespeichert.');
    }
    public function destroy(Request $r,int $search){
        $deleted=DB::table('saved_searches')->where('user_id',$r->user()->id)->where('id',$search)->delete();
        abort_unless($deleted,404);
        return back()->with('success','Recherchevorlage entfernt.');
    }
}
