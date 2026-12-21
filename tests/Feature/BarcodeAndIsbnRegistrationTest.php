<?php

namespace Tests\Feature;

use App\Models\CentralItem;
use App\Models\Library;
use App\Models\LocalCopy;
use App\Models\User;
use App\Support\IsbnHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BarcodeAndIsbnRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private array $createdCoverFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdCoverFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        parent::tearDown();
    }

    public function test_isbn_helper_normalizes_validates_and_converts_isbn10_with_x(): void
    {
        $this->assertEquals('155860832X', IsbnHelper::normalize('1-55860-832-x'));
        $this->assertTrue(IsbnHelper::isValidIsbn10('155860832X'));
        $this->assertFalse(IsbnHelper::isValidIsbn10('1558608320'));

        $isbn13 = IsbnHelper::toIsbn13('155860832X');
        $this->assertEquals('9781558608320', $isbn13);
        $this->assertTrue(IsbnHelper::isValidIsbn13($isbn13));
        $this->assertEquals('155860832X', IsbnHelper::toIsbn10($isbn13));

        $variants = IsbnHelper::variants('1-55860-832-x');
        $this->assertContains('155860832X', $variants);
        $this->assertContains('9781558608320', $variants);
    }

    public function test_lookup_matches_internal_book_by_equivalent_isbn10_and_reports_existing_copy(): void
    {
        $library = Library::create(['name' => 'Biblioteca Escanner', 'is_active' => true]);
        $attendant = User::factory()->create(['role' => 'attendant']);
        $attendant->libraries()->attach($library->id, ['role' => 'attendant']);

        $item = CentralItem::create([
            'title' => 'Database Systems',
            'isbn' => '9781558608320',
            'item_type' => 'book',
            'metadata' => [
                'title' => 'Database Systems',
                'author' => 'Autor X',
                'isbn' => '9781558608320',
            ],
        ]);

        LocalCopy::create([
            'central_item_id' => $item->id,
            'library_id' => $library->id,
            'call_number' => 'DB-01',
            'shelf_location' => 'Estante B',
            'quantity' => 3,
            'status' => 'available',
        ]);

        $response = $this->actingAs($attendant)->getJson('/catalog/lookup?isbn=1-55860-832-x&library_id=' . $library->id);

        $response->assertStatus(200)
            ->assertJson([
                'source' => 'internal',
                'central_item_id' => $item->id,
                'existing_copy' => [
                    'quantity' => 3,
                    'call_number' => 'DB-01',
                    'shelf_location' => 'Estante B',
                ],
            ]);
    }

    public function test_external_lookup_upgrades_cover_url_to_https_and_enriches_missing_brasilapi_cover(): void
    {
        Cache::flush();

        $attendant = User::factory()->create(['role' => 'attendant']);
        $library = Library::create(['name' => 'Biblioteca API', 'is_active' => true]);
        $attendant->libraries()->attach($library->id, ['role' => 'attendant']);

        Http::fake([
            'https://brasilapi.com.br/api/isbn/v1/*' => Http::response([
                'title' => 'Livro Brasileiro',
                'authors' => ['Autor Brasileiro'],
                'publisher' => 'Editora Teste',
                'year' => 2024,
                'page_count' => 200,
                'cover_url' => null,
                'subjects' => ['Ficção'],
                'synopsis' => 'Sinopse da BrasilAPI.',
            ], 200),
            'https://www.googleapis.com/books/v1/volumes*' => Http::response([
                'items' => [
                    [
                        'volumeInfo' => [
                            'title' => 'Livro Brasileiro',
                            'imageLinks' => [
                                'thumbnail' => 'http://books.google.com/books/content?id=123',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($attendant)->getJson('/catalog/lookup?isbn=9788535902778');

        $response->assertStatus(200)
            ->assertJson([
                'source' => 'external',
                'title' => 'Livro Brasileiro',
                'cover_url' => 'https://books.google.com/books/content?id=123',
                'existing_copy' => null,
            ]);
    }

    public function test_openlibrary_object_notes_are_normalized_to_string(): void
    {
        Cache::flush();

        $attendant = User::factory()->create(['role' => 'attendant']);
        $library = Library::create(['name' => 'Biblioteca OL', 'is_active' => true]);
        $attendant->libraries()->attach($library->id, ['role' => 'attendant']);

        Http::fake([
            'https://brasilapi.com.br/*' => Http::response([], 404),
            'https://www.googleapis.com/*' => Http::response(['items' => []], 200),
            'https://openlibrary.org/*' => Http::response([
                'ISBN:9780140449136' => [
                    'title' => 'The Odyssey',
                    'authors' => [['name' => 'Homer']],
                    'publishers' => [['name' => 'Penguin']],
                    'publish_date' => '2003',
                    'number_of_pages' => 541,
                    'notes' => ['type' => '/type/text', 'value' => 'Classic epic poem.'],
                    'cover' => ['medium' => 'http://covers.openlibrary.org/b/id/1-M.jpg'],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($attendant)->getJson('/catalog/lookup?isbn=9780140449136');

        $response->assertStatus(200)
            ->assertJson([
                'title' => 'The Odyssey',
                'description' => 'Classic epic poem.',
                'cover_url' => 'https://covers.openlibrary.org/b/id/1-M.jpg',
            ]);
    }

    public function test_store_persists_full_bibframe_metadata_uploads_cover_and_supports_save_and_next(): void
    {
        $library = Library::create(['name' => 'Biblioteca Lote', 'is_active' => true]);
        $attendant = User::factory()->create(['role' => 'attendant']);
        $attendant->libraries()->attach($library->id, ['role' => 'attendant']);

        $cover = UploadedFile::fake()->image('capa_teste.png', 300, 400);

        $response = $this->actingAs($attendant)->post(route('catalog.store'), [
            'title' => 'O Cortiço',
            'author' => 'Aluísio Azevedo',
            'publisher' => 'Editora Ática',
            'isbn' => '1-55860-832-x',
            'publication_year' => '1890',
            'pages' => 240,
            'subjects' => 'Naturalismo, Literatura Brasileira',
            'description' => 'Romance naturalista brasileiro.',
            'library_id' => $library->id,
            'quantity' => 2,
            'cover_file' => $cover,
            'save_and_next' => '1',
        ]);

        $response->assertRedirect(route('catalog.create', ['library_id' => $library->id]));
        $response->assertSessionHas('last_created_book_id');

        $item = CentralItem::where('isbn', '155860832X')->first();
        $this->assertNotNull($item);
        $this->assertEquals('bf:Instance', $item->metadata['@type'] ?? null);
        $this->assertArrayHasKey('@context', $item->metadata);
        $this->assertArrayHasKey('bf:hasWork', $item->metadata);
        $this->assertArrayHasKey('bf:provisionActivity', $item->metadata);
        $this->assertStringStartsWith('/covers/', $item->metadata['cover_url'] ?? '');

        $uploadedFilePath = public_path(ltrim($item->metadata['cover_url'], '/'));
        $this->createdCoverFiles[] = $uploadedFilePath;
        $this->assertFileExists($uploadedFilePath);
    }

    public function test_store_reuses_central_item_when_isbn10_matches_existing_isbn13(): void
    {
        $library = Library::create(['name' => 'Biblioteca Unificada', 'is_active' => true]);
        $attendant = User::factory()->create(['role' => 'attendant']);
        $attendant->libraries()->attach($library->id, ['role' => 'attendant']);

        $existing = CentralItem::create([
            'title' => 'Database Systems',
            'isbn' => '9781558608320',
            'item_type' => 'book',
            'metadata' => ['title' => 'Database Systems', 'isbn' => '9781558608320'],
        ]);

        $this->actingAs($attendant)->post(route('catalog.store'), [
            'title' => 'Database Systems',
            'isbn' => '155860832X',
            'library_id' => $library->id,
            'quantity' => 1,
        ])->assertRedirect(route('catalog.index'));

        $this->assertEquals(1, CentralItem::count());
        $this->assertDatabaseHas('local_copies', [
            'central_item_id' => $existing->id,
            'library_id' => $library->id,
            'quantity' => 1,
        ]);
    }
}
