<?php

namespace Tests\Feature;

use App\Models\{Book, Classification, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetadataLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_lookup_requires_authentication(): void
    {
        Http::fake();
        $this->getJson(route('books.metadata.lookup', ['isbn' => '9783161484100']))->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_invalid_isbn_does_not_contact_providers(): void
    {
        Http::fake();
        $this->actingAs(User::factory()->create())
            ->getJson(route('books.metadata.lookup', ['isbn' => '9783161484101']))
            ->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_existing_edition_does_not_contact_providers(): void
    {
        Http::fake();
        $classification = Classification::create(['code' => '000', 'name' => 'Test', 'level' => 1]);
        $book = Book::create(['title' => 'Vorhanden', 'isbn13' => '9783161484100', 'classification_id' => $classification->id]);
        $this->actingAs(User::factory()->create())
            ->getJson(route('books.metadata.lookup', ['isbn' => '3-16-148410-X']))
            ->assertOk()->assertJsonPath('existing.title', 'Vorhanden')
            ->assertJsonPath('existing.url', route('books.show', ['book' => $book, 'capture' => 1]));
        Http::assertNothingSent();
    }

    public function test_provider_failure_does_not_prevent_other_suggestions(): void
    {
        Http::fake([
            'services.dnb.de/*' => Http::response('', 503),
            'openlibrary.org/*' => Http::response(['ISBN:9783161484100' => ['title' => 'Open Library Titel']]),
            'www.googleapis.com/*' => Http::response(['items' => [['volumeInfo' => [
                'title' => 'Google Titel', 'publisher' => 'Testverlag',
                'industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => '9783161484100']],
            ]]]]),
        ]);
        $this->actingAs(User::factory()->create())
            ->getJson(route('books.metadata.lookup', ['isbn' => '9783161484100']))
            ->assertOk()->assertJsonPath('fields.title', 'Open Library Titel')
            ->assertJsonPath('fields.publisher', 'Testverlag')
            ->assertJsonCount(2, 'suggestions.title');
        $this->assertDatabaseCount('books', 0);
    }
}
