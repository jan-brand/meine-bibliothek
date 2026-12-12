<?php
namespace Tests\Feature;

use App\Models\{Book,Classification,Owner,Location,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MediaLabelTest extends TestCase
{
    use RefreshDatabase;
    public function test_labels_are_private_and_exclude_deleted_copies(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $book=Book::create(['title'=>'Etikettentest','classification_id'=>Classification::firstOrFail()->id]);
        $placement=['owner_id'=>Owner::firstOrFail()->id,'location_id'=>Location::firstOrFail()->id];
        $copy=$book->copies()->create($placement);
        $deleted=$book->copies()->create($placement);
        $deleted->delete();
        $this->get(route('labels.index'))->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get(route('labels.index',['book'=>$book->id,'format'=>'large','offset'=>2]))
            ->assertOk()->assertSee('data-media-label="'.$copy->media_id.'"',false)->assertDontSee('data-media-label="'.$deleted->media_id.'"',false);
        $this->get(route('labels.index',['copy'=>$deleted->id]))->assertNotFound();
    }
    public function test_personal_filters_can_be_saved(): void
    {
        $user=User::factory()->create();
        $this->actingAs($user)->post(route('searches.store'),['name'=>'Meine Auswahl','filters'=>['reading'=>'unread','availability'=>'available']])->assertRedirect();
        $filters=json_decode(DB::table('saved_searches')->where('user_id',$user->id)->value('filters'),true);
        $this->assertSame(['reading'=>'unread','availability'=>'available'],$filters);
    }
}
