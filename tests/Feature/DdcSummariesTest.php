<?php
namespace Tests\Feature;

use App\Models\{Book,Classification};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DdcSummariesTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_and_import_preserve_existing_assignments(): void
    {
        $root=Classification::create(['code'=>'500','name'=>'Old caption','level'=>1]);
        $book=Book::create(['title'=>'Test','classification_id'=>$root->id]);
        $file=tempnam(sys_get_temp_dir(),'ddc');
        try {
            // Synthetic fixtures, not a distributed Dewey dataset.
            $csv="code;name\n";
            for($i=0;$i<1000;$i++)$csv.=sprintf('%03d;Fixture %03d',$i,$i)."\n";
            file_put_contents($file,$csv);
            $this->artisan('library:ddc-summaries',['file'=>$file])->assertSuccessful();
            $this->assertSame(1,Classification::count());
            $this->artisan('library:ddc-summaries',['file'=>$file,'--apply'=>true])->assertSuccessful();
            $this->assertSame(1000,Classification::count());
            $this->assertSame($root->id,$book->fresh()->classification_id);
            $section=Classification::where('code','516')->firstOrFail();
            $this->assertSame('510',$section->parent->code);
            $this->assertSame('500',$section->parent->parent->code);
            $this->assertSame(3,(int)$section->level);
            $this->artisan('library:ddc-summaries',['file'=>$file,'--apply'=>true])->assertSuccessful();
            $this->assertSame(1000,Classification::count());
        } finally {unlink($file);}
    }

    public function test_invalid_input_never_changes_existing_classes(): void
    {
        $root=Classification::create(['code'=>'500','name'=>'Original','level'=>1]);
        $file=tempnam(sys_get_temp_dir(),'ddc');
        try {
            file_put_contents($file,"code;name\n500;Changed\n500;Duplicate\n");
            $this->artisan('library:ddc-summaries',['file'=>$file,'--apply'=>true])->assertFailed();
            $this->assertSame('Original',$root->fresh()->name);
            file_put_contents($file,"code;name\n500;Changed\n");
            $this->artisan('library:ddc-summaries',['file'=>$file,'--apply'=>true])->assertFailed();
            $this->assertSame('Original',$root->fresh()->name);
        } finally {unlink($file);}
    }
}
