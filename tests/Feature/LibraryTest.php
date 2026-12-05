<?php

namespace Tests\Feature;

use App\Models\{Book, Classification, Location, Owner, User};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_authenticated_user_can_create_a_book_with_its_first_copy(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('books.store'), [
            'title' => 'Beispielbuch',
            'isbn' => '9783161484100',
            'classification_id' => Classification::firstOrFail()->id,
            'authors' => 'Erika Musterfrau',
            'keywords_text' => 'Geschichte, Gesellschaft',
            'owner_id' => Owner::firstOrFail()->id,
            'location_id' => Location::firstOrFail()->id,
        ])->assertRedirect();

        $book = Book::firstOrFail();
        $this->assertSame('9783161484100', $book->isbn13);
        $this->assertSame(1, $book->copies()->count());
        $this->assertSame('Erika Musterfrau', $book->people()->firstOrFail()->name);
        $this->assertSame(2, $book->keywords()->count());
    }

    public function test_second_copy_does_not_duplicate_book_record(): void
    {
        $user = User::factory()->create();
        $book = Book::create([
            'title' => 'Einzelne Ausgabe',
            'classification_id' => Classification::firstOrFail()->id,
        ]);

        $this->actingAs($user)->post(route('copies.store', $book), [
            'owner_id' => Owner::firstOrFail()->id,
            'location_id' => Location::firstOrFail()->id,
        ])->assertRedirect();

        $this->assertSame(1, Book::count());
        $this->assertSame(1, $book->copies()->count());
    }

    public function test_same_isbn_is_rejected_as_duplicate(): void
    {
        $user = User::factory()->create();
        Book::create([
            'title' => 'Bereits vorhanden',
            'isbn13' => '9783161484100',
            'classification_id' => Classification::firstOrFail()->id,
        ]);

        $this->actingAs($user)->from(route('books.create'))
            ->post(route('books.store'), [
                'title' => 'Doppelter Eintrag',
                'isbn' => '9783161484100',
                'classification_id' => Classification::firstOrFail()->id,
                'owner_id' => Owner::firstOrFail()->id,
                'location_id' => Location::firstOrFail()->id,
            ])->assertRedirect(route('books.create'))->assertSessionHasErrors('isbn');

        $this->assertSame(1, Book::count());
    }

    public function test_private_annotations_are_not_exposed_to_the_other_user(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $book = Book::create([
            'title' => 'Testband',
            'classification_id' => Classification::firstOrFail()->id,
        ]);

        $this->actingAs($first)->post(route('annotations.store', $book), [
            'body' => 'Nur für mich',
        ])->assertRedirect();

        $this->actingAs($second)->get(route('books.show', $book))
            ->assertOk()->assertDontSee('Nur für mich');

        $this->actingAs($first)->get(route('books.show', $book))
            ->assertOk()->assertSee('Nur für mich');

        $this->actingAs($second)->delete(route('annotations.destroy', $book->annotations()->firstOrFail()))
            ->assertForbidden();
    }

    public function test_shelf_must_belong_to_selected_location(): void
    {
        $user = User::factory()->create();
        $book = Book::create([
            'title' => 'Regaltest',
            'classification_id' => Classification::firstOrFail()->id,
        ]);
        $locations = Location::orderBy('id')->get();
        $shelf = $locations[1]->shelves()->create(['name' => 'A']);

        $this->actingAs($user)->from(route('books.show', $book))
            ->post(route('copies.store', $book), [
                'owner_id' => Owner::firstOrFail()->id,
                'location_id' => $locations[0]->id,
                'shelf_id' => $shelf->id,
            ])->assertSessionHasErrors('shelf_id');

        $this->assertSame(0, $book->copies()->count());
    }
    public function test_combined_filters_match_the_same_copy(): void
    {
        $user = User::factory()->create();
        $book = Book::create([
            'title' => 'Filtertest',
            'classification_id' => Classification::firstOrFail()->id,
        ]);
        $owners = Owner::orderBy('id')->get();
        $locations = Location::orderBy('id')->get();
        $book->copies()->create(['owner_id' => $owners[0]->id, 'location_id' => $locations[0]->id]);
        $book->copies()->create(['owner_id' => $owners[1]->id, 'location_id' => $locations[1]->id]);

        $this->actingAs($user)->get(route('books.index', [
            'owner' => $owners[0]->id, 'location' => $locations[1]->id,
        ]))->assertOk()->assertDontSee('Filtertest');

        $this->actingAs($user)->get(route('books.index', [
            'owner' => $owners[0]->id, 'location' => $locations[0]->id,
        ]))->assertOk()->assertSee('Filtertest');
    }
}
