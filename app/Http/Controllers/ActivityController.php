<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityController extends Controller
{
    public const TYPES=['books'=>'Buchausgaben','copies'=>'Exemplare','owners'=>'Besitzer','locations'=>'Standorte','shelves'=>'Regale','classifications'=>'Klassifikationen','people'=>'Personen','keywords'=>'Schlagwörter','library_collections'=>'Sammlungen','digital_media'=>'Digitale Medien'];
    public function index(Request $r){
        $data=$r->validate(['type'=>'nullable|in:'.implode(',',array_keys(self::TYPES)),'action'=>'nullable|in:created,updated,deleted,restored']);
        $logs=DB::table('audit_logs')->leftJoin('users','users.id','=','audit_logs.user_id')->whereIn('entity_type',array_keys(self::TYPES))
            ->when($data['type']??null,fn($q,$v)=>$q->where('entity_type',$v))
            ->when($data['action']??null,fn($q,$v)=>$q->where('action',$v))
            ->select('audit_logs.*','users.name as actor')->orderByDesc('audit_logs.id')->paginate(30)->withQueryString();
        return view('library.activity',['logs'=>$logs,'types'=>self::TYPES]);
    }
}
