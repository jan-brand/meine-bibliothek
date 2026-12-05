<?php
namespace App\Support;

final class MediaDetails
{
    public const LABELS=['issn'=>'ISSN','doi'=>'DOI','volume'=>'Band','issue'=>'Heftnummer','duration_minutes'=>'Spieldauer (Minuten)','map_scale'=>'Kartenmaßstab'];

    public static function issn(string $input): ?string
    {
        $value=strtoupper(trim($input));
        if(!preg_match('/^\d{4}-?\d{3}[\dX]$/D',$value))return null;
        $value=str_replace('-','',$value);
        $sum=0;
        for($i=0;$i<7;$i++)$sum+=(int)$value[$i]*(8-$i);
        $check=(11-$sum%11)%11;
        if($value[7]!==($check===10?'X':(string)$check))return null;
        return substr($value,0,4).'-'.substr($value,4);
    }

    public static function doi(string $input): ?string
    {
        $value=trim($input);
        $value=preg_replace('~^(?:https?://(?:dx\.)?doi\.org/|doi:\s*)~i','',$value);
        if(strlen($value)>255||!preg_match('~^10\.\d{4,9}/[^\s\x00-\x1f\x7f]+$~uD',$value))return null;
        return $value;
    }
}
