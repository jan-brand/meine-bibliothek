<?php

namespace App\Http\Controllers;

use App\Models\{Book, Classification};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class ClassificationController extends Controller
{
    public function index(Request $request)
    {
        $all = Classification::orderBy('code')->get();
        $counts = Book::query()->selectRaw('classification_id, count(*) as total')->groupBy('classification_id')->pluck('total','classification_id');
        $q = trim((string)$request->query('q',''));
        $visible = $all;
        if ($q !== '') {
            $visible = $all->filter(fn($c)=>str_contains(mb_strtolower($c->code.' '.$c->name), mb_strtolower($q)));
        }
        return view('library.classifications', compact('all','visible','counts','q'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code'=>['required','string','regex:/^\d{3}$/D',Rule::unique('classifications')],
            'name'=>'required|string|max:255',
        ]);
        $code = $data['code'];
        if (substr($code,1)==='00') {
            $parent = null; $level=1;
        } elseif (str_ends_with($code,'0')) {
            $parent=Classification::where('code',$code[0].'00')->first(); $level=2;
        } else {
            $division=substr($code,0,2).'0';
            $parent=Classification::where('code',$division)->first(); $level=3;
        }
        if ($level>1 && !$parent) {
            throw ValidationException::withMessages(['code'=>'Bitte zuerst die übergeordnete DDC-Klasse anlegen.']);
        }
        Classification::create($data+['parent_id'=>$parent?->id,'level'=>$level]);
        return back()->with('success','Klassifikation angelegt.');
    }

    public function update(Request $request, Classification $classification)
    {
        $classification->update($request->validate(['name'=>'required|string|max:255']));
        return back()->with('success','Bezeichnung aktualisiert.');
    }

    public function destroy(Classification $classification)
    {
        DB::transaction(function() use ($classification) {
            if ((int)$classification->level===1 || $classification->children()->exists() || Book::withTrashed()->where('classification_id',$classification->id)->exists()) {
                throw ValidationException::withMessages(['classification'=>'Hauptklassen, verwendete Klassen und Klassen mit Unterklassen können nicht gelöscht werden.']);
            }
            $classification->delete();
        });
        return back()->with('success','Unbenutzte Klassifikation gelöscht.');
    }
}
