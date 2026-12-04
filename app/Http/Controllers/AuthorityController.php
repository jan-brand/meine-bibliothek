<?php
namespace App\Http\Controllers;
use App\Models\{Person,Keyword};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class AuthorityController extends Controller {
    public function index(Request $r){
        $q=trim((string)$r->query('q',''));
        return view('library.authorities',['people'=>Person::withCount('books')->when($q,fn($b)=>$b->where('name','like','%'.$q.'%'))->orderBy('name')->paginate(25)->withQueryString(),'keywords'=>Keyword::when($q,fn($b)=>$b->where('name','like','%'.$q.'%'))->orderBy('name')->limit(50)->get()]);
    }
    public function show(Person $person){return view('library.person',['person'=>$person,'books'=>$person->books()->orderBy('title')->paginate(30)]);}
    public function save(Request $r,Person $person){
        $data=$r->validate(['name'=>['required','string','max:255',Rule::unique('people')->ignore($person->id)],'gnd_id'=>['nullable','regex:/^[0-9][0-9X-]{2,30}$/',Rule::unique('people')->ignore($person->id)]]);
        $person->update($data);return back()->with('success','Person gespeichert.');
    }
    public function keyword(Request $r,Keyword $keyword){
        $data=$r->validate(['gnd_id'=>['nullable','regex:/^[0-9][0-9X-]{2,30}$/',Rule::unique('keywords')->ignore($keyword->id)]]);
        $keyword->update($data);return back()->with('success','GND-Zuordnung gespeichert.');
    }
    public function merge(Request $r,Person $person){
        $data=$r->validate(['target_id'=>['required','integer','exists:people,id',Rule::notIn([$person->id])]]);
        DB::transaction(function()use($person,$data){
            $target=Person::findOrFail($data['target_id']);
            if($person->gnd_id && $target->gnd_id && $person->gnd_id!==$target->gnd_id) abort(422,'Unterschiedliche GND-Kennungen.');
            $id=$person->gnd_id; 
            foreach(DB::table('book_person')->where('person_id',$person->id)->get() as $row){
                DB::table('book_person')->insertOrIgnore(['book_id'=>$row->book_id,'person_id'=>$target->id,'role'=>$row->role]);
            }
            DB::table('book_person')->where('person_id',$person->id)->delete();$person->delete();
            if(!$target->gnd_id && $id)$target->update(['gnd_id'=>$id]);
        });return redirect()->route('authorities.index')->with('success','Personen zusammengeführt.');
    }
}
