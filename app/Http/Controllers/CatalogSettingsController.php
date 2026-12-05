<?php

namespace App\Http\Controllers;

use App\Models\{Owner, Location, Shelf, Keyword};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CatalogSettingsController extends Controller
{
    private const TYPES = [
        'owners' => Owner::class,
        'locations' => Location::class,
        'shelves' => Shelf::class,
        'keywords' => Keyword::class,
    ];

    public function index()
    {
        return view('settings.catalog', [
            'owners' => Owner::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'shelves' => Shelf::with('location')->orderBy('name')->get(),
            'allKeywords' => Keyword::orderBy('name')->get(),
            'keywords' => Keyword::withCount('books')->orderBy('name')->paginate(50),
        ]);
    }

    public function save(Request $request, string $type, ?int $id = null)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $class = self::TYPES[$type];
        $model = $id ? $class::findOrFail($id) : new $class();
        $request->merge(['name' => Str::squish((string) $request->input('name'))]);

        $rules = ['name' => ['required', 'string', 'max:100']];
        if ($type === 'keywords') {
            $request->merge(['normalized_name' => Str::lower($request->input('name'))]);
            $rules['normalized_name'] = ['required', Rule::unique('keywords')->ignore($model->id)];
        } elseif ($type === 'shelves') {
            $rules['location_id'] = ['required', 'integer', 'exists:locations,id'];
            $rules['name'][] = Rule::unique('shelves')->where('location_id', $request->input('location_id'))->ignore($model->id);
        } else {
            $rules['name'][] = Rule::unique($type)->ignore($model->id);
        }

        $data = $request->validate($rules);
        if ($type === 'shelves' && $id && (int) $data['location_id'] !== (int) $model->location_id) {
            abort(422, 'Ein bestehendes Regal kann nicht an einen anderen Standort verschoben werden.');
        }
        $model->fill($data)->save();

        return redirect()->route('settings.catalog')->with('success', 'Eintrag gespeichert.');
    }

    public function destroyKeyword(Keyword $keyword)
    {
        abort_if(DB::table('book_keyword')->where('keyword_id', $keyword->id)->exists(), 422, 'Das Schlagwort wird noch verwendet.');
        $keyword->delete();

        return redirect()->route('settings.catalog')->with('success', 'Schlagwort gelöscht.');
    }

    public function mergeKeywords(Request $request, Keyword $keyword)
    {
        $data = $request->validate([
            'target_id' => ['required', 'integer', 'exists:keywords,id', Rule::notIn([$keyword->id])],
        ]);
        DB::transaction(function () use ($keyword, $data) {
            $target = Keyword::findOrFail($data['target_id']);
            abort_if($keyword->gnd_id && $target->gnd_id && $keyword->gnd_id !== $target->gnd_id, 422, 'Unterschiedliche GND-Kennungen können nicht zusammengeführt werden.');
            $ids = DB::table('book_keyword')->where('keyword_id', $keyword->id)->pluck('book_id');
            foreach ($ids as $bookId) {
                DB::table('book_keyword')->insertOrIgnore(['book_id' => $bookId, 'keyword_id' => $target->id]);
            }
            $gnd = $keyword->gnd_id;
            $keyword->delete();
            if ($gnd && ! $target->gnd_id) {
                $target->update(['gnd_id' => $gnd]);
            }
        });
        return redirect()->route('settings.catalog')->with('success', 'Schlagwörter zusammengeführt.');
    }
}
