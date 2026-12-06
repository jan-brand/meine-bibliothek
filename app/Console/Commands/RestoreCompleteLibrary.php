<?php
namespace App\Console\Commands;

use App\Support\{BackupEncryption,FullBackupVerifier};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,File,Storage};
use ZipArchive;
use Throwable;

class RestoreCompleteLibrary extends Command
{
    protected $signature='library:restore-full {archive} {--key-file= : Required for encrypted backups} {--offline : All other processes stopped} {--force : Skip confirmation}';
    protected $description='Verify and restore a full library archive offline, keeping rollback data';

    public function handle(): int
    {
        if(!$this->option('offline')||DB::connection()->getDriverName()!=='sqlite'||!is_file(DB::connection()->getDatabaseName())){
            $this->error('Stop web server, scheduler and workers first. File-backed SQLite and --offline required.');return self::FAILURE;
        }
        if(!$this->option('force')&&!$this->confirm('Replace the library database? Current files will be retained.'))return self::FAILURE;
        $mask=umask(0077);$dir=storage_path('app/private/full-backups');$work=null;$zip=null;$stagedDb=null;
        try{
            File::ensureDirectoryExists($dir,0700,true);
            $work=$dir.'/restore-'.bin2hex(random_bytes(12));
            if(!mkdir($work,0700))throw new \RuntimeException('Cannot create private staging directory.');
            $source=$this->argument('archive');$local=$work.'/archive.zip';
            if(str_ends_with($source,'.libbackup')){
                BackupEncryption::transform($source,$local,BackupEncryption::key((string)$this->option('key-file')),true);
            }elseif(!copy($source,$local))throw new \RuntimeException('Cannot stage archive.');
            $manifest=FullBackupVerifier::verify($local);
            // Do not modify the live database unless a full rollback archive exists.
            if($this->call('library:backup-full',['--keep'=>1000000])!==self::SUCCESS)throw new \RuntimeException('Rollback backup failed.');
            $zip=new ZipArchive();
            if($zip->open($local,ZipArchive::RDONLY)!==true)throw new \RuntimeException('Cannot reopen archive.');
            $root=Storage::disk('digital')->path('media');
            File::ensureDirectoryExists($root,0700,true);
            if(is_link($root))throw new \RuntimeException('Digital storage must not be a symlink.');
            foreach($manifest['media'] as $entry){
                $target=$root.'/'.basename($entry['path']);
                if(is_link($target)|| (file_exists($target)&&(!is_file($target)||hash_file('sha256',$target)!==$entry['sha256'])))throw new \RuntimeException('Existing digital file conflicts; nothing overwritten.');
            }
            foreach($manifest['media'] as $entry){
                $target=$root.'/'.basename($entry['path']);
                if(is_file($target))continue;
                $temp=$target.'.'.bin2hex(random_bytes(6)).'.partial';
                try{
                    $this->extract($zip,$entry['path'],$temp,$entry['sha256']);
                    if(file_exists($target)||!rename($temp,$target))throw new \RuntimeException('Cannot publish restored file.');
                }finally{if(is_file($temp))unlink($temp);}
            }
            $backupDir=storage_path('app/private/backups');File::ensureDirectoryExists($backupDir,0700,true);
            $name='library-'.now()->utc()->format('Ymd-His').'-'.bin2hex(random_bytes(6)).'.sqlite';
            $stagedDb=$backupDir.'/'.$name;
            $this->extract($zip,'database.sqlite',$stagedDb,$manifest['database']['sha256']);
            $zip->close();$zip=null;
            if($this->call('library:restore',['snapshot'=>$name,'--offline'=>true,'--force'=>true])!==self::SUCCESS)throw new \RuntimeException('Database restore failed; rollback archive retained.');
            $this->info('Full library restored. Run migrations before restarting. Existing files were retained.');return self::SUCCESS;
        }catch(Throwable $e){$this->error($e->getMessage());return self::FAILURE;}
        finally{
            if($zip instanceof ZipArchive)$zip->close();
            if($stagedDb&&is_file($stagedDb))unlink($stagedDb);
            if($work&&is_dir($work))File::deleteDirectory($work);
            umask($mask);
        }
    }

    private function extract(ZipArchive $zip,string $entry,string $target,string $hash): void
    {
        $in=$zip->getStream($entry);
        if(!$in)throw new \RuntimeException('Missing archive entry.');
        $out=null;
        try{
            $out=fopen($target,'xb');
            if(!$out||stream_copy_to_stream($in,$out)===false||!fflush($out))throw new \RuntimeException('Cannot stage restored file.');
        }finally{fclose($in);if(is_resource($out))fclose($out);}
        if(hash_file('sha256',$target)!==$hash)throw new \RuntimeException('Restored checksum mismatch.');
    }
}
