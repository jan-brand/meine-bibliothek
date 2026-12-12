<?php

namespace App\Http\Controllers;

use App\Models\Shelf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShelfController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:100', Rule::unique('shelves')->where('location_id', $request->input('location_id'))],
        ]);
        Shelf::create($data);

        return back()->with('success', 'Regal angelegt.');
    }
}
