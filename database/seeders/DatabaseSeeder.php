<?php

namespace Database\Seeders;

use App\Models\Classification;
use App\Models\Location;
use App\Models\Owner;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Person A', 'Person B'] as $name) {
            Owner::firstOrCreate(['name' => $name]);
        }

        foreach (['Wohnung A', 'Wohnung B', 'Gemeinsames Büro'] as $name) {
            Location::firstOrCreate(['name' => $name]);
        }

        $classes = [
            '000' => 'Allgemeines und Informatik',
            '100' => 'Philosophie und Psychologie',
            '200' => 'Religion',
            '300' => 'Sozialwissenschaften',
            '400' => 'Sprache',
            '500' => 'Naturwissenschaften und Mathematik',
            '600' => 'Technik und Medizin',
            '700' => 'Kunst und Freizeit',
            '800' => 'Literatur',
            '900' => 'Geschichte und Geografie',
        ];

        foreach ($classes as $code => $name) {
            Classification::updateOrCreate(['code' => $code], [
                'name' => $name,
                'level' => 1,
                'parent_id' => null,
            ]);
        }
        // Weitere standardisierte DDC-Untergruppen werden nach Lizenzprüfung ergänzt.
    }
}
