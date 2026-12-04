<?php
namespace App\Http\Controllers;
use App\Models\{Book, Copy, Person, Classification};
class LibraryDashboardController extends Controller {
    public function __invoke() {
        $counts = ['Buchausgaben'=>Book::count(), 'Exemplare'=>Copy::whereHas('book')->count(), 'Autoren'=>Person::whereHas('books', fn($q)=>$q->where('book_person.role','author'))->count()];
        $classes = Classification::whereNull('parent_id')->orderBy('code')->get();
        $distribution = $classes->map(function($class) {
            $ids = collect([$class->id]);
            for ($i=0;$i<2;$i++) $ids=$ids->merge(Classification::whereIn('parent_id',$ids)->pluck('id'))->unique();
            return ['class'=>$class,'count'=>Book::whereIn('classification_id',$ids)->count()];
        });
        return view('library.dashboard', ['counts'=>$counts,'distribution'=>$distribution,'recent'=>Book::latest()->limit(8)->get()]);
    }
}
