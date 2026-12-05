<?php

namespace App\Http\Controllers;

use App\Models\Book;

class CatalogExportController extends Controller
{
    public function download()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Buch-ID', 'Titel', 'Untertitel', 'Autoren', 'ISBN-13', 'ISSN', 'DOI', 'Band', 'Heftnummer', 'Spieldauer (Min.)', 'Kartenmaßstab', 'Medientyp', 'Verlag', 'Jahr', 'Auflage', 'Seiten', 'Sprache', 'Klassifikation', 'Schlagwörter', 'Exemplar-ID', 'Medien-ID', 'Besitzer', 'Standort', 'Regal'], ';', '"', '');

            Book::with(['people', 'classification', 'keywords', 'copies.owner', 'copies.location', 'copies.shelf'])
                ->chunkById(100, function ($books) use ($out) {
                    foreach ($books as $book) {
                        $common = [
                            $book->id, $book->title, $book->subtitle,
                            $book->people->where('pivot.role', 'author')->pluck('name')->join('; '),
                            $book->isbn13, $book->issn, $book->doi, $book->volume, $book->issue, $book->duration_minutes, $book->map_scale, $book->media_type, $book->publisher, $book->publication_year, $book->edition,
                            $book->page_count, $book->language, $book->classification?->code,
                            $book->keywords->pluck('name')->join('; '),
                        ];
                        foreach ($book->copies->isEmpty() ? [null] : $book->copies as $copy) {
                            $row = array_merge($common, [
                                $copy?->id, $copy?->media_id, $copy?->owner?->name, $copy?->location?->name, $copy?->shelf?->name,
                            ]);
                            fputcsv($out, array_map([$this, 'safeCell'], $row), ';', '"', '');
                        }
                    }
                });
            fclose($out);
        }, 'bibliothekskatalog-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function safeCell(mixed $value): string
    {
        $text = (string) $value;
        return preg_match('/^(?:[\x00-\x20]*[=+\-@]|\t|\r|\n)/u', $text) ? "'".$text : $text;
    }
}
