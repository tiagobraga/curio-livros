<?php

namespace Tests\Feature;

use App\Models\CentralItem;
use App\Models\Library;
use App\Models\Loan;
use App\Models\LocalCopy;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogRemovalFromLibraryTest extends TestCase
{
    use RefreshDatabase;

    private function makeBook(string $title = 'Grande Sertão: Veredas', string $isbn = '9788535914849'): CentralItem
    {
        return CentralItem::create([
            'title' => $title,
            'isbn' => $isbn,
            'item_type' => 'book',
            'metadata' => [
                'title' => $title,
                'author' => 'João Guimarães Rosa',
                'publisher' => 'Companhia das Letras',
                'publication_year' => '2019',
                'isbn' => $isbn,
                'subjects' => ['Literatura Brasileira'],
            ],
        ]);
    }

    public function test_manager_can_remove_book_from_own_library_and_central_item_remains_for_future_additions(): void
    {
        $library = Library::create([
            'name' => 'Biblioteca Horizonte',
            'is_active' => true,
            'is_public_page' => true,
            'share_code' => 'HORIZ1',
        ]);

        $manager = User::factory()->create(['role' => 'manager']);
        $manager->libraries()->attach($library->id, ['role' => 'manager']);

        $book = $this->makeBook();
        $copy = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $library->id,
            'quantity' => 2,
            'status' => 'available',
        ]);

        $response = $this->actingAs($manager)->delete(route('catalog.remove_from_library', $book->id), [
            'library_id' => $library->id,
            'confirm_removal' => '1',
        ]);

        $response->assertRedirect(route('catalog.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('local_copies', ['id' => $copy->id]);
        $this->assertDatabaseHas('central_items', [
            'id' => $book->id,
            'deleted_at' => null,
        ]);

        // Gone from library catalog and public page
        $this->actingAs($manager)->get(route('catalog.index'))->assertDontSee($book->title);
        $this->get('/HORIZ1')->assertStatus(200)->assertDontSee($book->title);

        // Still present in collective DB via internal lookup
        $lookup = $this->actingAs($manager)->getJson(route('catalog.lookup', [
            'isbn' => $book->isbn,
            'library_id' => $library->id,
        ]));
        $lookup->assertOk()
            ->assertJsonPath('source', 'internal')
            ->assertJsonPath('central_item_id', $book->id)
            ->assertJsonPath('existing_copy', null);

        // Can be added back later reusing the exact same CentralItem
        $readd = $this->actingAs($manager)->post(route('catalog.store'), [
            'title' => $book->title,
            'author' => 'João Guimarães Rosa',
            'isbn' => $book->isbn,
            'library_id' => $library->id,
            'quantity' => 1,
        ]);
        $readd->assertRedirect();

        $this->assertSame(1, CentralItem::count());
        $this->assertDatabaseHas('local_copies', [
            'central_item_id' => $book->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'deleted_at' => null,
        ]);
    }

    public function test_attendant_can_remove_book_from_own_library_without_affecting_other_libraries(): void
    {
        $libraryA = Library::create(['name' => 'Biblioteca A', 'is_active' => true]);
        $libraryB = Library::create(['name' => 'Biblioteca B', 'is_active' => true]);

        $attendantA = User::factory()->create(['role' => 'attendant']);
        $attendantA->libraries()->attach($libraryA->id, ['role' => 'attendant']);

        $readerB = User::factory()->create(['role' => 'user']);
        $readerB->libraries()->attach($libraryB->id, ['role' => 'user']);

        $book = $this->makeBook('Vidas Secas', '9788501012074');

        $copyA = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $libraryA->id,
            'quantity' => 1,
            'status' => 'available',
        ]);
        $copyB = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $libraryB->id,
            'quantity' => 3,
            'status' => 'available',
        ]);

        $response = $this->actingAs($attendantA)->delete(route('catalog.remove_from_library', $book->id), [
            'library_id' => $libraryA->id,
            'confirm_removal' => '1',
        ]);

        $response->assertRedirect(route('catalog.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('local_copies', ['id' => $copyA->id]);
        $this->assertDatabaseHas('local_copies', [
            'id' => $copyB->id,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('central_items', [
            'id' => $book->id,
            'deleted_at' => null,
        ]);

        $this->actingAs($readerB)->get(route('catalog.index'))->assertSee('Vidas Secas');
    }

    public function test_removal_requires_extra_confirmation_checkbox(): void
    {
        $library = Library::create(['name' => 'Biblioteca Confirma', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'manager']);
        $manager->libraries()->attach($library->id, ['role' => 'manager']);

        $book = $this->makeBook();
        $copy = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        $response = $this->actingAs($manager)->delete(route('catalog.remove_from_library', $book->id), [
            'library_id' => $library->id,
        ]);
        $response->assertSessionHasErrors('confirm_removal');

        $responseZero = $this->actingAs($manager)->delete(route('catalog.remove_from_library', $book->id), [
            'library_id' => $library->id,
            'confirm_removal' => '0',
        ]);
        $responseZero->assertSessionHasErrors('confirm_removal');

        $this->assertDatabaseHas('local_copies', [
            'id' => $copy->id,
            'deleted_at' => null,
        ]);
    }

    public function test_reader_cannot_remove_book_and_does_not_see_remove_button(): void
    {
        $library = Library::create(['name' => 'Biblioteca Leitor', 'is_active' => true]);
        $reader = User::factory()->create(['role' => 'user']);
        $reader->libraries()->attach($library->id, ['role' => 'user']);

        $book = $this->makeBook();
        $copy = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        $this->actingAs($reader)
            ->delete(route('catalog.remove_from_library', $book->id), [
                'library_id' => $library->id,
                'confirm_removal' => '1',
            ])
            ->assertStatus(403);

        $this->assertDatabaseHas('local_copies', [
            'id' => $copy->id,
            'deleted_at' => null,
        ]);

        foreach (['card', 'list'] as $layout) {
            $this->actingAs($reader)
                ->get(route('catalog.index', ['layout' => $layout]))
                ->assertStatus(200)
                ->assertDontSee('openRemoveFromCatalogFromElement', false);
        }

        $this->actingAs($reader)
            ->get(route('catalog.show', $book->id))
            ->assertStatus(200)
            ->assertDontSee('openRemoveFromCatalogFromElement', false);
    }

    public function test_manager_or_attendant_cannot_remove_book_from_unmanaged_library(): void
    {
        $libraryA = Library::create(['name' => 'Biblioteca Própria', 'is_active' => true]);
        $libraryB = Library::create(['name' => 'Biblioteca Externa', 'is_active' => true]);

        $managerA = User::factory()->create(['role' => 'manager']);
        $managerA->libraries()->attach($libraryA->id, ['role' => 'manager']);
        // Even as a reader in Library B, removal must remain forbidden
        $managerA->libraries()->attach($libraryB->id, ['role' => 'user']);

        $book = $this->makeBook();
        $copyB = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $libraryB->id,
            'quantity' => 2,
            'status' => 'available',
        ]);

        $this->actingAs($managerA)
            ->delete(route('catalog.remove_from_library', $book->id), [
                'library_id' => $libraryB->id,
                'confirm_removal' => '1',
            ])
            ->assertStatus(403);

        $this->assertDatabaseHas('local_copies', [
            'id' => $copyB->id,
            'deleted_at' => null,
        ]);
    }

    public function test_removal_is_blocked_when_library_has_active_loan_and_allowed_after_return(): void
    {
        $library = Library::create(['name' => 'Biblioteca Empréstimo', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'manager']);
        $manager->libraries()->attach($library->id, ['role' => 'manager']);

        $reader = User::factory()->create(['role' => 'user']);
        $reader->libraries()->attach($library->id, ['role' => 'user']);

        $book = $this->makeBook();
        $copy = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'borrowed',
        ]);

        $loan = Loan::create([
            'local_copy_id' => $copy->id,
            'user_id' => $reader->id,
            'attendant_id' => $manager->id,
            'loan_date' => Carbon::today(),
            'due_date' => Carbon::today()->addDays(14),
            'status' => 'borrowed',
        ]);

        // Blocked while active loan exists
        $blocked = $this->actingAs($manager)->delete(route('catalog.remove_from_library', $book->id), [
            'library_id' => $library->id,
            'confirm_removal' => '1',
        ]);
        $blocked->assertRedirect();
        $blocked->assertSessionHas('error');

        $this->assertDatabaseHas('local_copies', [
            'id' => $copy->id,
            'deleted_at' => null,
        ]);

        // Mark loan as returned
        $loan->update([
            'return_date' => Carbon::today(),
            'status' => 'returned',
        ]);

        $allowed = $this->actingAs($manager)->delete(route('catalog.remove_from_library', $book->id), [
            'library_id' => $library->id,
            'confirm_removal' => '1',
        ]);
        $allowed->assertRedirect(route('catalog.index'));
        $allowed->assertSessionHas('success');

        $this->assertSoftDeleted('local_copies', ['id' => $copy->id]);
        $this->assertDatabaseHas('loans', ['id' => $loan->id]);
        $this->assertDatabaseHas('central_items', ['id' => $book->id, 'deleted_at' => null]);
    }

    public function test_manager_and_attendant_see_remove_button_in_catalog_index_show_and_edit(): void
    {
        $library = Library::create(['name' => 'Biblioteca UI', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'manager']);
        $manager->libraries()->attach($library->id, ['role' => 'manager']);

        $attendant = User::factory()->create(['role' => 'attendant']);
        $attendant->libraries()->attach($library->id, ['role' => 'attendant']);

        $book = $this->makeBook();
        LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        foreach ([$manager, $attendant] as $staff) {
            foreach (['card', 'list'] as $layout) {
                $this->actingAs($staff)
                    ->get(route('catalog.index', ['layout' => $layout]))
                    ->assertStatus(200)
                    ->assertSee('openRemoveFromCatalogFromElement', false)
                    ->assertSee('id="remove-catalog-modal"', false);
            }

            $this->actingAs($staff)
                ->get(route('catalog.show', $book->id))
                ->assertStatus(200)
                ->assertSee('openRemoveFromCatalogFromElement', false)
                ->assertSee('id="remove-catalog-modal"', false);

            $this->actingAs($staff)
                ->get(route('catalog.edit', $book->id))
                ->assertStatus(200)
                ->assertSee('openRemoveFromCatalogFromElement', false)
                ->assertSee('id="remove-catalog-modal"', false);
        }

        // Public shared page must never show the remove button
        $this->get('/' . $book->share_code)
            ->assertStatus(200)
            ->assertDontSee('openRemoveFromCatalogFromElement', false);
    }
}
