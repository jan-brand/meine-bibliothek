<?php
namespace App\Support;

use ZipArchive;
use RuntimeException;
use PDO;

final class FullBackupVerifier
{
    public static function verify(string $path): array
    {
        $zip=new ZipArchive();
        if($zip->open($path,ZipArchive::RDONLY|ZipArchive::CHECKCONS)!==true)throw new RuntimeException('Invalid ZIP archive.');
        $tmp=tempnam(sys_get_temp_dir(),'library-db-');
        if($tmp===false){$zip->close();throw new RuntimeException('Cannot stage verification.');}
        $pdo=null;
        try{
            $stat=$zip->statName('manifest.json');
            if(!$stat||$stat['size']>16000000)throw new RuntimeException('Invalid manifest size.');
            $manifest=json_decode($zip->getFromName('manifest.json'),true,512,JSON_THROW_ON_ERROR);
            if(($manifest['version']??null)!==1||($manifest['database']['path']??null)!=='database.sqlite'||!is_array($manifest['media']??null))throw new RuntimeException('Unsupported manifest.');
            $expected=['manifest.json'=>true,'database.sqlite'=>true];
            $db=self::stream($zip,'database.sqlite',$tmp);
            if(!hash_equals($manifest['database']['sha256'],$db['sha256']))throw new RuntimeException('Database hash mismatch.');
            $pdo=new PDO('sqlite:'.$tmp);
            if($pdo->query('PRAGMA integrity_check')->fetchColumn()!=='ok')throw new RuntimeException('Invalid database.');
            $tables=$pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
            if(array_diff(['books','copies','users','migrations','digital_media'],$tables))throw new RuntimeException('Not a full library database.');
            $records=[];
            foreach($pdo->query('SELECT path, bytes, sha256 FROM digital_media') as $row)$records['digital/'.$row['path']]=['bytes'=>(int)$row['bytes'],'sha256'=>$row['sha256']];
            foreach($manifest['media'] as $entry){
                $name=$entry['path']??'';
                if(!preg_match('~^digital/media/[a-f0-9-]{36}\.(pdf|epub|mp3|m4a|ogg)$~D',$name)||isset($expected[$name])||!isset($records[$name]))throw new RuntimeException('Unexpected media entry.');
                $expected[$name]=true;
                $actual=self::stream($zip,$name);
                if($actual!==$records[$name]||$actual!==['bytes'=>$entry['bytes'],'sha256'=>$entry['sha256']])throw new RuntimeException('Digital file hash or size mismatch.');
                unset($records[$name]);
            }
            if($records||$zip->numFiles!==count($expected))throw new RuntimeException('Missing or extra archive entries.');
            $seen=[];
            for($i=0;$i<$zip->numFiles;$i++){
                $name=$zip->getNameIndex($i);
                if(!isset($expected[$name])||isset($seen[$name]))throw new RuntimeException('Unexpected archive entry.');
                $seen[$name]=true;
            }
            return $manifest;
        }finally{
            $pdo=null;$zip->close();unlink($tmp);
        }
    }
    private static function stream(ZipArchive $zip,string $name,?string $destination=null): array
    {
        $in=$zip->getStream($name);
        if(!$in)throw new RuntimeException('Missing archive entry.');
        $out=null;$hash=hash_init('sha256');$bytes=0;
        try{
            if($destination!==null){$out=fopen($destination,'wb');if(!$out)throw new RuntimeException('Cannot stage database.');}
            while(!feof($in)){
                $chunk=fread($in,1048576);
                if($chunk===false||($chunk===''&&!feof($in)))throw new RuntimeException('Cannot read archive entry.');
                $bytes+=strlen($chunk);hash_update($hash,$chunk);
                if($out&&fwrite($out,$chunk)!==strlen($chunk))throw new RuntimeException('Cannot write staged database.');
            }
            return ['bytes'=>$bytes,'sha256'=>hash_final($hash)];
        }finally{fclose($in);if(is_resource($out))fclose($out);}
    }
}
