<?php

namespace Tests\Feature;

use App\Models\CentralItem;
use App\Models\Library;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CoverLookupImprovementTest extends TestCase
{
    use RefreshDatabase;

    private function makeAttendant(): User
    {
        $library = Library::create(['name' => 'Biblioteca Capas', 'is_active' => true]);
        $user = User::factory()->create(['role' => 'attendant']);
        $user->libraries()->attach($library->id, ['role' => 'attendant']);
        return $user;
    }

    public function test_google_books_sends_api_key_and_circuit_breaker_falls_back_to_openlibrary_direct_cover(): void
    {
        Cache::flush();
        Config::set('services.google_books.key', 'test-google-key-123');

        $googleCalls = 0;
        Http::fake(function ($request) use (&$googleCalls) {
            if (str_contains($request->url(), 'www.googleapis.com/books/v1/volumes')) {
                $googleCalls++;
                $this->assertStringContainsString('key=test-google-key-123', $request->url());
                return Http::response(['error' => ['message' => 'Quota exceeded']], 429);
            }
            if (str_contains($request->url(), 'openlibrary.org/api/books')) {
                return Http::response([], 200);
            }
            if (str_contains($request->url(), 'covers.openlibrary.org/b/isbn/9788532516220-L.jpg')) {
                return Http::response('', 200, ['Content-Type' => 'image/jpeg']);
            }
            return Http::response([], 404);
        });

        $service = app(\App\Services\IsbnLookupService::class);
        $cover = $service->findCoverUrl('9788532516220', 'Harry Potter', 'J. K. Rowling');

        $this->assertSame('https://covers.openlibrary.org/b/isbn/9788532516220-L.jpg', $cover);
        $this->assertSame(1, $googleCalls);

        // Second call must skip Google Books while circuit breaker is active
        $cover2 = $service->findCoverUrl('9788532516220', 'Harry Potter', 'J. K. Rowling');
        $this->assertSame('https://covers.openlibrary.org/b/isbn/9788532516220-L.jpg', $cover2);
        $this->assertSame(1, $googleCalls);
    }

    public function test_lookup_enriches_existing_internal_item_cover_only_when_refresh_cover_is_set(): void
    {
        Cache::flush();
        $user = $this->makeAttendant();

        CentralItem::create([
            'title' => 'O Ladrão de Raios',
            'isbn' => '9788598078694',
            'item_type' => 'book',
            'metadata' => [
                'title' => 'O Ladrão de Raios',
                'author' => 'Rick Riordan',
                'cover_url' => null,
            ],
        ]);

        Http::fake([
            'https://www.googleapis.com/*' => Http::response([], 429),
            'https://openlibrary.org/api/books*' => Http::response([
                'ISBN:9788598078694' => [
                    'title' => 'O Ladrão de Raios',
                    'cover' => ['large' => 'https://covers.openlibrary.org/b/id/7357498-L.jpg'],
                ],
            ], 200),
        ]);

        // Without refresh_cover, internal hit performs NO external HTTP call
        $this->actingAs($user)
            ->getJson('/catalog/lookup?isbn=9788598078694')
            ->assertOk()
            ->assertJson([
                'source' => 'internal',
                'cover_url' => null,
            ]);
        Http::assertNothingSent();

        // With refresh_cover=1, external cover is fetched and returned
        $this->actingAs($user)
            ->getJson('/catalog/lookup?isbn=9788598078694&refresh_cover=1')
            ->assertOk()
            ->assertJson([
                'source' => 'internal',
                'cover_url' => 'https://covers.openlibrary.org/b/id/7357498-L.jpg',
            ]);
    }

    public function test_lookup_by_title_and_author_finds_matching_cover_and_rejects_mismatch(): void
    {
        Cache::flush();
        $user = $this->makeAttendant();

        Http::fake([
            'https://openlibrary.org/search.json*' => Http::response([
                'docs' => [
                    [
                        'title' => 'Um Livro Completamente Diferente',
                        'author_name' => ['Outro Autor'],
                        'cover_i' => 99999,
                        'language' => ['por'],
                    ],
                    [
                        'title' => 'A Tempestade',
                        'author_name' => ['William Shakespeare'],
                        'cover_i' => 15200651,
                        'language' => ['por'],
                    ],
                ],
            ], 200),
            'https://www.googleapis.com/*' => Http::response(['items' => []], 200),
        ]);

        $this->actingAs($user)
            ->getJson('/catalog/lookup?title=A%20tempestade&author=William%20Shakespeare&refresh_cover=1')
            ->assertOk()
            ->assertJson([
                'source' => 'external',
                'cover_url' => 'https://covers.openlibrary.org/b/id/15200651-L.jpg',
            ]);

        // Mismatched book must return 404
        $this->actingAs($user)
            ->getJson('/catalog/lookup?title=Titulo%20Inexistente&author=Autor%20Ninguem&refresh_cover=1')
            ->assertStatus(404);
    }

    public function test_backfill_command_fills_only_missing_covers_and_preserves_existing(): void
    {
        Cache::flush();

        $withCover = CentralItem::create([
            'title' => 'Com Capa',
            'isbn' => '9781111111111',
            'item_type' => 'book',
            'metadata' => [
                'title' => 'Com Capa',
                'cover_url' => '/covers/existing.jpg',
            ],
        ]);

        $withoutCover = CentralItem::create([
            'title' => 'Harry Potter e a Ordem da Fênix',
            'isbn' => '9788532516220',
            'item_type' => 'book',
            'metadata' => [
                'title' => 'Harry Potter e a Ordem da Fênix',
                'author' => 'J. K. Rowling',
                'cover_url' => null,
            ],
        ]);

        Http::fake([
            'https://www.googleapis.com/*' => Http::response([], 429),
            'https://openlibrary.org/api/books*' => Http::response([
                'ISBN:9788532516220' => [
                    'title' => 'Harry Potter e a Ordem da Fênix',
                    'cover' => ['large' => 'https://covers.openlibrary.org/b/id/8232726-L.jpg'],
                ],
            ], 200),
        ]);

        $this->artisan('catalog:backfill-covers')
            ->assertExitCode(0);

        $this->assertSame('/covers/existing.jpg', $withCover->fresh()->metadata['cover_url']);
        $this->assertSame(
            'https://covers.openlibrary.org/b/id/8232726-L.jpg',
            $withoutCover->fresh()->metadata['cover_url']
        );
    }
}
