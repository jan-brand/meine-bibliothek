<?php

namespace App\Http\Controllers;

use App\Models\{Book, Classification, Copy, Keyword, Location, Owner, Person, Shelf};
use App\Support\Isbn;
use App\Support\MediaDetails;
use App\Support\MediaTypes;
use App\Support\MediaId;
use App\Services\MetadataProvenance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::query()->with(['people', 'classification'])->withCount('copies');

        $request->validate([
            'q'=>'nullable|string|max:255',
            'owner'=>'nullable|integer','location'=>'nullable|integer','shelf'=>'nullable|integer',
            'classification'=>'nullable|integer','keyword'=>'nullable|integer','language'=>'nullable|string|max:10',
            'media_id'=>'nullable|string|max:32',
            'reading'=>'nullable|in:unread,reading,finished,abandoned,wishlist',
            'availability'=>'nullable|in:available,loaned,no_copies',
        ]);
        if ($search = trim((string)$request->query('q',''))) {
            $terms=preg_split('/\\s+/u',$search,-1,PREG_SPLIT_NO_EMPTY);
            $identifier=Isbn::toIsbn13($search);
            $mediaId=MediaId::normalize($search);
            $query->where(function($all) use($terms,$identifier,$mediaId){
                if($identifier)$all->orWhere('isbn13',$identifier);
                if($mediaId)$all->orWhereHas('copies',fn($q)=>$q->where('media_id',$mediaId));
                $all->orWhere(function($words) use($terms){
                    foreach($terms as $term){
                        $pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$term).'%';
                        $words->where(function($q) use($pattern){
                            foreach(['title','subtitle','isbn13','issn','doi','publisher'] as $field)
                                $q->orWhereRaw("$field LIKE ? ESCAPE '!'",[$pattern]);
                            $q->orWhereHas('people',fn($p)=>$p->whereRaw("name LIKE ? ESCAPE '!'",[$pattern]))
                              ->orWhereHas('keywords',fn($p)=>$p->whereRaw("name LIKE ? ESCAPE '!'",[$pattern]));
                        });
                    }
                });
            });
        }
        $userId=$request->user()->id;
        if($reading=$request->query('reading')){
            if($reading==='unread'){
                $query->whereDoesntHave('readingStatuses',fn($q)=>$q->where('user_id',$userId)->where('status','!=','unread'));
            }else{
                $query->whereHas('readingStatuses',fn($q)=>$q->where('user_id',$userId)->where($reading==='wishlist'?'on_wishlist':'status',$reading==='wishlist'?true:$reading));
            }
        }
        if($availability=$request->query('availability')){
            if($availability==='no_copies')$query->doesntHave('copies');
            else $query->whereHas('copies',function($q) use($availability){
                $active=DB::table('loans')->whereNull('returned_on')->select('copy_id');
                if($availability==='loaned')$q->whereIn('copies.id',$active);
                else $q->whereNotIn('copies.id',$active);
            });
        }

        if ($media = trim((string)$request->query('media_id',''))) {
            $normalized = MediaId::normalize($media);
            if (!$normalized) {
                throw ValidationException::withMessages(['media_id'=>'Ungültige Medien-ID. Bitte Prüfzeichen und Schreibweise kontrollieren.']);
            }
        } else {
            $normalized = null;
        }
        $copyFilters = array_filter([
            'media_id' => $normalized,
            'owner_id' => $request->query('owner'),
            'location_id' => $request->query('location'),
            'shelf_id' => $request->query('shelf'),
        ], fn ($value) => $value !== null && $value !== '');

        if ($copyFilters) {
            $query->whereHas('copies', function ($copies) use ($copyFilters) {
                foreach ($copyFilters as $column => $value) {
                    $copies->where($column, $value);
                }
            });
        }

        if ($classification = $request->query('classification')) {
            $ids = Classification::where('id', $classification)->pluck('id');
            // Include descendants in a three-level hierarchy.
            foreach (range(1, 2) as $unused) {
                $ids = $ids->merge(Classification::whereIn('parent_id', $ids)->pluck('id'))->unique();
            }
            $query->whereIn('classification_id', $ids);
        }

        if ($keyword = $request->query('keyword')) {
            $query->whereHas('keywords', fn ($q) => $q->where('keywords.id', $keyword));
        }

        if ($language = $request->query('language')) {
            $query->where('language', $language);
        }

        $advanced=$request->validate([
            'issn'=>'nullable|string|max:20','doi'=>'nullable|string|max:300',
            'media_type'=>['nullable',Rule::in(array_keys(MediaTypes::LABELS))],
            'year_from'=>'nullable|integer|min:1450|max:2200',
            'year_to'=>'nullable|integer|min:1450|max:2200',
            'author'=>'nullable|string|max:255',
            'publisher'=>'nullable|string|max:255',
            'collection'=>'nullable|integer|exists:library_collections,id',
        ]);
        if(!empty($advanced['media_type']))$query->where('media_type',$advanced['media_type']);
        if(!empty($advanced['year_from']))$query->where('publication_year','>=',$advanced['year_from']);
        if(!empty($advanced['year_to']))$query->where('publication_year','<=',$advanced['year_to']);
        if(!empty($advanced['author']))$query->whereHas('people',fn($q)=>$q->where('book_person.role','author')->where('name','like','%'.$advanced['author'].'%'));
        if(!empty($advanced['publisher']))$query->where('publisher','like','%'.$advanced['publisher'].'%');
        if(!empty($advanced['collection']))$query->whereIn('id',DB::table('book_library_collection')->where('library_collection_id',$advanced['collection'])->select('book_id'));
        foreach(['issn','doi'] as $identifier){
            if(!empty($advanced[$identifier])){
                $value=MediaDetails::$identifier($advanced[$identifier]);
                if(!$value)throw ValidationException::withMessages([$identifier=>'Ungültiges Kennungsformat.']);
                $query->whereRaw('LOWER('.$identifier.') = ?', [strtolower($value)]);
            }
        }
        $sort = $request->query('sort', $request->user()->catalog_sort ?? 'title');
        $catalogView = $request->query('view', $request->user()->catalog_view ?? 'table')==='covers'?'covers':'table';
        match ($sort) {
            'year' => $query->orderByDesc('publication_year')->orderBy('title'),
            'newest' => $query->latest(),
            'author' => $query->orderBy(
                Person::query()->select('people.name')
                    ->join('book_person', 'book_person.person_id', '=', 'people.id')
                    ->whereColumn('book_person.book_id', 'books.id')
                    ->where('book_person.role', 'author')->orderBy('people.name')->limit(1)
            )->orderBy('title'),
            default => $query->orderBy('title'),
        };

        return view('books.index', [
            'books' => $query->orderBy('books.id')->paginate((int)($request->user()->catalog_page_size ?? 20))->withQueryString(),
            'catalogView'=>$catalogView,'catalogSort'=>$sort,
            'savedSearches'=>DB::table('saved_searches')->where('user_id',$request->user()->id)->orderBy('name')->get(),
            'collections'=>\App\Models\LibraryCollection::orderBy('name')->get(),
            'owners' => Owner::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'shelves' => Shelf::with('location')->orderBy('name')->get(),
            'classifications' => Classification::orderBy('code')->get(),
            'keywords' => Keyword::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('books.form', $this->formData() + [
            'book' => new Book(['isbn13' => $request->query('isbn'), 'title' => mb_substr((string)$request->query('title',''),0,255)]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->validateCopy($request);

        $book = DB::transaction(function () use ($request, $data) {
            $book = Book::create($data + ['created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
            $this->syncMetadata($book, $request);
            app(MetadataProvenance::class)->capture($book, $request);
            Copy::create([
                'book_id' => $book->id,
                'owner_id' => $request->integer('owner_id'),
                'location_id' => $request->integer('location_id'),
                'shelf_id' => $request->filled('shelf_id') ? $request->integer('shelf_id') : null,
            ]);

            return $book;
        });

        $request->session()->forget('catalog.metadata_lookup');

        if ($request->boolean('continue_scanning')) {
            $request->session()->put('catalog.capture_defaults', [
                'owner_id' => $request->integer('owner_id'),
                'location_id' => $request->integer('location_id'),
                'shelf_id' => $request->filled('shelf_id') ? $request->integer('shelf_id') : null,
            ]);

            return redirect()->route('books.create')->with('success', 'Buch gespeichert. Das nächste Buch kann erfasst werden.');
        }

        $request->session()->forget('catalog.capture_defaults');

        return redirect()->route('books.show', $book)->with('success', 'Buch und Exemplar wurden angelegt.');
    }

    public function show(Book $book)
    {
        $book->load([
            'classification.parent.parent',
            'people',
            'keywords',
            'copies.owner',
            'copies.location',
            'copies.shelf',
            'readingStatuses.user',
            'annotations' => fn ($q) => $q->where(fn ($v) => $v->where('is_shared', true)
                ->orWhere('user_id', auth()->id()))->with('user')->latest(),
        ]);

        return view('books.show', [
            'book' => $book,
            'owners' => Owner::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'shelves' => Shelf::orderBy('name')->get(),
            'myStatus' => $book->readingStatuses->firstWhere('user_id', auth()->id()),
            'sources' => DB::table('book_field_sources')->where('book_id', $book->id)->orderBy('field_name')->get(),
            'history' => DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
                ->where(function ($query) use ($book) {
                    $query->where(fn ($q) => $q->where('entity_type', 'books')->where('entity_id', $book->id))
                        ->orWhere(fn ($q) => $q->where('entity_type', 'copies')->whereIn('entity_id', $book->copies()->withTrashed()->select('copies.id')));
                })->select('audit_logs.*', 'users.name as actor')->orderByDesc('audit_logs.id')->limit(50)->get(),
        ]);
    }

    public function edit(Book $book)
    {
        $book->load(['people', 'keywords']);

        return view('books.form', $this->formData() + compact('book') + ['isEdit' => true]);
    }

    public function update(Request $request, Book $book)
    {
        $data = $this->validated($request, $book);

        DB::transaction(function () use ($request, $data, $book) {
            $book->update($data + ['updated_by' => $request->user()->id]);
            $this->syncMetadata($book, $request);
            app(MetadataProvenance::class)->invalidateChanged($book, $request);
        });

        return redirect()->route('books.show', $book)->with('success', 'Buchdaten aktualisiert.');
    }

    public function destroy(Book $book)
    {
        if (DB::table('loans')->whereIn('copy_id',$book->copies()->select('id'))->whereNull('returned_on')->exists()) throw ValidationException::withMessages(['book'=>'Zuerst offene Ausleihen zurücknehmen.']);
        $book->delete();

        return redirect()->route('books.index')->with('success', 'Buch in den Papierkorb verschoben.');
    }

    private function formData(): array
    {
        return [
            'classifications' => Classification::orderBy('code')->get(),
            'keywords' => Keyword::orderBy('name')->get(),
            'owners' => Owner::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'shelves' => Shelf::orderBy('name')->get(),
        ];
    }

    private function validated(Request $request, ?Book $book = null): array
    {
        $data = $request->validate([
            'media_type'=>['sometimes','required',Rule::in(array_keys(MediaTypes::LABELS))],
            'issn'=>'nullable|string|max:20','doi'=>'nullable|string|max:300','volume'=>'nullable|string|max:80','issue'=>'nullable|string|max:80','duration_minutes'=>'nullable|integer|min:1|max:100000','map_scale'=>'nullable|string|max:80',
            'isbn' => ['nullable', 'string', 'max:32'],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'publication_year' => ['nullable', 'integer', 'between:1450,'.(now()->year + 2)],
            'edition' => ['nullable', 'string', 'max:255'],
            'page_count' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'language' => ['nullable', 'string', 'max:10'],
            'cover_url' => ['nullable', 'url', 'starts_with:https://', 'max:2048'],
            'description' => ['nullable', 'string', 'max:30000'],
            'ddc_notations' => ['nullable', 'string', 'max:2000'],
            'dnb_subject_groups' => ['nullable', 'string', 'max:2000'],
            'classification_id' => ['required', 'integer', 'exists:classifications,id'],
            'authors' => ['nullable', 'string', 'max:3000'],
            'keywords_text' => ['nullable', 'string', 'max:3000'],
        ]);

        foreach(['issn','doi'] as $identifier){
            if(!empty($data[$identifier])){
                $normalized=MediaDetails::$identifier($data[$identifier]);
                if(!$normalized)throw ValidationException::withMessages([$identifier=>'Ungültiges Kennungsformat oder Prüfzeichen.']);
                $data[$identifier]=$normalized;
            }
        }
        $isbnInput = trim((string) ($data['isbn'] ?? ''));
        $isbn13 = Isbn::toIsbn13($isbnInput);

        if ($isbnInput !== '' && ! $isbn13) {
            throw ValidationException::withMessages(['isbn' => 'Bitte eine gültige ISBN-10 oder ISBN-13 eingeben.']);
        }

        if ($isbn13) {
            $existing = Book::withTrashed()->where('isbn13', $isbn13)->when($book, fn ($q) => $q->where('id', '!=', $book->id))->first();
            if ($existing) {
                throw ValidationException::withMessages(['isbn' => 'Diese Ausgabe existiert bereits (Buch #'.$existing->id.'). Bitte den vorhandenen Eintrag verwenden bzw. aus dem Papierkorb wiederherstellen.']);
            }
        }

        unset($data['isbn'], $data['authors'], $data['keywords_text']);
        $data['isbn13'] = $isbn13;
        $data['isbn10'] = strlen(preg_replace('/[^0-9X]/i', '', $isbnInput)) === 10
            ? strtoupper(preg_replace('/[^0-9X]/i', '', $isbnInput)) : null;

        return $data;
    }

    private function validateCopy(Request $request): void
    {
        $request->validate([
            'owner_id' => ['required', 'integer', 'exists:owners,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'shelf_id' => ['nullable', 'integer', Rule::exists('shelves', 'id')->where('location_id', $request->input('location_id'))],
        ]);
    }

    private function syncMetadata(Book $book, Request $request): void
    {
        $authors = collect(preg_split('/[,;]+/u', (string) $request->input('authors', '')))
            ->map(fn ($value) => trim($value))->filter()->unique()->take(20);
        $book->people()->wherePivot('role', 'author')->detach();
        foreach ($authors as $name) {
            $person = Person::firstOrCreate(['name' => $name]);
            $book->people()->attach($person->id, ['role' => 'author']);
        }

        $keywords = collect(preg_split('/[,;]+/u', (string) $request->input('keywords_text', '')))
            ->map(fn ($value) => trim($value))->filter()->unique(fn ($value) => Str::lower($value))->take(30);
        $ids = [];
        foreach ($keywords as $name) {
            $normalized = Str::lower(preg_replace('/\s+/u', ' ', $name));
            $ids[] = Keyword::firstOrCreate(['normalized_name' => $normalized], ['name' => $name])->id;
        }
        $book->keywords()->sync(array_unique($ids));

        $lookup = $request->session()->get('catalog.metadata_lookup', []);
        if ($book->isbn13 && ($lookup['isbn13'] ?? null) === $book->isbn13) {
            foreach ($lookup['keyword_authorities'] ?? [] as $authority) {
                $normalized = Str::lower(Str::squish($authority['name']));
                $keyword = Keyword::whereIn('id', $ids)->where('normalized_name', $normalized)->first();
                if ($keyword && ! $keyword->gnd_id && ! Keyword::where('gnd_id', $authority['gnd_id'])->exists()) {
                    $keyword->update(['gnd_id' => $authority['gnd_id']]);
                }
            }
        }
    }
}
