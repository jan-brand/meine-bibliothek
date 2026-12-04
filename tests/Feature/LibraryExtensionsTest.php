<?php

namespace Tests\Feature;

use App\Models\{Book, Classification, LibraryCollection, Person, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryExtensionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_pages_require_authentication(): void
    {
        foreach (['dashboard','collections.index','authorities.index'] as $route) {
            $this->get(route($route))->assertRedirect('/login');
        }
    }

    public function test_dashboard_and_hierarchical_filter(): void
    {
        $root = Classification::create(['code'=>'500','name'=>'Science','level'=>1]);
        $division = Classification::create(['code'=>'510','name'=>'Mathematics','parent_id'=>$root->id,'level'=>2]);
        $section = Classification::create(['code'=>'516','name'=>'Geometry','parent_id'=>$division->id,'level'=>3]);
        Book::create(['title'=>'Geometry book','classification_id'=>$section->id]);
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->assertSee('Geometry book');
        $this->get(route('books.index',['classification'=>$root->id]))->assertOk()->assertSee('Geometry book');
    }

    public function test_shared_collections_and_membership(): void
    {
        $root = Classification::create(['code'=>'500','name'=>'Science','level'=>1]);
        $book = Book::create(['title'=>'Series book','classification_id'=>$root->id]);
        $this->actingAs(User::factory()->create())->post(route('collections.store'),['name'=>'Series','kind'=>'series'])->assertRedirect();
        $collection = LibraryCollection::firstOrFail();
        $this->post(route('collections.attach',$collection),['book_id'=>$book->id,'volume'=>'2'])->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('collections.show',$collection))->assertOk()->assertSee('Series book');
        $this->assertSame('2',$collection->books()->firstOrFail()->pivot->volume);
        $this->delete(route('collections.detach',[$collection,$book]))->assertRedirect();
        $this->assertSame(0,$collection->books()->count());
        $this->assertSame(1,Book::count());
    }

    public function test_author_merge_preserves_book_association_and_gnd(): void
    {
        $root = Classification::create(['code'=>'500','name'=>'Science','level'=>1]);
        $book = Book::create(['title'=>'Author book','classification_id'=>$root->id]);
        $source = Person::create(['name'=>'Source','gnd_id'=>'123456789']);
        $target = Person::create(['name'=>'Target']);
        $book->people()->attach($source->id,['role'=>'author']);
        $this->actingAs(User::factory()->create())->get(route('authorities.show',$source))->assertOk();
        $this->post(route('authorities.merge',$source),['target_id'=>$target->id])->assertRedirect();
        $this->assertDatabaseMissing('people',['id'=>$source->id]);
        $this->assertSame('123456789',$target->fresh()->gnd_id);
        $this->assertSame($target->id,$book->people()->firstOrFail()->id);
    }
    public function test_gnd_search_returns_only_requested_entity_type(): void
    {
        \Illuminate\Support\Facades\Http::fake(['lobid.org/gnd/search*'=>\Illuminate\Support\Facades\Http::response(['member'=>[
            ['gndIdentifier'=>'11850391X','preferredName'=>'Arendt, Hannah','type'=>['Person'],'dateOfBirth'=>['1906']],
            ['gndIdentifier'=>'123456789','preferredName'=>'Other','type'=>['SubjectHeading']],
        ]])]);
        $this->actingAs(User::factory()->create())->getJson(route('authorities.search',['q'=>'Arendt','kind'=>'person']))
            ->assertOk()->assertJsonCount(1,'results')->assertJsonPath('results.0.id','11850391X');
    }

    public function test_collection_edit_sort_and_delete_preserves_books(): void
    {
        $root=Classification::create(['code'=>'500','name'=>'Science','level'=>1]);
        $collection=LibraryCollection::create(['name'=>'Series','kind'=>'series']);
        foreach(['10','2'] as $volume){
            $book=Book::create(['title'=>'Book volume '.$volume,'classification_id'=>$root->id]);
            $collection->books()->attach($book->id,['volume'=>$volume]);
        }
        $this->actingAs(User::factory()->create())->put(route('collections.update',$collection),['name'=>'New series'])->assertRedirect();
        $this->get(route('collections.show',$collection))->assertOk()->assertSeeInOrder(['Book volume 2','Book volume 10']);
        $this->delete(route('collections.destroy',$collection))->assertRedirect(route('collections.index'));
        $this->assertSame(2,Book::count());
        $this->assertSame(0,LibraryCollection::count());
    }
}
