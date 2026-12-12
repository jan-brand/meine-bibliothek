<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,File,Storage};
use PDO;
use ZipArchive;
use Throwable;

class BackupCompleteLibrary extends Command
{
    protected $signature='library:backup-full {--keep=7 : Local full archives to retain}';
    protected $description='Create a verified SQLite and digital media archive';

    public function handle(): int
    {
        $keep=filter_var($this->option('keep'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$keep||!class_exists(ZipArchive::class)||DB::connection()->getDriverName()!=='sqlite'||!is_file(DB::connection()->getDatabaseName())){
            $this->error('PHP ZIP, a file-backed SQLite database and positive retention are required.');return self::FAILURE;
        }
        $dir=storage_path('app/private/full-backups');
        File::ensureDirectoryExists($dir,0700,true);
        $name='library-full-'.now()->utc()->format('Ymd-His').'-'.bin2hex(random_bytes(6));
        $db=$dir.'/'.$name.'.sqlite.partial';$archive=$dir.'/'.$name.'.zip.partial';$final=$dir.'/'.$name.'.zip';
        $mask=umask(0077);$zip=null;$lock=null;$snapshot=null;
        try{
            $lock=fopen($dir.'/.backup.lock','c');
            if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new \RuntimeException('Backup already running.');
            $pdo=DB::connection()->getPdo();$pdo->exec('VACUUM INTO '.$pdo->quote($db));
            $snapshot=new PDO('sqlite:'.$db);
            if($snapshot->query('PRAGMA integrity_check')->fetchColumn()!=='ok')throw new \RuntimeException('Database integrity check failed.');
            $manifest=['version'=>1,'created_at'=>now()->toIso8601String(),'database'=>['path'=>'database.sqlite','sha256'=>hash_file('sha256',$db)],'media'=>[]];
            $zip=new ZipArchive();
            if($zip->open($archive,ZipArchive::CREATE|ZipArchive::EXCL)!==true)throw new \RuntimeException('Cannot create archive.');
            if(!$zip->addFile($db,'database.sqlite'))throw new \RuntimeException('Cannot add database.');
            $rows=$snapshot->query('SELECT path, bytes, sha256 FROM digital_media ORDER BY id');
            foreach($rows as $row){
                $path=$row['path'];
                if(!preg_match('~^media/[a-f0-9-]{36}\.(pdf|epub|mp3|m4a|ogg)$~D',$path))throw new \RuntimeException('Invalid stored path.');
                $source=Storage::disk('digital')->path($path);
                if(!is_file($source)||is_link($source)||filesize($source)!=(int)$row['bytes']||hash_file('sha256',$source)!==$row['sha256'])throw new \RuntimeException('Missing or changed digital file.');
                $entry='digital/'.$path;
                if(!$zip->addFile($source,$entry))throw new \RuntimeException('Cannot add digital file.');
                $manifest['media'][]=['path'=>$entry,'sha256'=>$row['sha256'],'bytes'=>(int)$row['bytes']];
            }
            $rows=null;$snapshot=null;
            if(!$zip->addFromString('manifest.json',json_encode($manifest,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT))||!$zip->close())throw new \RuntimeException('Cannot finalize archive.');
            $zip=null;
            \App\Support\FullBackupVerifier::verify($archive);
            if(!chmod($archive,0600)||!rename($archive,$final))throw new \RuntimeException('Cannot publish archive.');
            $files=glob($dir.'/library-full-*.zip')?:[];rsort($files,SORT_STRING);
            foreach(array_slice($files,$keep) as $old)if(!unlink($old))$this->warn('Could not remove expired archive.');
            $this->info('Full backup: '.basename($final));return self::SUCCESS;
        }catch(Throwable $e){
            $this->error('Full backup failed: '.$e->getMessage());return self::FAILURE;
        }finally{
            $snapshot=null;
            if($zip instanceof ZipArchive){try{$zip->close();}catch(Throwable){}}
            foreach([$db,$archive] as $temp)if(is_file($temp))unlink($temp);
            if(is_resource($lock))fclose($lock);
            umask($mask);
        }
    }
}
