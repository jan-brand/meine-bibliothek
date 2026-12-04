<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MetadataProvenance
{
    public function capture(Book $book, Request $request): void
    {
        $lookup = $request->session()->get('catalog.metadata_lookup', []);
        if (! $book->isbn13 || ($lookup['isbn13'] ?? null) !== $book->isbn13) {
            return;
        }

        foreach ($lookup['suggestions'] ?? [] as $field => $options) {
            if (! in_array($field, ['title', 'subtitle', 'publisher', 'publication_year', 'edition', 'page_count', 'language', 'cover_url', 'description', 'classification_id', 'ddc_notations', 'dnb_subject_groups', 'authors', 'keywords_text'], true)) {
                continue;
            }

            $submitted = in_array($field, ['authors', 'keywords_text'], true)
                ? $request->input($field) : $book->getAttribute($field);

            foreach ($options as $option) {
                if (! in_array($option['source'], ['dnb', 'open_library', 'google_books'], true)) {
                    continue;
                }

                $matches = (string) $submitted === (string) $option['value'];
                DB::table('book_field_sources')->updateOrInsert([
                    'book_id' => $book->id,
                    'field_name' => $field,
                    'source' => $option['source'],
                ], [
                    'retrieved_value' => (string) $option['value'],
                    'fetched_at' => $lookup['fetched_at'],
                    'confirmed_at' => $matches ? now() : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function invalidateChanged(Book $book, Request $request): void
    {
        $rows = DB::table('book_field_sources')->where('book_id', $book->id)->whereNotNull('confirmed_at')->get();
        foreach ($rows as $row) {
            $current = in_array($row->field_name, ['authors', 'keywords_text'], true)
                ? $request->input($row->field_name) : $book->getAttribute($row->field_name);
            if ($book->wasChanged('isbn13') || (string) $current !== (string) $row->retrieved_value) {
                DB::table('book_field_sources')->where('id', $row->id)->update(['confirmed_at' => null, 'updated_at' => now()]);
            }
        }
    }
}
