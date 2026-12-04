<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Copy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CopyController extends Controller
{
    public function store(Request $request, Book $book)
    {
        $data = $this->validated($request);
        $book->copies()->create($data);

        if ($request->boolean('continue_scanning')) {
            $request->session()->put('catalog.capture_defaults', [
                'owner_id' => (int) $data['owner_id'],
                'location_id' => (int) $data['location_id'],
                'shelf_id' => isset($data['shelf_id']) ? (int) $data['shelf_id'] : null,
            ]);
            $request->session()->forget('catalog.metadata_lookup');

            return redirect()->route('books.create')->with('success', 'Exemplar gespeichert. Das nächste Buch kann erfasst werden.');
        }

        return back()->with('success', 'Exemplar hinzugefügt.');
    }

    public function update(Request $request, Copy $copy)
    {
        abort_unless($copy->book()->exists(), 404);
        $copy->update($this->validated($request));

        return back()->with('success', 'Exemplar aktualisiert.');
    }

    public function destroy(Copy $copy)
    {
        abort_unless($copy->book()->exists(), 404);
        if (\Illuminate\Support\Facades\DB::table('loans')->where('copy_id',$copy->id)->whereNull('returned_on')->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['copy'=>'Zuerst die Ausleihe zurücknehmen.']);
        $copy->delete();

        return back()->with('success', 'Exemplar in den Papierkorb verschoben.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'owner_id' => ['required', 'integer', 'exists:owners,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'shelf_id' => ['nullable', 'integer', Rule::exists('shelves', 'id')->where('location_id', $request->input('location_id'))],
            'condition_note' => ['nullable', 'string', 'max:3000'],
        ]);
    }
}
