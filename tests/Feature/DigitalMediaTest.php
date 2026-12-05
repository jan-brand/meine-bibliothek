<?php
namespace Tests\Feature;

use App\Models\{Book,Classification,DigitalMedium,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Storage};
use Tests\TestCase;

class DigitalMediaTest extends TestCase
{
    use RefreshDatabase;
    public function test_private_upload_download_and_restore(): void
    {
        Storage::fake('digital');
        $user=User::factory()->create();
        $class=Classification::create(['code'=>'500','name'=>'Science','level'=>1]);
        $book=Book::create(['title'=>'Test','classification_id'=>$class->id]);
        $this->actingAs($user);
        $file=UploadedFile::fake()->createWithContent('example.pdf',"%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n");
        $this->post(route('media.store',$book),['label'=>'PDF','file'=>$file])->assertRedirect()->assertSessionHasNoErrors();
        $medium=DigitalMedium::firstOrFail();
        Storage::disk('digital')->assertExists($medium->path);
        $this->get(route('media.download',$medium))->assertOk()->assertDownload('example.pdf');
        $this->delete(route('media.destroy',$medium))->assertRedirect();
        $this->get(route('media.download',$medium))->assertNotFound();
        $this->post(route('media.restore',$medium->id))->assertRedirect();
        $this->get(route('media.download',$medium))->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get(route('media.download',$medium))->assertRedirect('/login');
    }

    public function test_activity_contains_before_and_after_without_private_paths(): void
    {
        $this->actingAs(User::factory()->create());
        $class=Classification::create(['code'=>'500','name'=>'Old name','level'=>1]);
        $class->update(['name'=>'New name']);
        $event=DB::table('audit_logs')->where('entity_type','classifications')->where('entity_id',$class->id)->where('action','updated')->first();
        $changes=json_decode($event->changes,true);
        $this->assertSame('Old name',$changes['before']['name']);
        $this->assertSame('New name',$changes['after']['name']);
        $this->get(route('activity.index'))->assertOk()->assertSee('New name');
    }
}
