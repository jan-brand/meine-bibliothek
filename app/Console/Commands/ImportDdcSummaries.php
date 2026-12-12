<?php

namespace App\Console\Commands;

use App\Models\Classification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportDdcSummaries extends Command
{
    protected $signature = 'library:ddc-summaries {file : Authorized UTF-8 CSV with code;name} {--apply : Persist validated data}';
    protected $description = 'Validate and import licensed DDC summaries (three-digit classes), preserving existing IDs';

    public function handle(): int
    {
        $path=$this->argument('file');
        if(!is_file($path)||!is_readable($path)||filesize($path)>2000000){
            $this->error('Readable CSV required (max. 2 MB).');return self::FAILURE;
        }
        $f=fopen($path,'r');$header=fgetcsv($f,0,';','"','');
        if($header)$header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);
        if($header!==['code','name']){fclose($f);$this->error('Expected code;name header.');return self::FAILURE;}
        $rows=[];$line=1;
        while(($row=fgetcsv($f,0,';','"',''))!==false){
            $line++;
            if($row===[null])continue;
            if(count($row)!==2){fclose($f);$this->error("Invalid row $line");return self::FAILURE;}
            [$code,$name]=array_map(fn($v)=>trim((string)$v),$row);
            if(!preg_match('/^\d{3}$/D',$code)||$name===''||!mb_check_encoding($name,'UTF-8')||mb_strlen($name)>255||isset($rows[$code])){
                fclose($f);$this->error("Invalid or duplicate code at row $line");return self::FAILURE;
            }
            $rows[$code]=$name;
        }
        fclose($f);
        if(count($rows)<850){$this->error('Incomplete summary: expected at least 850 occupied classes.');return self::FAILURE;}
        for($i=0;$i<10;$i++)if(!isset($rows[$i.'00'])){$this->error('Missing main class '.$i.'00');return self::FAILURE;}
        foreach($rows as $raw=>$name){
            $code=(string)$raw;
            $parent=self::parentCode($code);
            if($parent!==null&&!isset($rows[$parent])){$this->error('Missing parent '.$parent.' for '.$code);return self::FAILURE;}
        }
        ksort($rows,SORT_STRING);
        $this->info(count($rows).' valid classes. Existing assignments are retained by code; legacy classes are not deleted.');
        $existing = Classification::all()->keyBy('code');
        $changed = 0; $new = 0; $legacy = 0;
        foreach ($rows as $code => $name) {
            $current = $existing->get($code);
            if (!$current) $new++;
            elseif ($current->name !== $name) $changed++;
        }
        foreach ($existing as $code => $current) if (!isset($rows[$code])) $legacy++;
        $this->info("New: $new; changed captions: $changed; retained outside import: $legacy.");
        if(!$this->option('apply')){$this->info('Preview only. Use --apply after checking the source and its license.');return self::SUCCESS;}
        DB::transaction(function()use($rows){
            foreach($rows as $raw=>$name){
                $code=(string)$raw;$parent=self::parentCode($code);
                Classification::updateOrCreate(['code'=>$code],[
                    'name'=>$name,'level'=>str_ends_with($code,'00')?1:(str_ends_with($code,'0')?2:3),
                    'parent_id'=>$parent===null?null:Classification::where('code',$parent)->firstOrFail()->id,
                ]);
            }
        });
        $this->info('DDC summaries imported.');return self::SUCCESS;
    }

    private static function parentCode(string $code): ?string
    {
        if(str_ends_with($code,'00'))return null;
        if(str_ends_with($code,'0')||$code[1]==='0')return $code[0].'00';
        return substr($code,0,2).'0';
    }
}
