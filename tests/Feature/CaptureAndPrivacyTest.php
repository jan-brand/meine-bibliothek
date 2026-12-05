<?php

namespace Tests\Feature;

use App\Models\{Book, Classification, Owner, Location, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaptureAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_series_capture_retains_only_placement_defaults(): void
    {
        $user = User::factory()->create();
        $owner = Owner::create(['name' => 'A']);
        $location = Location::create(['name' => 'Büro']);
        $shelf = $location->shelves()->create(['name' => 'A']);
        $class = Classification::create(['code' => '000', 'name' => 'Test', 'level' => 1]);
        $this->actingAs($user)->post(route('books.store'), [
            'title' => 'Erster Band', 'classification_id' => $class->id,
            'owner_id' => $owner->id, 'location_id' => $location->id,
            'shelf_id' => $shelf->id, 'continue_scanning' => 1,
        ])->assertRedirect(route('books.create'))
            ->assertSessionHas('catalog.capture_defaults', [
                'owner_id' => $owner->id, 'location_id' => $location->id, 'shelf_id' => $shelf->id,
            ]);
        $this->get(route('books.create'))->assertOk()
            ->assertDontSee('Erster Band');
        $this->assertDatabaseCount('books', 1);
        $this->assertDatabaseCount('copies', 1);
        $this->post(route('books.store'), [
            'title' => 'Zweiter Band', 'classification_id' => $class->id,
            'owner_id' => $owner->id, 'location_id' => $location->id,
        ])->assertRedirect()->assertSessionMissing('catalog.capture_defaults');
    }

    public function test_only_author_can_change_note_visibility(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $class = Classification::create(['code' => '000', 'name' => 'Test', 'level' => 1]);
        $book = Book::create(['title' => 'Testband', 'classification_id' => $class->id]);
        $note = $book->annotations()->create(['user_id' => $first->id, 'body' => 'Geheimer Text']);
        $this->actingAs($second)->put(route('annotations.update', $note), [
            'body' => 'Fremder Eingriff', 'is_shared' => 1,
        ])->assertForbidden();
        $this->actingAs($first)->put(route('annotations.update', $note), [
            'body' => 'Freigegebener Text', 'is_shared' => 1,
        ])->assertRedirect();
        $this->actingAs($second)->get(route('books.show', $book))
            ->assertOk()->assertSee('Freigegebener Text');
        $this->actingAs($first)->put(route('annotations.update', $note), [
            'body' => 'Wieder privat',
        ])->assertRedirect();
        $this->actingAs($second)->get(route('books.show', $book))
            ->assertOk()->assertDontSee('Wieder privat');
    }
    public function test_existing_edition_can_continue_capture_without_changing_metadata(): void
    {
        $this->actingAs(User::factory()->create());
        $owner = Owner::create(['name' => 'A']);
        $location = Location::create(['name' => 'Büro']);
        $shelf = $location->shelves()->create(['name' => 'A']);
        $class = Classification::create(['code' => '000', 'name' => 'Test', 'level' => 1]);
        $book = Book::create([
            'title' => 'Vorhandener Band',
            'classification_id' => $class->id,
            'isbn13' => '9783161484100',
        ]);
        $book->copies()->create(['owner_id' => $owner->id, 'location_id' => $location->id]);

        $this->post(route('copies.store', $book), [
            'owner_id' => $owner->id, 'location_id' => $location->id,
            'shelf_id' => $shelf->id, 'continue_scanning' => 1,
            'title' => 'Darf nicht übernommen werden',
        ])->assertRedirect(route('books.create'))
            ->assertSessionHas('catalog.capture_defaults', [
                'owner_id' => $owner->id, 'location_id' => $location->id, 'shelf_id' => $shelf->id,
            ]);
        $this->assertDatabaseCount('books', 1);
        $this->assertDatabaseCount('copies', 2);
        $this->assertSame('Vorhandener Band', $book->fresh()->title);
    }
}
