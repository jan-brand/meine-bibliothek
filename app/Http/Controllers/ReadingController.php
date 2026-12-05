<?php

namespace App\Http\Controllers;

use App\Models\{Annotation, Book, ReadingStatus};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReadingController extends Controller
{
    public function status(Request $request, Book $book)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['unread', 'reading', 'finished', 'abandoned'])],
            'on_wishlist' => ['sometimes', 'boolean'],
            'started_at' => ['nullable', 'date'],
            'finished_at' => ['nullable', 'date', 'after_or_equal:started_at'],
        ]);

        ReadingStatus::updateOrCreate(
            ['book_id' => $book->id, 'user_id' => $request->user()->id],
            ['status' => $data['status'], 'on_wishlist' => $request->boolean('on_wishlist'),
             'started_at' => $data['started_at'] ?? null, 'finished_at' => $data['finished_at'] ?? null]
        );

        return back()->with('success', 'Lesestatus aktualisiert.');
    }

    public function annotate(Request $request, Book $book)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'is_shared' => ['sometimes', 'boolean'],
        ]);

        $book->annotations()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'is_shared' => $request->boolean('is_shared'),
        ]);

        return back()->with('success', 'Anmerkung gespeichert.');
    }

    public function updateAnnotation(Request $request, Annotation $annotation)
    {
        abort_unless($annotation->user_id === $request->user()->id, 403);
        abort_unless(Book::whereKey($annotation->book_id)->exists(), 404);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'is_shared' => ['sometimes', 'boolean'],
        ]);

        $annotation->update([
            'body' => $data['body'],
            'is_shared' => $request->boolean('is_shared'),
        ]);

        return back()->with('success', 'Anmerkung aktualisiert.');
    }

    public function destroyAnnotation(Request $request, Annotation $annotation)
    {
        abort_unless($annotation->user_id === $request->user()->id, 403);
        abort_unless(Book::whereKey($annotation->book_id)->exists(), 404);
        $annotation->delete();

        return back()->with('success', 'Anmerkung gelöscht.');
    }
}
