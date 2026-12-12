<?php
namespace App\Http\Controllers;
use App\Models\{Book, Copy, Person, Classification, Owner, Location, ReadingStatus, User, LibraryCollection};
class LibraryDashboardController extends Controller {
    public function __invoke() {
        $counts = ['Buchausgaben'=>Book::count(), 'Exemplare'=>Copy::whereHas('book')->count(), 'Autoren'=>Person::whereHas('books', fn($q)=>$q->where('book_person.role','author'))->count()];
        $classes = Classification::whereNull('parent_id')->orderBy('code')->get();
        $distribution = $classes->map(function($class) {
            $ids = collect([$class->id]);
            for ($i=0;$i<2;$i++) $ids=$ids->merge(Classification::whereIn('parent_id',$ids)->pluck('id'))->unique();
            return ['class'=>$class,'count'=>Book::whereIn('classification_id',$ids)->count()];
        });
        $owners = Owner::withCount(['copies as active_copies_count'=>fn($q)=>$q->whereHas('book')])->orderBy('name')->get();
        $locations = Location::withCount(['copies as active_copies_count'=>fn($q)=>$q->whereHas('book')])->orderBy('name')->get();
        $years = Book::whereNotNull('publication_year')->selectRaw('CAST(publication_year / 10 AS INTEGER) * 10 as decade, count(*) as total')->groupBy('decade')->orderBy('decade')->get();
        $reading = User::orderBy('name')->get()->map(function($user) use ($counts){
            $statuses=ReadingStatus::where('user_id',$user->id)->whereHas('book')->selectRaw('status,count(*) as total')->groupBy('status')->pluck('total','status');
            return ['name'=>$user->name,'statuses'=>$statuses,'untracked'=>$counts['Buchausgaben']-$statuses->sum()];
        });
        $counts['Sammlungen und Reihen']=LibraryCollection::count();
        $activeLoans=\Illuminate\Support\Facades\DB::table('loans')->whereNull('returned_on');
        $counts['Offene Ausleihen']=(clone $activeLoans)->count();
        $counts['Überfällige Ausleihen']=(clone $activeLoans)->where('due_on','<',today()->toDateString())->count();
        $counts['Verfügbare Exemplare']=Copy::whereHas('book')->whereNotIn('id',(clone $activeLoans)->select('copy_id'))->count();
        $types=Book::selectRaw('media_type,count(*) as total')->groupBy('media_type')->orderByDesc('total')->get();
        $quality=['Ohne ISBN'=>Book::whereNull('isbn13')->count(),'Ohne Cover'=>Book::where(fn($q)=>$q->whereNull('cover_url')->orWhere('cover_url',''))->count(),'Ohne Erscheinungsjahr'=>Book::whereNull('publication_year')->count(),'Ohne physische Exemplare'=>Book::doesntHave('copies')->count()];
        return view('library.dashboard', ['counts'=>$counts,'distribution'=>$distribution,'recent'=>Book::latest()->limit(8)->get(),'owners'=>$owners,'locations'=>$locations,'years'=>$years,'reading'=>$reading,'types'=>$types,'quality'=>$quality]);
    }
}
