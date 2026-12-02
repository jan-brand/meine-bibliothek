<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\BookMetadataLookup;
use App\Support\Isbn;
use Illuminate\Http\Request;

class BookMetadataController extends Controller
{
    public function lookup(Request $request, BookMetadataLookup $service)
    {
        $data = $request->validate(['isbn' => ['required', 'string', 'max:32']]);
        $isbn = Isbn::toIsbn13($data['isbn']);

        if (! $isbn) {
            return response()->json(['message' => 'Ungültige ISBN.'], 422);
        }

        $existing = Book::withTrashed()->where('isbn13', $isbn)->first();
        if ($existing) {
            return response()->json([
                'isbn13' => $isbn,
                'existing' => [
                    'title' => $existing->title,
                    'url' => $existing->trashed() ? null : route('books.show', $existing),
                    'trashed' => $existing->trashed(),
                ],
                'fields' => [],
                'suggestions' => [],
            ]);
        }

        return response()->json([
            'isbn13' => $isbn,
            'existing' => null,
            ...$service->lookup($isbn),
        ]);
    }
}
