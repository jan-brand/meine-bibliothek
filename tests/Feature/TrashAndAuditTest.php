<?php

namespace Tests\Feature;

use App\Models\{Book, Classification, Owner, Location, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrashAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_restoration_preserves_individually_deleted_copies(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $class = Classification::create(['code'=>'000','name'=>'Test','level'=>1]);
        $owner = Owner::create(['name'=>'A']);
        $location = Location::create(['name'=>'Büro']);
        $book = Book::create(['title'=>'Testband','classification_id'=>$class->id]);
        $active = $book->copies()->create(['owner_id'=>$owner->id,'location_id'=>$location->id]);
        $removed = $book->copies()->create(['owner_id'=>$owner->id,'location_id'=>$location->id]);
        $removed->delete();
        $this->delete(route('books.destroy', $book))->assertRedirect();
        $this->get(route('books.show', $book))->assertNotFound();
        $this->put(route('copies.update', $active), ['owner_id'=>$owner->id,'location_id'=>$location->id])->assertNotFound();
        $this->post(route('trash.copies.restore', $removed->id))->assertNotFound();
        $this->post(route('trash.books.restore', $book->id))->assertRedirect();
        $this->assertSame(1, $book->copies()->count());
        $this->assertSoftDeleted('copies', ['id'=>$removed->id]);
        $this->post(route('trash.copies.restore', $removed->id))->assertRedirect();
        $this->assertSame(2, $book->copies()->count());
        $this->assertDatabaseHas('audit_logs', ['entity_type'=>'books','entity_id'=>$book->id,'action'=>'restored','user_id'=>$user->id]);
        $this->assertDatabaseHas('audit_logs', ['entity_type'=>'copies','entity_id'=>$removed->id,'action'=>'restored','user_id'=>$user->id]);
        $this->get(route('books.show', $book))->assertOk()->assertSee('Änderungsverlauf');
    }

    public function test_trash_requires_login(): void
    {
        $this->get(route('trash.index'))->assertRedirect(route('login'));
        $this->post(route('trash.books.restore', 1))->assertRedirect(route('login'));
    }
}
