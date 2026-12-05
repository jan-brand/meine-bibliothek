<?php
namespace App\Http\Controllers;
use App\Models\Book;
use Illuminate\Http\Request;
class CitationExportController extends Controller {
    private function bib(string $value): string {
        return strtr(preg_replace('/[\r\n\x00-\x1f]+/u',' ',$value),['\\'=>'\textbackslash{}','{'=>'\{','}'=>'\}','%'=>'\%','&'=>'\&','#'=>'\#','_'=>'\_','$'=>'\$','~'=>'\textasciitilde{}','^'=>'\textasciicircum{}']);
    }
    private function line($value): string {return trim(preg_replace('/[\r\n\x00-\x1f]+/u',' ',(string)$value));}
    public function download(Request $r,string $format,?Book $book=null){
        abort_unless(in_array($format,['bib','ris'],true),404);
        return response()->streamDownload(function()use($format,$book){
            Book::with('people')->when($book,fn($q)=>$q->whereKey($book->id))->chunkById(100,function($books)use($format){
                foreach($books as $b){
                    $authors=$b->people->where('pivot.role','author')->pluck('name')->all();
                    $title=$b->title.($b->subtitle?' : '.$b->subtitle:'');
                    if($format==='bib'){
                        $type=match($b->media_type){'journal'=>'periodical','map','audiobook','other'=>'misc','anthology'=>'collection',default=>'book'};
                        echo '@'.$type.'{library'.$b->id.",\n";
                        foreach(['title'=>$title,'author'=>implode(' and ',array_map(fn($a)=>'{'.$this->bib($a).'}',$authors)),'publisher'=>$b->publisher,'year'=>$b->publication_year,'edition'=>$b->edition,'isbn'=>$b->isbn13,'issn'=>$b->issn,'doi'=>$b->doi,'volume'=>$b->volume,'number'=>$b->issue,'language'=>$b->language] as $key=>$value){
                            if($value!==null&&$value!=='')echo '  '.$key.' = {'.($key==='author'?$value:$this->bib((string)$value))."},\n";
                        }
                        echo "}\n\n";
                    }else{
                        echo 'TY  - '.match($b->media_type){'journal'=>'SER','map'=>'MAP','audiobook'=>'SOUND','ebook'=>'EBOOK','other'=>'GEN',default=>'BOOK'}."\r\n";
                        foreach(['TI'=>$title,'PB'=>$b->publisher,'PY'=>$b->publication_year,'ET'=>$b->edition,'SN'=>$b->isbn13 ?: $b->issn,'DO'=>$b->doi,'VL'=>$b->volume,'IS'=>$b->issue,'LA'=>$b->language] as $key=>$value)if($value!==null&&$value!=='')echo $key.'  - '.$this->line($value)."\r\n";
                        foreach($authors as $author)echo 'AU  - '.$this->line($author)."\r\n";
                        echo "ER  - \r\n\r\n";
                    }
                }
            });
        },'bibliothek.'.$format,['Content-Type'=>'text/plain; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
