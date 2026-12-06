<?php
namespace App\Support;

use RuntimeException;

/** Versioned, authenticated streaming format. The independent random key is never embedded. */
final class BackupEncryption
{
    private const MAGIC="LIBRARY-BACKUP-1\n";
    private const CHUNK=1048576;

    public static function key(string $path): string
    {
        if(!is_file($path)||filesize($path)>256)throw new RuntimeException('Invalid backup key file.');
        $key=base64_decode(trim(file_get_contents($path)),true);
        if($key===false||strlen($key)!==SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES)throw new RuntimeException('Invalid backup key.');
        return $key;
    }

    private static function read($in,int $length): string
    {
        $value='';
        while(strlen($value)<$length){
            $part=fread($in,$length-strlen($value));
            if($part===false||$part==='')throw new RuntimeException('Truncated backup.');
            $value.=$part;
        }
        return $value;
    }

    private static function write($out,string $value): void
    {
        if(fwrite($out,$value)!==strlen($value))throw new RuntimeException('Cannot write backup.');
    }

    public static function transform(string $source,string $destination,string $key,bool $decrypt=false): void
    {
        $in=fopen($source,'rb');
        if(!$in)throw new RuntimeException('Cannot open source.');
        $out=null;$success=false;$mask=umask(0077);
        try{
            $out=fopen($destination,'xb');
            if(!$out)throw new RuntimeException('Destination exists or is inaccessible.');
            if(!$decrypt){
                [$state,$header]=sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
                self::write($out,self::MAGIC.$header);
                while(!feof($in)){
                    $data=fread($in,self::CHUNK);
                    if($data===false||($data===''&&!feof($in)))throw new RuntimeException('Cannot read source.');
                    if($data==='')break;
                    $cipher=sodium_crypto_secretstream_xchacha20poly1305_push($state,$data);
                    self::write($out,pack('N',strlen($cipher)).$cipher);
                }
                $final=sodium_crypto_secretstream_xchacha20poly1305_push($state,'','',SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
                self::write($out,pack('N',strlen($final)).$final);
            }else{
                if(self::read($in,strlen(self::MAGIC))!==self::MAGIC)throw new RuntimeException('Unsupported encrypted backup.');
                $state=sodium_crypto_secretstream_xchacha20poly1305_init_pull(self::read($in,SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES),$key);
                while(true){
                    $size=unpack('N',self::read($in,4))[1];
                    $overhead=SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
                    if($size<$overhead||$size>self::CHUNK+$overhead)throw new RuntimeException('Invalid encrypted frame.');
                    $result=sodium_crypto_secretstream_xchacha20poly1305_pull($state,self::read($in,$size));
                    if($result===false)throw new RuntimeException('Authentication failed: wrong key or damaged backup.');
                    [$data,$tag]=$result;
                    if($tag===SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL){
                        if($data!==''||fread($in,1)!==''||!feof($in))throw new RuntimeException('Invalid end of backup.');
                        break;
                    }
                    if($tag!==SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE)throw new RuntimeException('Unexpected frame tag.');
                    self::write($out,$data);
                }
            }
            if(!fflush($out))throw new RuntimeException('Cannot flush backup.');
            $success=true;
        }finally{
            fclose($in);if(is_resource($out)){fclose($out);if(!$success)unlink($destination);}
            umask($mask);
        }
    }
}
