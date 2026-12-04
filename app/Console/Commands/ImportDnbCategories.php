<?php

namespace App\Console\Commands;

use App\Models\Classification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ImportDnbCategories extends Command
{
    protected $signature = 'library:ddc-import';
    protected $description = 'Import the CC0 DNB subject categories from the official RDF vocabulary';

    public function handle(): int
    {
        $response = Http::timeout(30)->accept('application/rdf+xml')->get('https://d-nb.info/standards/classification/ddc-sc');
        if (! $response->successful()) {
            $this->error('DNB vocabulary unavailable.');
            return self::FAILURE;
        }
        $xml = simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NONET);
        if (! $xml) {
            $this->error('Invalid RDF/XML.');
            return self::FAILURE;
        }
        $xml->registerXPathNamespace('rdf', 'http://www.w3.org/1999/02/22-rdf-syntax-ns#');
        $xml->registerXPathNamespace('skos', 'http://www.w3.org/2004/02/skos/core#');
        $categories = [];
        foreach ($xml->xpath('//*[@rdf:about]') ?: [] as $node) {
            $uri = (string) $node->attributes('http://www.w3.org/1999/02/22-rdf-syntax-ns#')->about;
            if (! preg_match('~(?:^|#)SG_?(\d{3}(?:[_.]\d+)?|[BKS])$~D', $uri, $match)) {
                continue;
            }
            $code = str_replace('_', '.', $match[1]);
            $node->registerXPathNamespace('skos', 'http://www.w3.org/2004/02/skos/core#');
            foreach ($node->xpath('./skos:prefLabel') ?: [] as $label) {
                if ((string) $label->attributes('http://www.w3.org/XML/1998/namespace')->lang === 'de') {
                    $categories[$code] = trim((string) $label);
                    break;
                }
            }
        }
        if (count($categories) < 90 || ! isset($categories['004'], $categories['330'], $categories['B'])) {
            $this->error('Incomplete DNB vocabulary; no changes made.');
            return self::FAILURE;
        }
        DB::transaction(function () use ($categories) {
            foreach ($categories as $code => $name) {
                $code = (string) $code;
                // Main classes already occupy 000, 100, etc.; preserve their IDs and labels.
                $rootCode = ctype_digit($code[0]) ? $code[0].'00' : null;
                if ($code === $rootCode) {
                    continue;
                }
                $root = $rootCode ? Classification::where('code', $rootCode)->firstOrFail() : null;
                $division = $root && substr($code, 0, 2).'0' !== $rootCode
                    ? substr($code, 0, 2).'0' : null;
                $parent = $root;
                if ($division && $division !== $code) {
                    $parent = Classification::firstOrCreate(['code' => $division], [
                        'name' => $categories[$division] ?? 'DDC '.$division,
                        'parent_id' => $root->id, 'level' => 2,
                    ]);
                }
                Classification::updateOrCreate(['code' => $code], [
                    'name' => $name, 'parent_id' => $parent?->id,
                    'level' => $parent ? min(3, $parent->level + 1) : 1,
                ]);
            }
        });
        $this->info(count($categories).' DNB categories processed.');
        return self::SUCCESS;
    }
}
