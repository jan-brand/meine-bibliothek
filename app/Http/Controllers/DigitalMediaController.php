<?php
namespace App\Http\Controllers;

use App\Models\{Book,DigitalMedium};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DigitalMediaController extends Controller
{
    private const TYPES=[
        'pdf'=>['application/pdf'],
        'epub'=>['application/epub+zip','application/zip'],
        'mp3'=>['audio/mpeg','audio/mp3'],
        'm4a'=>['audio/mp4','audio/x-m4a','video/mp4'],
        'ogg'=>['audio/ogg','application/ogg'],
    ];

    public function store(Request $r,Book $book){
        $data=$r->validate(['label'=>'required|string|max:255','file'=>'required|file|max:51200']);
        $file=$r->file('file');
        $extension=strtolower($file->getClientOriginalExtension());
        $mime=$file->getMimeType();
        if(!isset(self::TYPES[$extension])||!in_array($mime,self::TYPES[$extension],true)){
            throw ValidationException::withMessages(['file'=>'Dateityp nicht erlaubt. PDF, EPUB, MP3, M4A oder OGG verwenden.']);
        }
        if($extension==='epub'){
            if(!class_exists(\ZipArchive::class))throw ValidationException::withMessages(['file'=>'EPUB-Prüfung benötigt die PHP-ZIP-Erweiterung.']);
            $zip=new \ZipArchive();
            if($zip->open($file->getRealPath(),\ZipArchive::RDONLY)!==true)throw ValidationException::withMessages(['file'=>'Ungültiges EPUB-Archiv.']);
            try{$valid=$zip->statName('mimetype');$valid=$valid&&$valid['size']===20&&$zip->getFromName('mimetype',20)==='application/epub+zip'&&$zip->locateName('META-INF/container.xml')!==false;}
            finally{$zip->close();}
            if(!$valid)throw ValidationException::withMessages(['file'=>'Ungültige EPUB-Struktur.']);
        }
        $hash=hash_file('sha256',$file->getRealPath());
        $path=$file->storeAs('media',(string)Str::uuid().'.'.$extension,'digital');
        if(!$path)throw ValidationException::withMessages(['file'=>'Datei konnte nicht gespeichert werden.']);
        try{
            DB::transaction(fn()=>DigitalMedium::create([
                'book_id'=>$book->id,'user_id'=>$r->user()->id,'label'=>$data['label'],
                'original_name'=>mb_substr(preg_replace('/[\x00-\x1f\x7f\/\\\\]+/u','_',$file->getClientOriginalName()),0,255),
                'path'=>$path,'mime'=>$extension==='epub'?'application/epub+zip':$mime,'bytes'=>$file->getSize(),'sha256'=>$hash,
            ]));
        }catch(\Throwable $e){Storage::disk('digital')->delete($path);throw $e;}
        return back()->with('success','Digitale Datei gespeichert.');
    }
    public function download(DigitalMedium $medium){
        abort_unless($medium->book()->exists(),404);
        abort_unless(Storage::disk('digital')->exists($medium->path),404);
        return Storage::disk('digital')->download($medium->path,$medium->original_name,[
            'Content-Type'=>'application/octet-stream','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff',
        ]);
    }
    public function destroy(DigitalMedium $medium){
        abort_unless($medium->book()->exists(),404);
        // Keep immutable file bytes for restoration and consistent backups.
        $medium->delete();
        return back()->with('success','Datei ausgeblendet. Sicherungskopie bleibt erhalten.');
    }
    public function restore(int $medium){
        $record=DigitalMedium::onlyTrashed()->findOrFail($medium);
        abort_unless($record->book()->exists()&&Storage::disk('digital')->exists($record->path),404);
        $record->restore();
        return back()->with('success','Datei wiederhergestellt.');
    }
}
