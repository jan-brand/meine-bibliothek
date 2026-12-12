<?php

namespace Tests\Feature;

use App\Models\{Book, Classification, Owner, Location, User};
use App\Support\MediaId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaIdTest extends TestCase
{
    use RefreshDatabase;

    public function test_per_copy_identifiers_are_unique_searchable_and_reserved_after_deletion(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $book=Book::create(['title'=>'Inventory test book','classification_id'=>Classification::firstOrFail()->id]);
        $data=['owner_id'=>Owner::firstOrFail()->id,'location_id'=>Location::firstOrFail()->id];
        $first=$book->copies()->create($data);
        $second=$book->copies()->create($data);
        $this->assertNotSame($first->media_id,$second->media_id);
        $this->assertSame($first->media_id,MediaId::normalize($first->media_id));
        $this->actingAs(User::factory()->create())->get(route('books.index',['media_id'=>strtolower(MediaId::format($first->media_id))]))->assertOk()->assertSee('Inventory test book');
        $this->get(route('books.show',$book))->assertOk()->assertSee(MediaId::format($first->media_id));
        $first->delete();
        $first->restore();
        $this->assertDatabaseHas('copies',['id'=>$first->id,'media_id'=>$first->media_id]);
        $first->forceDelete();
        $this->assertDatabaseHas('media_id_registry',['code'=>$first->media_id]);
        $this->get(route('books.index',['media_id'=>$first->media_id]))->assertOk()->assertDontSee('Inventory test book');
        $this->get(route('books.index',['media_id'=>'IIIIII']))->assertSessionHasErrors('media_id');
    }
}
