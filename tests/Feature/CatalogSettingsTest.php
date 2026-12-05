<?php

namespace Tests\Feature;

use App\Models\{Book, Classification, Keyword, Owner, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_requires_login(): void
    {
        $this->get(route('settings.catalog'))->assertRedirect(route('login'));
    }

    public function test_owner_can_be_created_and_renamed(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post(route('settings.store', 'owners'), ['name'=>'Person A'])->assertRedirect();
        $owner = Owner::firstOrFail();
        $this->put(route('settings.update', ['owners', $owner->id]), ['name'=>'Neuer Name'])->assertRedirect();
        $this->assertDatabaseHas('owners', ['id'=>$owner->id, 'name'=>'Neuer Name']);
        $this->get(route('settings.catalog'))->assertOk()->assertSee('Neuer Name');
    }

    public function test_keyword_merge_preserves_all_book_links(): void
    {
        $this->actingAs(User::factory()->create());
        $class = Classification::create(['code'=>'000','name'=>'Test','level'=>1]);
        $book = Book::create(['title'=>'Band','classification_id'=>$class->id]);
        $first = Keyword::create(['name'=>'Politik','normalized_name'=>'politik']);
        $second = Keyword::create(['name'=>'Politikwissenschaft','normalized_name'=>'politikwissenschaft']);
        $book->keywords()->attach([$first->id, $second->id]);
        $this->delete(route('settings.keywords.destroy', $first))->assertStatus(422);
        $this->post(route('settings.keywords.merge', $first), ['target_id'=>$second->id])->assertRedirect();
        $this->assertDatabaseMissing('keywords', ['id'=>$first->id]);
        $this->assertSame([$second->id], $book->keywords()->pluck('keywords.id')->all());
    }

    public function test_catalog_defaults_to_table_and_supports_cover_view(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('books.index'))->assertOk()->assertSee('book-table')->assertDontSee('cover-grid');
        $this->get(route('books.index', ['view'=>'covers']))->assertOk()->assertSee('cover-grid')->assertDontSee('book-table');
    }
}
