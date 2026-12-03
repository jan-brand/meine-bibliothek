<?php

namespace Tests\Feature;

use App\Models\{Book, Classification, Owner, Location, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_requires_authentication(): void
    {
        $this->get(route('catalog.export'))->assertRedirect(route('login'));
    }

    public function test_export_contains_active_copies_but_not_private_data_or_deleted_records(): void
    {
        $user = User::factory()->create();
        $class = Classification::create(['code'=>'000','name'=>'Test','level'=>1]);
        $owner = Owner::create(['name'=>'Person A']);
        $location = Location::create(['name'=>'Büro']);
        $book = Book::create(['title'=>'=1+1','classification_id'=>$class->id]);
        $book->copies()->create(['owner_id'=>$owner->id,'location_id'=>$location->id]);
        $book->annotations()->create(['user_id'=>$user->id,'body'=>'Privater Geheimtext']);
        $deleted = Book::create(['title'=>'Gelöschter Band','classification_id'=>$class->id]);
        $deleted->delete();

        $response = $this->actingAs($user)->get(route('catalog.export'));
        $response->assertOk()->assertHeader('Content-Type','text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString('Person A', $csv);
        $this->assertStringNotContainsString('Privater Geheimtext', $csv);
        $this->assertStringNotContainsString('Gelöschter Band', $csv);
        $this->assertStringNotContainsString($user->email, $csv);
    }
}
