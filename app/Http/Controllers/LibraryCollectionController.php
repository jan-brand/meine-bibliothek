<?php
namespace App\Http\Controllers;
use App\Models\{Book,LibraryCollection};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class LibraryCollectionController extends Controller {
    public function index(){return view('library.collections',['collections'=>LibraryCollection::withCount('books')->orderBy('name')->paginate(30)]);}
    public function store(Request $r){$data=$r->validate(['kind'=>['required',Rule::in(['series','collection'])],'name'=>['required','string','max:255',Rule::unique('library_collections')->where('kind',$r->input('kind'))],'description'=>'nullable|string|max:5000']);$c=LibraryCollection::create($data);return redirect()->route('collections.show',$c);}
    public function show(LibraryCollection $collection){return view('library.collection',['collection'=>$collection,'books'=>$collection->books()->orderBy('title')->paginate(30),'choices'=>Book::orderBy('title')->get(['id','title'])]);}
    public function attach(Request $r,LibraryCollection $collection){$data=$r->validate(['book_id'=>['required','integer',Rule::exists('books','id')->whereNull('deleted_at')],'volume'=>'nullable|string|max:80']);$collection->books()->syncWithoutDetaching([$data['book_id']=>['volume'=>$data['volume']??null]]);return back()->with('success','Zuordnung gespeichert.');}
    public function detach(LibraryCollection $collection,Book $book){$collection->books()->detach($book->id);return back()->with('success','Zuordnung entfernt.');}
}
