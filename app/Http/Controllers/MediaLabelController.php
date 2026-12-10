<?php
namespace App\Http\Controllers;

use App\Models\{Copy,Location,Owner};
use Illuminate\Http\Request;

class MediaLabelController extends Controller
{
    public function index(Request $request)
    {
        $data=$request->validate([
            'copy'=>'nullable|integer','book'=>'nullable|integer',
            'owner'=>'nullable|integer','location'=>'nullable|integer',
            'format'=>'nullable|in:small,large','offset'=>'nullable|integer|min:0|max:100',
            'page'=>'nullable|integer|min:1',
        ]);
        $query=Copy::whereHas('book')->with(['book','owner','location'])->orderBy('id');
        foreach(['copy'=>'id','book'=>'book_id','owner'=>'owner_id','location'=>'location_id'] as $key=>$column)
            if(!empty($data[$key]))$query->where($column,$data[$key]);
        if(!empty($data['copy']))abort_unless((clone $query)->exists(),404);
        $format=$data['format']??'small';
        $capacity=$format==='small'?40:24;
        $offset=min($data['offset']??0,$capacity-1);
        $copies=$query->paginate($capacity-$offset)->withQueryString();
        return view('library.labels',compact('copies','format','offset','capacity')+[
            'owners'=>Owner::orderBy('name')->get(),'locations'=>Location::orderBy('name')->get(),
        ]);
    }
}
