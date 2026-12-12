<?php
namespace Tests\Unit;

use App\Support\BackupEncryption;
use PHPUnit\Framework\TestCase;

class BackupEncryptionTest extends TestCase
{
    public function test_roundtrip_and_wrong_key_and_truncation(): void
    {
        $dir=sys_get_temp_dir().'/libtest-'.bin2hex(random_bytes(8));
        mkdir($dir,0700);
        try{
            $key=random_bytes(32);
            $source=$dir.'/source';$encrypted=$dir.'/encrypted';$restored=$dir.'/restored';
            file_put_contents($source,random_bytes(2200000));
            BackupEncryption::transform($source,$encrypted,$key);
            BackupEncryption::transform($encrypted,$restored,$key,true);
            $this->assertSame(hash_file('sha256',$source),hash_file('sha256',$restored));
            try{BackupEncryption::transform($encrypted,$dir.'/wrong',random_bytes(32),true);$this->fail('Wrong key accepted');}
            catch(\RuntimeException $e){$this->assertFileDoesNotExist($dir.'/wrong');}
            $bytes=file_get_contents($encrypted);
            file_put_contents($dir.'/truncated',substr($bytes,0,-10));
            try{BackupEncryption::transform($dir.'/truncated',$dir.'/bad',$key,true);$this->fail('Truncation accepted');}
            catch(\RuntimeException $e){$this->assertFileDoesNotExist($dir.'/bad');}
        }finally{foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
    }
}
