<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
class GenerateBackupKey extends Command
{
    protected $signature='library:backup-key {file : New private key file outside the repository}';
    protected $description='Generate an independent 256-bit backup encryption key';
    public function handle(): int
    {
        $mask=umask(0077);$file=$this->argument('file');$handle=null;
        try{
            $handle=fopen($file,'xb');
            if(!$handle){$this->error('Key file exists or cannot be created.');return self::FAILURE;}
            $key=base64_encode(random_bytes(32)).PHP_EOL;
            if(fwrite($handle,$key)!==strlen($key)){fclose($handle);$handle=null;unlink($file);return self::FAILURE;}
            $this->info('Key created. Keep separate protected copies; losing it prevents recovery.');return self::SUCCESS;
        }finally{if(is_resource($handle))fclose($handle);umask($mask);}
    }
}
