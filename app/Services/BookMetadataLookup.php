<?php

namespace App\Services;

use App\Models\Classification;
use App\Support\Isbn;
use Illuminate\Support\Facades\Http;
use Throwable;

class BookMetadataLookup
{
    /** Sources are queried independently; DNB values take precedence field by field. */
    public function lookup(string $isbn13): array
    {
        $sources = [
            'dnb' => $this->fromDnb($isbn13),
            'open_library' => $this->fromOpenLibrary($isbn13),
            'google_books' => $this->fromGoogleBooks($isbn13),
        ];

        $fields = [];
        $suggestions = [];
        $keywordAuthorities = $sources['dnb']['keyword_authorities'] ?? [];
        unset($sources['dnb']['keyword_authorities']);

        foreach ($sources as $source => $data) {
            foreach ($data as $field => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $suggestions[$field][] = ['source' => $source, 'value' => $value];
                if (! array_key_exists($field, $fields)) {
                    $fields[$field] = $value;
                }
            }
        }

        return ['fields' => $fields, 'suggestions' => $suggestions, 'keyword_authorities' => $keywordAuthorities];
    }

    private function fromDnb(string $isbn): array
    {
        try {
            $response = Http::timeout(8)->accept('application/xml')
                ->get('https://services.dnb.de/sru/dnb', [
                    'version' => '1.1',
                    'operation' => 'searchRetrieve',
                    'query' => 'isbn='.$isbn,
                    'recordSchema' => 'MARC21-xml',
                    'maximumRecords' => 3,
                ]);

            if (! $response->successful()) {
                return [];
            }

            $previous = libxml_use_internal_errors(true);
            try {
                $xml = simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NONET);
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }

            if ($xml === false) {
                return [];
            }

            $xml->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
            foreach ($xml->xpath('//marc:record') ?: [] as $record) {
                $record->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
                $subfields = fn (string $tag, string $code): array =>
                    array_map('strval', $record->xpath('.//marc:datafield[@tag="'.$tag.'"]/marc:subfield[@code="'.$code.'"]') ?: []);
                $first = fn (string $tag, string $code): ?string => ($subfields($tag, $code)[0] ?? null);

                $identifiers = $subfields('020', 'a');
                $matching = false;
                foreach ($identifiers as $identifier) {
                    if (preg_match('/^(?:97[89])?[0-9X\- ]{10,24}/i', trim($identifier), $matches)
                        && Isbn::toIsbn13($matches[0]) === $isbn) {
                        $matching = true;
                        break;
                    }
                    $candidate = preg_split('/[\s(]/', trim($identifier))[0] ?? '';
                    if (Isbn::toIsbn13($candidate) === $isbn) {
                        $matching = true;
                        break;
                    }
                }
                if (! $matching) {
                    continue;
                }

                $yearText = $first('264', 'c') ?: $first('260', 'c') ?: '';
                preg_match('/(?:1[5-9]|20|21)\d{2}/', $yearText, $yearMatch);
                $pages = $first('300', 'a') ?: '';
                preg_match('/\d+/', $pages, $pageMatch);

                $language = $first('041', 'a');
                $language = match ($language) {
                    'ger' => 'de', 'eng' => 'en', 'fre' => 'fr', 'spa' => 'es',
                    default => $language,
                };

                $notations = [];
                $groups = [];
                foreach (['082', '083', '084'] as $tag) {
                    foreach ($record->xpath('.//marc:datafield[@tag="'.$tag.'"]') ?: [] as $field) {
                        $field->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
                        $scheme = strtolower(trim((string) ($field->xpath('./marc:subfield[@code="2"]')[0] ?? '')));
                        if ($tag === '084' && $scheme !== 'sdnb') {
                            continue;
                        }
                        foreach ($field->xpath('./marc:subfield[@code="a"]') ?: [] as $value) {
                            $code = trim((string) $value);
                            if ($tag === '084' || str_ends_with($scheme, 'sdnb')) {
                                if (preg_match('/^(?:\d{3}(?:\.\d+)?|[BKS])$/D', $code)) {
                                    $groups[] = $code;
                                }
                            } elseif (preg_match('/^\d{3}(?:\.\d+)?$/D', $code)) {
                                $notations[] = $code;
                            }
                        }
                    }
                }
                $classification = null;
                foreach (array_unique($notations) as $code) {
                    $classification = Classification::where('code', $code)->first();
                    if (! $classification && ctype_digit($code[0])) {
                        $classification = Classification::where('code', substr($code, 0, 3))->first()
                            ?: Classification::where('code', substr($code, 0, 2).'0')->first()
                            ?: Classification::where('code', $code[0].'00')->first();
                    }
                    if ($classification) break;
                }

                // DNB subject groups are retained as metadata, not treated as exact DDC classes.
                $keywordAuthorities = [];
                foreach ($record->xpath('.//marc:datafield[@tag="650"]') ?: [] as $subject) {
                    $subject->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
                    $label = trim((string) ($subject->xpath('./marc:subfield[@code="a"]')[0] ?? ''), ' .;:/');
                    if ($label === '') {
                        continue;
                    }
                    foreach ($subject->xpath('./marc:subfield[@code="0"]') ?: [] as $identifier) {
                        if (preg_match('~^(?:\(DE-588\)|https?://d-nb\.info/gnd/)([0-9][0-9X-]{2,30})$~i', trim((string) $identifier), $match)) {
                            $keywordAuthorities[] = ['name' => $label, 'gnd_id' => strtoupper($match[1])];
                            break;
                        }
                    }
                }

                $keywords = collect($subfields('650', 'a'))
                    ->map(fn ($v) => trim($v, ' .;:/'))->filter()->unique()->take(12)->join(', ');

                return array_filter([
                    'title' => $this->clean($first('245', 'a')),
                    'subtitle' => $this->clean($first('245', 'b')),
                    'authors' => $this->clean($first('100', 'a')),
                    'publisher' => $this->clean($first('264', 'b') ?: $first('260', 'b')),
                    'publication_year' => isset($yearMatch[0]) ? (int) $yearMatch[0] : null,
                    'page_count' => isset($pageMatch[0]) ? (int) $pageMatch[0] : null,
                    'language' => $language,
                    'classification_id' => $classification?->id,
                    'ddc_notations' => implode('; ', array_unique($notations)),
                    'dnb_subject_groups' => implode('; ', array_unique($groups)),
                    'keywords_text' => $keywords ?: null,
                    'keyword_authorities' => $keywordAuthorities ?: null,
                ], fn ($v) => $v !== null && $v !== '');
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return [];
    }

    private function fromOpenLibrary(string $isbn): array
    {
        try {
            $response = Http::timeout(8)->acceptJson()->get('https://openlibrary.org/api/books', [
                'bibkeys' => 'ISBN:'.$isbn,
                'format' => 'json',
                'jscmd' => 'data',
            ]);

            $data = $response->successful() ? $response->json('ISBN:'.$isbn) : null;
            if (! is_array($data)) {
                return [];
            }

            $year = $this->extractYear($data['publish_date'] ?? null);
            $subjects = collect($data['subjects'] ?? [])->pluck('name')->filter()->take(12)->join(', ');

            return array_filter([
                'title' => $data['title'] ?? null,
                'subtitle' => $data['subtitle'] ?? null,
                'authors' => collect($data['authors'] ?? [])->pluck('name')->filter()->join(', '),
                'publisher' => $data['publishers'][0]['name'] ?? null,
                'publication_year' => $year,
                'page_count' => $data['number_of_pages'] ?? null,
                'cover_url' => $this->httpsUrl($data['cover']['large'] ?? $data['cover']['medium'] ?? null),
                'keywords_text' => $subjects,
            ], fn ($v) => $v !== null && $v !== '');
        } catch (Throwable $exception) {
            report($exception);
        }

        return [];
    }

    private function fromGoogleBooks(string $isbn): array
    {
        try {
            $parameters = ['q' => 'isbn:'.$isbn, 'maxResults' => 5];
            if ($key = config('services.google_books.key')) {
                $parameters['key'] = $key;
            }

            $response = Http::timeout(8)->acceptJson()->get('https://www.googleapis.com/books/v1/volumes', $parameters);
            if (! $response->successful()) {
                return [];
            }

            foreach ($response->json('items', []) as $item) {
                $info = $item['volumeInfo'] ?? [];
                $identifiers = $info['industryIdentifiers'] ?? [];
                $exactEdition = collect($identifiers)->contains(
                    fn ($identifier) => Isbn::toIsbn13($identifier['identifier'] ?? null) === $isbn
                );
                if (! $exactEdition) {
                    continue;
                }

                return array_filter([
                    'title' => $info['title'] ?? null,
                    'subtitle' => $info['subtitle'] ?? null,
                    'authors' => implode(', ', $info['authors'] ?? []),
                    'publisher' => $info['publisher'] ?? null,
                    'publication_year' => $this->extractYear($info['publishedDate'] ?? null),
                    'page_count' => $info['pageCount'] ?? null,
                    'language' => $info['language'] ?? null,
                    'cover_url' => $this->httpsUrl($info['imageLinks']['thumbnail'] ?? null),
                    'description' => isset($info['description'])
                        ? trim(strip_tags($info['description'])) : null,
                    'keywords_text' => implode(', ', $info['categories'] ?? []),
                ], fn ($v) => $v !== null && $v !== '');
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return [];
    }

    private function clean(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        return trim($value, " \t\n\r\0\x0B/:;,.") ?: null;
    }

    private function extractYear(?string $value): ?int
    {
        if ($value && preg_match('/(?:1[5-9]|20|21)\d{2}/', $value, $match)) {
            return (int) $match[0];
        }

        return null;
    }

    private function httpsUrl(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        $url = preg_replace('/^http:\/\//', 'https://', $value);

        return str_starts_with($url, 'https://') ? $url : null;
    }
}
