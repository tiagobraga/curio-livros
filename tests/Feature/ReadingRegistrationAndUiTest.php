<?php

namespace Tests\Feature;

use App\Models\BookReview;
use App\Models\CentralItem;
use App\Models\Library;
use App\Models\LocalCopy;
use App\Models\User;
use App\Models\UserReading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReadingRegistrationAndUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_register_borrowed_reading_without_adding_to_shelf_and_hides_private_note_publicly(): void
    {
        $library = Library::create([
            'name' => 'Estante do Tiago',
            'library_type' => 'Pessoal',
            'is_public_page' => true,
            'share_code' => 'TIAGO1',
            'is_active' => true,
        ]);

        $owner = User::create([
            'name' => 'Tiago',
            'email' => 'tiago@example.com',
            'password' => Hash::make('password'),
            'role' => 'manager',
            'is_public_readings' => true,
            'reading_share_code' => 'tiago-leituras',
        ]);
        $library->update(['owner_id' => $owner->id]);
        $owner->libraries()->attach($library->id, ['role' => 'manager']);

        $response = $this->actingAs($owner)->post(route('readings.store'), [
            'title' => 'O Avesso da Pele',
            'author' => 'Jeferson Tenório',
            'isbn' => '9788535933734',
            'status' => 'read',
            'source' => 'borrowed',
            'source_note' => 'Emprestado pela Ana',
            'rating' => 5,
            'comment' => 'Ótima leitura!',
        ]);

        $response->assertRedirect(route('readings.index'));

        $item = CentralItem::where('title', 'O Avesso da Pele')->first();
        $this->assertNotNull($item);
        $this->assertDatabaseCount('local_copies', 0);

        $reading = UserReading::where('user_id', $owner->id)
            ->where('central_item_id', $item->id)
            ->first();
        $this->assertNotNull($reading);
        $this->assertSame('read', $reading->status);
        $this->assertSame('borrowed', $reading->source);
        $this->assertSame('Emprestado pela Ana', $reading->source_note);

        $review = BookReview::where('user_id', $owner->id)
            ->where('central_item_id', $item->id)
            ->first();
        $this->assertNotNull($review);
        $this->assertSame(5, (int) $review->rating);
        $this->assertSame('Ótima leitura!', $review->comment);

        // Must NOT appear in physical shelf or public library catalog
        $this->actingAs($owner)->get(route('catalog.index'))
            ->assertOk()
            ->assertDontSee('O Avesso da Pele');

        $this->get('/TIAGO1')
            ->assertOk()
            ->assertDontSee('O Avesso da Pele');

        // MUST appear in private /readings with source and private note
        $this->actingAs($owner)->get(route('readings.index'))
            ->assertOk()
            ->assertSee('O Avesso da Pele')
            ->assertSee(__('Emprestado'))
            ->assertSee('Emprestado pela Ana')
            ->assertSee('Ótima leitura!');

        // MUST appear in /catalog/{id} with reading-only badge and review
        $this->actingAs($owner)->get(route('catalog.show', $item->id))
            ->assertOk()
            ->assertSee('O Avesso da Pele')
            ->assertSee('Ótima leitura!');

        // MUST appear publicly on /leituras/{code} with generic origin label, NEVER leaking private source_note
        $this->get('/leituras/tiago-leituras')
            ->assertOk()
            ->assertSee('O Avesso da Pele')
            ->assertSee(__('Emprestado'))
            ->assertSee('Ótima leitura!')
            ->assertDontSee('Emprestado pela Ana');
    }

    public function test_reader_without_library_can_search_duplicates_and_log_reading_reusing_existing_central_item(): void
    {
        $existing = CentralItem::create([
            'title' => 'Capitães da Areia',
            'isbn' => '9788535914061',
            'item_type' => 'book',
            'metadata' => ['title' => 'Capitães da Areia', 'author' => 'Jorge Amado'],
        ]);

        $reader = User::create([
            'name' => 'Marina Leitora',
            'email' => 'marina@example.com',
            'password' => Hash::make('password'),
            'role' => 'user',
        ]);

        $this->actingAs($reader)->get(route('readings.create'))
            ->assertOk()
            ->assertSee(__('Registrar Leitura'));

        $dupRes = $this->actingAs($reader)->getJson(route('catalog.check_duplicates', ['title' => 'Capitães']));
        $dupRes->assertOk()
            ->assertJsonFragment(['title' => 'Capitães da Areia']);
        $this->assertEmpty($dupRes->json('in_library'));

        $postRes = $this->actingAs($reader)->post(route('readings.store'), [
            'central_item_id' => $existing->id,
            'title' => 'Capitães da Areia',
            'author' => 'Jorge Amado',
            'status' => 'read',
            'source' => 'external_library',
            'rating' => 4,
            'comment' => 'Clássico marcante.',
        ]);
        $postRes->assertRedirect(route('readings.index'));

        $this->assertDatabaseCount('central_items', 1);
        $this->assertDatabaseCount('local_copies', 0);
        $this->assertDatabaseHas('user_readings', [
            'user_id' => $reader->id,
            'central_item_id' => $existing->id,
            'status' => 'read',
            'source' => 'external_library',
        ]);
        $this->assertDatabaseHas('book_reviews', [
            'user_id' => $reader->id,
            'central_item_id' => $existing->id,
            'rating' => 4,
            'comment' => 'Clássico marcante.',
        ]);
    }

    public function test_simplified_register_library_defaults_to_personal_and_public(): void
    {
        $res = $this->post(route('register-library.post'), [
            'name' => 'Beatriz',
            'email' => 'bea@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'library_name' => 'Estante da Bia',
        ]);

        $res->assertRedirect(route('dashboard'));
        $lib = Library::where('name', 'Estante da Bia')->first();
        $this->assertNotNull($lib);
        $this->assertSame('Pessoal', $lib->library_type);
        $this->assertTrue((bool) $lib->is_public_page);

        $this->post(route('logout'));

        $resPrivate = $this->post(route('register-library.post'), [
            'name' => 'Carlos',
            'email' => 'carlos@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'library_name' => 'Estante Privada',
            'is_public_page' => '0',
        ]);
        $resPrivate->assertRedirect(route('dashboard'));
        $privateLib = Library::where('name', 'Estante Privada')->first();
        $this->assertNotNull($privateLib);
        $this->assertFalse((bool) $privateLib->is_public_page);
    }

    public function test_pwa_assets_exist_and_public_catalog_fixes_contrast(): void
    {
        foreach ([
            'public/manifest.webmanifest',
            'public/sw.js',
            'public/favicon.ico',
            'public/icons/icon-192.png',
            'public/icons/icon-512.png',
            'public/icons/icon-maskable-512.png',
            'public/icons/apple-touch-icon.png',
        ] as $relPath) {
            $full = base_path($relPath);
            $this->assertFileExists($full);
            $this->assertGreaterThan(0, filesize($full), "Expected non-empty asset: {$relPath}");
        }

        $lib = Library::create([
            'name' => 'Estante Solar',
            'library_type' => 'Pessoal',
            'is_public_page' => true,
            'share_code' => 'SOLAR1',
            'is_active' => true,
        ]);

        $item = CentralItem::create([
            'title' => 'Grande Sertão',
            'item_type' => 'book',
            'metadata' => ['title' => 'Grande Sertão', 'author' => 'Guimarães Rosa'],
        ]);

        LocalCopy::create([
            'central_item_id' => $item->id,
            'library_id' => $lib->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        $publicRes = $this->get('/SOLAR1');
        $publicRes->assertOk()
            ->assertSee('Estante Solar')
            ->assertSee('text-ink', false)
            ->assertDontSee('text-slate-900', false);
    }

    public function test_key_migrated_routes_render_without_component_errors(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register-library')->assertOk();

        $lib = Library::create([
            'name' => 'Minha Casa',
            'library_type' => 'Pessoal',
            'is_public_page' => true,
            'share_code' => 'CASA01',
            'is_active' => true,
        ]);

        $owner = User::create([
            'name' => 'Dono',
            'email' => 'dono@example.com',
            'password' => Hash::make('password'),
            'role' => 'manager',
        ]);
        $lib->update(['owner_id' => $owner->id]);
        $owner->libraries()->attach($lib->id, ['role' => 'manager']);

        foreach ([
            '/dashboard',
            '/catalog',
            '/catalog/create',
            '/readings',
            '/readings/create',
            '/loans',
            '/users',
            '/profile',
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }
}
