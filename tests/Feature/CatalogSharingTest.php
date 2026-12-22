<?php

namespace Tests\Feature;

use App\Models\CentralItem;
use App\Models\User;
use App\Models\Library;
use App\Models\LocalCopy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_central_item_automatically_generates_six_character_share_code(): void
    {
        $item = CentralItem::create([
            'title' => 'O Senhor dos Anéis',
            'isbn' => '9788595086357',
            'item_type' => 'book',
            'metadata' => [
                'author' => 'J.R.R. Tolkien',
                'publisher' => 'HarperCollins',
                'publication_year' => '2019',
                'description' => 'Um grande clássico da fantasia.',
                'subjects' => ['Fantasia', 'Aventura'],
                'isbn' => '9788595086357'
            ]
        ]);

        $this->assertNotEmpty($item->share_code);
        $this->assertEquals(6, strlen($item->share_code));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{6}$/', $item->share_code);
    }

    public function test_guest_can_access_shared_book_page_via_short_url(): void
    {
        $item = CentralItem::create([
            'title' => 'O Senhor dos Anéis',
            'isbn' => '9788595086357',
            'item_type' => 'book',
            'metadata' => [
                'author' => 'J.R.R. Tolkien',
                'publisher' => 'HarperCollins',
                'publication_year' => '2019',
                'description' => 'Um grande clássico da fantasia.',
                'subjects' => ['Fantasia', 'Aventura'],
                'isbn' => '9788595086357'
            ]
        ]);

        $reader = User::factory()->create(['role' => 'reader']);
        \App\Models\BookReview::create([
            'central_item_id' => $item->id,
            'user_id' => $reader->id,
            'rating' => 5,
            'comment' => 'Livro maravilhoso!'
        ]);

        $response = $this->get('/' . $item->share_code);
        $this->assertEquals(1, \App\Models\BookReview::count());
        $this->assertEquals($item->id, \App\Models\BookReview::first()->central_item_id);
        
        $response->assertStatus(200);
        $response->assertSee($item->title);
        $response->assertSee('Entre na comunidade');
        $response->assertDontSee('Exemplares nas Unidades');
        
        // Zotero DC meta verification
        $response->assertSee('meta name="DC.title" content="' . $item->title . '"', false);
        $response->assertSee('meta name="DC.creator" content="J.R.R. Tolkien"', false);
        $response->assertSee('meta name="DC.description" content="Um grande clássico da fantasia."', false);
        
        // Zotero COinS validation
        $response->assertSee('class="Z3988"', false);

        // Zotero Alternate HTML Reviews link validation should be removed
        $response->assertDontSee('link rel="alternate" type="text/html"', false);

        // Canonical link validation (forces Zotero to save the short URL as the main source and snapshot target)
        $shortUrl = route('catalog.shared', $item->share_code);
        $response->assertSee('<link rel="canonical" href="' . $shortUrl . '" />', false);

        // Open Graph & Twitter Card validation
        $response->assertSee('<meta property="og:title" content="' . $item->title . '" />', false);
        $response->assertSee('<meta property="og:type" content="book" />', false);
        $response->assertSee('<meta property="og:url" content="' . $shortUrl . '" />', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image" />', false);
        $response->assertSee('<meta name="twitter:title" content="' . $item->title . '" />', false);
    }

    public function test_invalid_short_url_returns_404(): void
    {
        $response = $this->get('/AAAAAA');
        $response->assertStatus(404);
    }

    public function test_shared_book_without_cover_or_synopsis_has_fallback_og_image_and_clean_description(): void
    {
        $item = CentralItem::create([
            'title' => 'A Tempestade',
            'isbn' => '9788500000001',
            'item_type' => 'book',
            'metadata' => [
                'author' => 'William Shakespeare',
                'publisher' => 'Editora Teste',
                'publication_year' => '2020',
                'description' => '',
                'cover_url' => null,
            ]
        ]);

        $response = $this->get('/' . $item->share_code);
        $response->assertStatus(200);

        $fallbackUrl = url('/images/bibliologo.jpg');
        $response->assertSee('<meta property="og:image" content="' . $fallbackUrl . '" />', false);
        $response->assertSee('<meta property="og:image:width" content="1024" />', false);
        $response->assertSee('<meta property="og:image:height" content="571" />', false);
        $response->assertSee('<meta name="twitter:image" content="' . $fallbackUrl . '" />', false);

        $response->assertSee('og:description', false);
        $response->assertDontSee('Sem sinopse.', false);
        $response->assertSee('Obra por William Shakespeare. Editora Teste (2020).', false);

        // Social share channels
        $response->assertSee('https://wa.me/?text=', false);
        $response->assertSee('https://x.com/intent/tweet?text=', false);
        $response->assertSee('https://t.me/share/url?url=', false);
        $response->assertSee('https://www.facebook.com/sharer/sharer.php?u=', false);
        $response->assertSee('https://www.linkedin.com/sharing/share-offsite/?url=', false);
        $response->assertSee('https://www.threads.net/intent/post?text=', false);
        $response->assertSee('https://bsky.app/intent/compose?text=', false);
    }

    public function test_shared_book_json_ld_is_valid_when_title_contains_quotes(): void
    {
        $item = CentralItem::create([
            'title' => 'Livro "Especial" & Teste',
            'isbn' => '9788500000002',
            'item_type' => 'book',
            'metadata' => [
                'author' => 'Autor "Com Aspas"',
                'publisher' => 'Editora "Alfa"',
                'publication_year' => '2024',
                'description' => 'Uma "sinopse" de teste.',
            ]
        ]);

        $response = $this->get('/' . $item->share_code);
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertSame(1, preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches));
        $decoded = json_decode($matches[1], true);
        $this->assertIsArray($decoded);
        $this->assertSame('Livro "Especial" & Teste', $decoded['name']);
        $this->assertSame('Autor "Com Aspas"', $decoded['author']['name']);
    }

    public function test_public_library_with_custom_non_six_char_share_code_resolves_and_has_og_and_share_links(): void
    {
        $library = Library::create([
            'name' => 'Biblioteca Comunitária Central',
            'description' => 'Acervo aberto para toda a vizinhança.',
            'is_active' => true,
            'is_public_page' => true,
            'share_code' => 'MINHABIB',
        ]);

        $item = CentralItem::create([
            'title' => 'Dom Casmurro',
            'isbn' => '9788500000003',
            'item_type' => 'book',
            'metadata' => [
                'author' => 'Machado de Assis',
            ]
        ]);

        LocalCopy::create([
            'central_item_id' => $item->id,
            'library_id' => $library->id,
            'quantity' => 2,
            'status' => 'available',
        ]);

        $expectedUrl = route('catalog.shared', 'MINHABIB');

        $response = $this->get('/MINHABIB');
        $response->assertStatus(200);
        $response->assertSee('<link rel="canonical" href="' . $expectedUrl . '" />', false);
        $response->assertSee('<meta property="og:title" content="Biblioteca Comunitária Central — ' . __('Catálogo Público') . '" />', false);
        $response->assertSee('<meta property="og:description" content="Acervo aberto para toda a vizinhança." />', false);
        $response->assertSee('<meta property="og:image" content="' . url('/images/bibliologo.jpg') . '" />', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image" />', false);
        $response->assertSee('https://wa.me/?text=', false);
        $response->assertSee('lib=MINHABIB', false);
        $response->assertSee('openBiblioShareFromElement', false);

        // Case-insensitive lookup
        $this->get('/minhabib')->assertStatus(200);
    }

    public function test_shared_book_with_lib_query_preserves_library_in_share_links_and_keeps_clean_canonical(): void
    {
        $library = Library::create([
            'name' => 'Biblioteca Sol',
            'is_active' => true,
            'is_public_page' => true,
            'share_code' => 'BIBSOL',
        ]);

        $item = CentralItem::create([
            'title' => 'Capitães da Areia',
            'isbn' => '9788500000004',
            'item_type' => 'book',
            'metadata' => [
                'author' => 'Jorge Amado',
            ]
        ]);

        LocalCopy::create([
            'central_item_id' => $item->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        $canonicalUrl = route('catalog.shared', $item->share_code);
        $contextShareUrl = route('catalog.shared', ['code' => $item->share_code, 'lib' => 'BIBSOL']);

        $response = $this->get('/' . $item->share_code . '?lib=BIBSOL');
        $response->assertStatus(200);
        $response->assertSee('<link rel="canonical" href="' . $canonicalUrl . '" />', false);
        $response->assertSee('<meta property="og:url" content="' . $canonicalUrl . '" />', false);
        $response->assertSee('value="' . $contextShareUrl . '"', false);
        $response->assertSee(rawurlencode($contextShareUrl), false);
        $response->assertSee(route('catalog.shared', 'BIBSOL'), false);
        $response->assertSee(__('Voltar ao catálogo público'));
    }

    public function test_authenticated_catalog_index_exposes_share_triggers_for_cards_and_list(): void
    {
        $library = Library::create([
            'name' => 'Biblioteca Norte',
            'is_active' => true,
        ]);

        $user = User::factory()->create(['role' => 'admin']);
        $user->libraries()->attach($library->id, ['role' => 'manager']);

        $item = CentralItem::create([
            'title' => 'Memórias Póstumas de Brás Cubas',
            'isbn' => '9788500000005',
            'item_type' => 'book',
            'metadata' => [
                'author' => 'Machado de Assis',
            ]
        ]);

        LocalCopy::create([
            'central_item_id' => $item->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        $shortUrl = route('catalog.shared', $item->share_code);

        foreach (['card', 'list'] as $layout) {
            $response = $this->actingAs($user)->get('/catalog?layout=' . $layout);
            $response->assertStatus(200);
            $response->assertSee('openBiblioShareFromElement', false);
            $response->assertSee('data-share-url="' . $shortUrl . '"', false);
            $response->assertSee('id="share-modal"', false);
        }
    }

    public function test_reserved_share_code_is_rejected_on_library_creation(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->post(route('libraries.store'), [
            'name' => 'Biblioteca Teste Reservada',
            'is_active' => 1,
            'share_code' => 'catalog',
        ]);

        $response->assertSessionHasErrors('share_code');
    }
}
