<?php
namespace App\Http\Controllers;
use App\Models\{Book,Classification,Copy,Owner,Location,Person};
use App\Services\BookMetadataLookup;
use App\Support\Isbn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BulkImportController extends Controller {
    public function index(Request $r){
        return view('library.import',['rows'=>$r->session()->get('library.import.rows',[]),'owners'=>Owner::orderBy('name')->get(),'locations'=>Location::orderBy('name')->get(),'classes'=>Classification::orderBy('code')->get()]);
    }
    public function preview(Request $r,BookMetadataLookup $lookup){
        $d=$r->validate(['csv'=>'nullable|file|max:512','isbns'=>'nullable|string|max:2000']);
        $rows=[];
        if($r->hasFile('csv')){
            $f=fopen($r->file('csv')->getRealPath(),'r');
            $first=fgets($f);rewind($f);$sep=substr_count($first?:'',';')>=substr_count($first?:'',',')?';':',';
            $header=fgetcsv($f,0,$sep,'"','');
            if(!$header){fclose($f);throw ValidationException::withMessages(['csv'=>'CSV ist leer.']);}
            $header=array_map(fn($v)=>strtolower(trim(str_replace("\xEF\xBB\xBF",'',(string)$v))),$header);
            if(!in_array('title',$header,true)&&!in_array('isbn',$header,true)){fclose($f);throw ValidationException::withMessages(['csv'=>'CSV benötigt die Spalten title oder isbn.']);}
            while(($line=fgetcsv($f,0,$sep,'"',''))!==false){
                if(count($rows)>=100){fclose($f);throw ValidationException::withMessages(['csv'=>'Maximal 100 Zeilen je Import.']);}
                if(count($line)!==count($header)){$rows[]=['error'=>'Spaltenanzahl stimmt nicht.'];continue;}
                $row=array_combine($header,$line);
                $rows[]=['isbn'=>trim($row['isbn']??''),'title'=>trim($row['title']??''),'authors'=>trim($row['authors']??''),'publisher'=>trim($row['publisher']??''),'year'=>trim($row['year']??'')];
            }
            fclose($f);
        }
        $isbns=preg_split('/[\r\n;,]+/',trim($d['isbns']??''),-1,PREG_SPLIT_NO_EMPTY);
        if(count($isbns)>5)throw ValidationException::withMessages(['isbns'=>'Maximal fünf ISBN-Abfragen pro Vorschau.']);
        foreach($isbns as $raw){
            $isbn=Isbn::toIsbn13($raw);
            if(!$isbn){$rows[]=['isbn'=>$raw,'error'=>'Ungültige ISBN'];continue;}
            if(Book::withTrashed()->where('isbn13',$isbn)->exists()){$rows[]=['isbn'=>$isbn,'error'=>'Bereits vorhanden oder im Papierkorb'];continue;}
            $result=$lookup->lookup($isbn)['fields']??[];
            $rows[]=['isbn'=>$isbn,'title'=>$result['title']??'','authors'=>$result['authors']??'','publisher'=>$result['publisher']??'','year'=>$result['publication_year']??''];
        }
        $seen=[];
        foreach($rows as &$row){
            if(isset($row['error']))continue;
            $raw=$row['isbn'];$isbn=Isbn::toIsbn13($raw);$row['isbn']=$isbn;
            if($raw!==''&&!$isbn)$row['error']='Ungültige ISBN';
            elseif($isbn&&(isset($seen[$isbn])||Book::withTrashed()->where('isbn13',$isbn)->exists()))$row['error']='Dublettenverdacht / bereits vorhanden';
            elseif(!is_string($row['title'])||trim($row['title'])===''||mb_strlen($row['title'])>255)$row['error']='Titel fehlt oder ist zu lang';
            elseif(!mb_check_encoding(implode('',array_map('strval',$row)),'UTF-8'))$row['error']='CSV muss UTF-8 sein';
            elseif(mb_strlen((string)$row['publisher'])>255||mb_strlen((string)$row['authors'])>3000)$row['error']='Feld zu lang';
            elseif($row['year']!==''&&(!ctype_digit((string)$row['year'])||(int)$row['year']<1450||(int)$row['year']>now()->year+2))$row['error']='Ungültiges Jahr';
            if($isbn)$seen[$isbn]=true;
        }unset($row);
        $r->session()->put('library.import.rows',$rows);
        return redirect()->route('imports.index');
    }
    public function commit(Request $r){
        $d=$r->validate(['selected'=>'required|array|max:100','selected.*'=>'integer|min:0','owner_id'=>'required|exists:owners,id','location_id'=>'required|exists:locations,id','classification_id'=>'required|exists:classifications,id']);
        $rows=$r->session()->get('library.import.rows',[]);
        $count=DB::transaction(function()use($d,$rows,$r){
            $count=0;
            foreach(array_unique($d['selected']) as $index){
                $row=$rows[$index]??null;if(!$row||isset($row['error']))continue;
                if($row['isbn']&&Book::withTrashed()->where('isbn13',$row['isbn'])->exists())continue;
                $book=Book::create(['title'=>$row['title'],'isbn13'=>$row['isbn'],'publisher'=>$row['publisher']?:null,'publication_year'=>$row['year']?:null,'classification_id'=>$d['classification_id'],'created_by'=>$r->user()->id,'updated_by'=>$r->user()->id]);
                foreach(array_slice(array_unique(array_filter(array_map('trim',preg_split('/[;,]/',(string)$row['authors'])))),0,20) as $name){
                    if(mb_strlen($name)>255)continue;
                    $person=Person::firstOrCreate(['name'=>$name]);$book->people()->attach($person->id,['role'=>'author']);
                }
                $book->copies()->create(['owner_id'=>$d['owner_id'],'location_id'=>$d['location_id']]);$count++;
            }
            return $count;
        });
        $r->session()->forget('library.import.rows');
        return back()->with('success',$count.' Buchausgaben mit je einem Exemplar importiert.');
    }
}
