<?php
namespace App\Http\Controllers;
use App\Models\{Book,LibraryCollection};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class LibraryCollectionController extends Controller {
    public function index(){return view('library.collections',['collections'=>LibraryCollection::withCount('books')->orderBy('name')->paginate(30)]);}
    public function store(Request $r){$data=$r->validate(['kind'=>['required',Rule::in(['series','collection'])],'name'=>['required','string','max:255',Rule::unique('library_collections')->where('kind',$r->input('kind'))],'description'=>'nullable|string|max:5000']);$c=LibraryCollection::create($data);return redirect()->route('collections.show',$c);}
    public function show(LibraryCollection $collection){return view('library.collection',['collection'=>$collection,'books'=>$collection->books()->orderByRaw("CASE WHEN book_library_collection.volume IS NULL OR book_library_collection.volume = '' THEN 2 WHEN book_library_collection.volume NOT GLOB '*[^0-9]*' THEN 0 ELSE 1 END")->orderByRaw('CAST(book_library_collection.volume AS INTEGER)')->orderBy('book_library_collection.volume')->orderBy('title')->paginate(30),'choices'=>Book::orderBy('title')->get(['id','title'])]);}
    public function update(Request $r,LibraryCollection $collection){
        $data=$r->validate(['name'=>['required','string','max:255',Rule::unique('library_collections')->where('kind',$collection->kind)->ignore($collection->id)],'description'=>'nullable|string|max:5000']);
        $collection->update($data);return back()->with('success','Sammlung aktualisiert.');
    }
    public function destroy(LibraryCollection $collection){
        $collection->delete();return redirect()->route('collections.index')->with('success','Sammlung entfernt. Bücher bleiben erhalten.');
    }
    public function attach(Request $r,LibraryCollection $collection){$data=$r->validate(['book_id'=>['required','integer',Rule::exists('books','id')->whereNull('deleted_at')],'volume'=>'nullable|string|max:80']);$collection->books()->syncWithoutDetaching([$data['book_id']=>['volume'=>$data['volume']??null]]);return back()->with('success','Zuordnung gespeichert.');}
    public function detach(LibraryCollection $collection,Book $book){$collection->books()->detach($book->id);return back()->with('success','Zuordnung entfernt.');}
}
