<?php
namespace Tests\Feature;

use App\Models\{Book, Classification, Owner, Location, User, Person};
use App\Services\BookMetadataLookup;
use App\Support\MediaId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LibraryOperationsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }
    private function fixture(array $attributes=[]): array {
        $book=Book::create($attributes+['title'=>'Prüfband','classification_id'=>Classification::firstOrFail()->id]);
        $copy=$book->copies()->create(['owner_id'=>Owner::firstOrFail()->id,'location_id'=>Location::firstOrFail()->id]);
        return [$book,$copy];
    }
    public function test_operations_require_authentication(): void {
        foreach(['loans.index','inventory.index','wishes.index','imports.index'] as $name)$this->get(route($name))->assertRedirect('/login');
        $this->get(route('citations.download','bib'))->assertRedirect('/login');
    }
    public function test_loan_cannot_be_duplicated_or_deleted_while_open(): void {
        [$book,$copy]=$this->fixture();
        $this->actingAs(User::factory()->create());
        $data=['media_id'=>MediaId::format($copy->media_id),'borrower'=>'Testperson','due_on'=>today()->addDays(7)->toDateString()];
        $this->post(route('loans.store'),$data)->assertRedirect();
        $this->post(route('loans.store'),$data)->assertSessionHasErrors('media_id');
        $this->get(route('loans.index'))->assertOk()->assertSee('Testperson');
        $this->delete(route('copies.destroy',$copy))->assertSessionHasErrors('copy');
        $this->delete(route('books.destroy',$book))->assertSessionHasErrors('book');
        $this->post(route('loans.return',DB::table('loans')->value('id')))->assertRedirect();
        $this->assertNotNull(DB::table('loans')->value('returned_on'));
        $this->post(route('loans.store'),$data)->assertRedirect();
        $this->assertSame(2,DB::table('loans')->count());
    }
    public function test_inventory_snapshot_and_idempotent_confirmation(): void {
        [$book,$copy]=$this->fixture();
        $this->actingAs(User::factory()->create());
        $this->post(route('inventory.store'),['name'=>'Inventurtest','location_id'=>$copy->location_id])->assertRedirect();
        $session=DB::table('inventory_sessions')->value('id');
        [, $later]=$this->fixture(['title'=>'Später hinzugefügt']);
        $this->post(route('inventory.mark',$session),['media_id'=>$later->media_id])->assertSessionHasErrors('media_id');
        $this->post(route('inventory.mark',$session),['media_id'=>'IIIIII'])->assertSessionHasErrors('media_id');
        $this->post(route('inventory.mark',$session),['media_id'=>$copy->media_id])->assertRedirect();
        $this->post(route('inventory.mark',$session),['media_id'=>$copy->media_id])->assertRedirect();
        $this->get(route('inventory.show',$session))->assertOk()->assertSee('1 von 1 bestätigt');
        $this->post(route('inventory.close',$session))->assertRedirect();
        $this->post(route('inventory.mark',$session),['media_id'=>$copy->media_id])->assertStatus(409);
    }
    public function test_wishlist_is_independent_and_shared(): void {
        $this->actingAs(User::factory()->create())->post(route('wishes.store'),['title'=>'Wunschtitel','isbn'=>'9783161484100'])->assertRedirect();
        $this->assertSame(0,Book::count());
        $this->actingAs(User::factory()->create())->get(route('wishes.index'))->assertOk()->assertSee('Wunschtitel');
        [$book]=$this->fixture(['title'=>'Wunschtitel']);
        $wish=DB::table('wish_items')->value('id');
        $this->post(route('wishes.fulfill',$wish),['book_id'=>$book->id])->assertRedirect();
        $this->assertDatabaseHas('wish_items',['id'=>$wish,'book_id'=>$book->id]);
        $this->delete(route('wishes.destroy',$wish))->assertRedirect();
        $this->assertSame(1,Book::count());
    }
    public function test_advanced_filters_and_citation_exports(): void {
        [$book]=$this->fixture(['title'=>'Kartenwerk','media_type'=>'map','publication_year'=>1998]);
        $book->people()->attach(Person::create(['name'=>'Test Autor'])->id,['role'=>'author']);
        [$other]=$this->fixture(['title'=>'Anderes Werk','publication_year'=>2005]);
        $this->actingAs(User::factory()->create())->get(route('books.index',['media_type'=>'map','year_from'=>1990,'year_to'=>2000,'author'=>'Test']))->assertOk()->assertSee('Kartenwerk')->assertDontSee('Anderes Werk');
        $bib=$this->get(route('citations.download',['bib',$book]))->assertOk()->streamedContent();
        $this->assertStringContainsString('Kartenwerk',$bib);
        $this->assertStringNotContainsString('Anderes Werk',$bib);
        $ris=$this->get(route('citations.download',['ris',$book]))->assertOk()->streamedContent();
        $this->assertStringContainsString('TY  - MAP',$ris);
        $this->assertStringContainsString('AU  - Test Autor',$ris);
    }
    public function test_csv_preview_does_not_write_and_commit_skips_duplicates(): void {
        $this->actingAs(User::factory()->create());
        $csv=UploadedFile::fake()->createWithContent('books.csv',"title;isbn;authors;publisher;year\nImportband;9783161484100;Test Autor;Verlag;1998\nDublettenband;9783161484100;;;1999\n");
        $this->post(route('imports.preview'),['csv'=>$csv])->assertRedirect(route('imports.index'));
        $this->assertSame(0,Book::count());
        $this->get(route('imports.index'))->assertOk()->assertSee('Dublettenverdacht');
        $this->post(route('imports.commit'),['selected'=>[0,1],'owner_id'=>Owner::firstOrFail()->id,'location_id'=>Location::firstOrFail()->id,'classification_id'=>Classification::firstOrFail()->id])->assertRedirect();
        $this->assertSame(1,Book::count());
        $this->assertNotNull(MediaId::normalize(Book::firstOrFail()->copies()->firstOrFail()->media_id));
    }
    public function test_isbn_preview_uses_metadata_provider_without_creating_books(): void {
        $this->mock(BookMetadataLookup::class,fn($mock)=>$mock->shouldReceive('lookup')->once()->with('9783161484100')->andReturn(['fields'=>['title'=>'Rechercheband']]));
        $this->actingAs(User::factory()->create())->post(route('imports.preview'),['isbns'=>'9783161484100'])->assertRedirect(route('imports.index'));
        $this->get(route('imports.index'))->assertOk()->assertSee('Rechercheband');
        $this->assertSame(0,Book::count());
    }
}
