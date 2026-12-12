<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemHealthController extends Controller
{
    public function index(Request $request)
    {
        $checks=[];
        $add=function($label,$ok,$detail)use(&$checks){$checks[]=compact('label','ok','detail');};
        try{
            DB::select('SELECT 1');
            $add('Datenbankverbindung',true,'Verbindung erfolgreich.');
        }catch(\Throwable){$add('Datenbankverbindung',false,'Verbindung nicht verfügbar.');}
        $add('HTTPS',$request->isSecure(),$request->isSecure()?'Verschlüsselte Verbindung.':'HTTPS empfohlen; Live-Kamera benötigt einen sicheren Kontext.');
        $add('Debug-Modus',!config('app.debug'),config('app.debug')?'Debug aktiv – außerhalb lokaler Entwicklung abschalten.':'Debug deaktiviert.');
        $add('Sitzungscookies',config('session.http_only') && (config('session.secure')===true || (config('session.secure')===null && $request->isSecure())),'HttpOnly und HTTPS-Schutz prüfen.');
        $add('ZIP-Erweiterung',class_exists(\ZipArchive::class),'Für vollständige Sicherungen und EPUB erforderlich.');
        $add('Sodium-Erweiterung',function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push'),'Für verschlüsselte Sicherungen erforderlich.');
        $disk=@disk_free_space(storage_path());
        $add('Freier Speicher',$disk!==false && $disk>=1073741824,$disk===false?'Nicht ermittelbar.':number_format($disk/1073741824,2,',','.').' GiB verfügbar.');
        $archives=[];
        foreach(['Datenbank'=>['app/private/backups/library-*.sqlite',2],'Komplettsicherung'=>['app/private/full-backups/library-full-*.zip',8]] as $label=>[$pattern,$days]){
            $files=glob(storage_path($pattern))?:[];
            $times=array_filter(array_map(fn($p)=>@filemtime($p),$files));
            $latest=$times?max($times):null;
            $archives[]=['label'=>$label,'count'=>count($files),'last'=>$latest?date('d.m.Y H:i',$latest):'Keine Sicherung gefunden','recent'=>$latest!==null && time()-$latest<=$days*86400];
        }
        $external=config('library_backup.external_directory');
        $configured=is_string($external)&&$external!==''&&filled(config('library_backup.key_file'));
        $add('Externe Sicherung',!$configured||is_dir($external),!$configured?'Optional, nicht eingerichtet.':(is_dir($external)?'Zielverzeichnis erreichbar; letzter Export hier nicht geprüft.':'Konfiguriertes Ziel nicht erreichbar.'));
        return view('library.system-health',compact('checks','archives'));
    }
}
