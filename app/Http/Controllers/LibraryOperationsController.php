<?php
namespace App\Http\Controllers;

use App\Models\{Book,Copy,Location};
use App\Support\{MediaId,Isbn};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibraryOperationsController extends Controller
{
    private function copy(string $code): Copy {
        $id=MediaId::normalize($code);
        if(!$id) throw ValidationException::withMessages(['media_id'=>'Ungültiges Prüfzeichen oder Format.']);
        $copy=Copy::where('media_id',$id)->whereHas('book')->first();
        if(!$copy) throw ValidationException::withMessages(['media_id'=>'Kein aktives Exemplar mit dieser Kennung.']);
        return $copy;
    }
    public function loans(){
        $loans=DB::table('loans')->join('copies','copies.id','=','loans.copy_id')->join('books','books.id','=','copies.book_id')->select('loans.*','copies.media_id','books.title')->orderByRaw('returned_on IS NOT NULL')->orderByDesc('loans.id')->paginate(30);
        return view('library.loans',compact('loans'));
    }
    public function lend(Request $r){
        $d=$r->validate(['media_id'=>'required|string|max:7','borrower'=>'required|string|max:255','due_on'=>'nullable|date|after_or_equal:today']);
        $copy=$this->copy($d['media_id']);
        if(!DB::table('loans')->insertOrIgnore(['copy_id'=>$copy->id,'borrower'=>$d['borrower'],'loaned_on'=>today()->toDateString(),'due_on'=>$d['due_on']??null,'user_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()])) throw ValidationException::withMessages(['media_id'=>'Dieses Exemplar ist bereits ausgeliehen.']);
        return back()->with('success','Ausleihe gespeichert.');
    }
    public function returnLoan(int $loan){
        DB::table('loans')->where('id',$loan)->whereNull('returned_on')->update(['returned_on'=>today()->toDateString(),'updated_at'=>now()]);
        return back()->with('success','Rückgabe gespeichert.');
    }
    public function inventories(){
        return view('library.inventories',['sessions'=>DB::table('inventory_sessions')->join('locations','locations.id','=','inventory_sessions.location_id')->select('inventory_sessions.*','locations.name as location')->orderByDesc('inventory_sessions.id')->paginate(20),'locations'=>Location::orderBy('name')->get()]);
    }
    public function startInventory(Request $r){
        $d=$r->validate(['name'=>'required|string|max:255','location_id'=>'required|exists:locations,id']);
        $id=DB::transaction(function()use($d,$r){
            $id=DB::table('inventory_sessions')->insertGetId($d+['user_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
            Copy::whereHas('book')->where('location_id',$d['location_id'])->select('id')->chunkById(100,function($copies)use($id){DB::table('inventory_items')->insert($copies->map(fn($c)=>['inventory_session_id'=>$id,'copy_id'=>$c->id])->all());});
            return $id;
        });
        return redirect()->route('inventory.show',$id);
    }
    public function inventory(int $session){
        $inventory=DB::table('inventory_sessions')->find($session);abort_unless($inventory,404);
        $items=DB::table('inventory_items')->join('copies','copies.id','=','inventory_items.copy_id')->join('books','books.id','=','copies.book_id')->where('inventory_session_id',$session)->select('inventory_items.*','copies.media_id','books.title')->orderByRaw('seen_at IS NOT NULL')->orderBy('books.title')->paginate(40);
        $total=DB::table('inventory_items')->where('inventory_session_id',$session)->count();
        $seen=DB::table('inventory_items')->where('inventory_session_id',$session)->whereNotNull('seen_at')->count();
        return view('library.inventory',compact('inventory','items','total','seen'));
    }
    public function mark(Request $r,int $session){
        $d=$r->validate(['media_id'=>'required|string|max:7']);$copy=$this->copy($d['media_id']);
        DB::transaction(function()use($session,$copy){
            $s=DB::table('inventory_sessions')->find($session);abort_unless($s,404);abort_if($s->closed_at,409);
            $q=DB::table('inventory_items')->where('inventory_session_id',$session)->where('copy_id',$copy->id);
            if(!$q->exists())throw ValidationException::withMessages(['media_id'=>'Exemplar gehört nicht zum erwarteten Bestand dieser Inventur.']);
            $q->whereNull('seen_at')->update(['seen_at'=>now()]);
        });
        return back()->with('success','Exemplar bestätigt.');
    }
    public function closeInventory(int $session){
        DB::table('inventory_sessions')->where('id',$session)->whereNull('closed_at')->update(['closed_at'=>now()]);
        return back()->with('success','Inventur abgeschlossen.');
    }
    public function wishes(){
        return view('library.wishes',['items'=>DB::table('wish_items')->join('users','users.id','=','wish_items.user_id')->select('wish_items.*','users.name as requester')->orderByDesc('wish_items.id')->paginate(30)]);
    }
    public function wish(Request $r){
        $d=$r->validate(['title'=>'required|string|max:255','author'=>'nullable|string|max:255','isbn'=>'nullable|string|max:32','note'=>'nullable|string|max:3000']);
        $isbn=Isbn::toIsbn13($d['isbn']??'');if(!empty($d['isbn'])&&!$isbn)throw ValidationException::withMessages(['isbn'=>'Ungültige ISBN.']);
        unset($d['isbn']);DB::table('wish_items')->insert($d+['isbn13'=>$isbn,'user_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Wunsch gespeichert.');
    }
    public function fulfill(Request $r,int $wish){
        $d=$r->validate(['book_id'=>'required|exists:books,id']);abort_unless(Book::whereKey($d['book_id'])->exists(),404);
        DB::table('wish_items')->where('id',$wish)->update(['book_id'=>$d['book_id'],'updated_at'=>now()]);
        return back()->with('success','Wunsch mit Bestand verknüpft.');
    }
    public function deleteWish(int $wish){DB::table('wish_items')->where('id',$wish)->delete();return back()->with('success','Wunsch entfernt.');}
}
