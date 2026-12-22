<?php

namespace Tests\Feature;

use App\Models\CentralItem;
use App\Models\Library;
use App\Models\Loan;
use App\Models\LocalCopy;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GuidedRegistrationAndCirculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_copy_in_same_library_requires_explicit_confirmation(): void
    {
        $library = Library::create(['name' => 'Biblioteca Guia', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'manager']);
        $manager->libraries()->attach($library->id, ['role' => 'manager']);

        $item = CentralItem::create([
            'title' => 'Cem sonetos de amor',
            'isbn' => '9788525431820',
            'item_type' => 'book',
            'metadata' => ['title' => 'Cem sonetos de amor', 'author' => 'Pablo Neruda'],
        ]);
        $copy = LocalCopy::create([
            'central_item_id' => $item->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        // Without confirm_add_copy: blocked with duplicate_copy_warning, quantity unchanged
        $blocked = $this->actingAs($manager)->post(route('catalog.store'), [
            'title' => 'Cem sonetos de amor',
            'author' => 'Pablo Neruda',
            'isbn' => '9788525431820',
            'library_id' => $library->id,
            'quantity' => 1,
        ]);
        $blocked->assertRedirect();
        $blocked->assertSessionHas('duplicate_copy_warning');
        $this->assertSame(1, $copy->fresh()->quantity);

        // With confirm_add_copy=1: allowed, quantity incremented to 2
        $confirmed = $this->actingAs($manager)->post(route('catalog.store'), [
            'title' => 'Cem sonetos de amor',
            'author' => 'Pablo Neruda',
            'isbn' => '9788525431820',
            'library_id' => $library->id,
            'quantity' => 1,
            'confirm_add_copy' => '1',
        ]);
        $confirmed->assertRedirect(route('catalog.index'));
        $this->assertSame(2, $copy->fresh()->quantity);
    }

    public function test_check_duplicates_detects_manual_title_matches_in_library_and_collective(): void
    {
        $libA = Library::create(['name' => 'Lib A', 'is_active' => true]);
        $libB = Library::create(['name' => 'Lib B', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'manager']);
        $manager->libraries()->attach($libA->id, ['role' => 'manager']);

        $inLibItem = CentralItem::create([
            'title' => 'Cem Sonetos de Amor',
            'item_type' => 'book',
            'metadata' => ['author' => 'Pablo Neruda'],
        ]);
        LocalCopy::create([
            'central_item_id' => $inLibItem->id,
            'library_id' => $libA->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        $inCollectiveItem = CentralItem::create([
            'title' => 'Sonetos Completos',
            'item_type' => 'book',
            'metadata' => ['author' => 'William Shakespeare'],
        ]);
        LocalCopy::create([
            'central_item_id' => $inCollectiveItem->id,
            'library_id' => $libB->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        $res = $this->actingAs($manager)->getJson(route('catalog.check_duplicates', [
            'title' => 'sonetos',
            'library_id' => $libA->id,
        ]));
        $res->assertOk()
            ->assertJsonCount(1, 'in_library')
            ->assertJsonCount(1, 'in_collective')
            ->assertJsonPath('in_library.0.id', $inLibItem->id)
            ->assertJsonPath('in_collective.0.id', $inCollectiveItem->id);
    }

    public function test_manager_of_another_library_can_borrow_when_linked_and_cross_library_borrow_is_blocked(): void
    {
        Mail::fake();

        $libA = Library::create(['name' => 'Biblioteca A', 'is_active' => true]);
        $libB = Library::create(['name' => 'Biblioteca B', 'is_active' => true]);

        $staffA = User::factory()->create(['role' => 'manager']);
        $staffA->libraries()->attach($libA->id, ['role' => 'manager']);
        $staffA->libraries()->attach($libB->id, ['role' => 'manager']);

        // Manager of personal library B, who is also linked to Library A
        $friendManager = User::factory()->create(['role' => 'manager']);
        $friendManager->libraries()->attach($libA->id, ['role' => 'user']);

        // Reader linked ONLY to Library B
        $readerOnlyB = User::factory()->create(['role' => 'user']);
        $readerOnlyB->libraries()->attach($libB->id, ['role' => 'user']);

        $book = CentralItem::create(['title' => 'Obra Empréstimo', 'item_type' => 'book']);
        $copyA = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $libA->id,
            'quantity' => 2,
            'status' => 'available',
        ]);

        // Manager linked to Library A CAN borrow from Library A
        $ok = $this->actingAs($staffA)->post(route('loans.store'), [
            'user_id' => $friendManager->id,
            'local_copy_id' => $copyA->id,
            'due_date' => Carbon::today()->addDays(14)->toDateString(),
            'notes' => 'Entregue no encontro mensal',
        ]);
        $ok->assertRedirect(route('loans.index'));
        $this->assertDatabaseHas('loans', [
            'user_id' => $friendManager->id,
            'local_copy_id' => $copyA->id,
            'notes' => 'Entregue no encontro mensal',
        ]);

        // Reader linked ONLY to Library B CANNOT borrow Library A's copy
        $blocked = $this->actingAs($staffA)->post(route('loans.store'), [
            'user_id' => $readerOnlyB->id,
            'local_copy_id' => $copyA->id,
            'due_date' => Carbon::today()->addDays(7)->toDateString(),
        ]);
        $blocked->assertSessionHasErrors('user_id');
    }

    public function test_loan_is_overdue_only_after_due_date(): void
    {
        $todayLoan = new Loan(['due_date' => Carbon::today(), 'return_date' => null]);
        $yesterdayLoan = new Loan(['due_date' => Carbon::yesterday(), 'return_date' => null]);
        $returnedLoan = new Loan(['due_date' => Carbon::yesterday(), 'return_date' => Carbon::today()]);

        $this->assertFalse($todayLoan->isOverdue());
        $this->assertTrue($todayLoan->isDueToday());
        $this->assertTrue($yesterdayLoan->isOverdue());
        $this->assertFalse($returnedLoan->isOverdue());
    }

    public function test_quick_create_reader_works_without_email_and_blocks_unmanaged_library(): void
    {
        Mail::fake();

        $libA = Library::create(['name' => 'Lib Própria', 'is_active' => true]);
        $libB = Library::create(['name' => 'Lib Alheia', 'is_active' => true]);

        $attendant = User::factory()->create(['role' => 'attendant']);
        $attendant->libraries()->attach($libA->id, ['role' => 'attendant']);

        $res = $this->actingAs($attendant)->postJson(route('loans.quick_reader'), [
            'name' => 'Amigo Sem Email',
            'library_id' => $libA->id,
            'phone' => '(11) 98888-7777',
        ]);
        $res->assertStatus(201)
            ->assertJsonPath('name', 'Amigo Sem Email')
            ->assertJsonPath('is_placeholder_email', true);

        Mail::assertNothingSent();

        $this->actingAs($attendant)->postJson(route('loans.quick_reader'), [
            'name' => 'Tentativa Indevida',
            'library_id' => $libB->id,
        ])->assertStatus(403);
    }

    public function test_renew_reopen_and_cancel_loan_lifecycle(): void
    {
        $lib = Library::create(['name' => 'Lib Ciclo', 'is_active' => true]);
        $attendant = User::factory()->create(['role' => 'attendant']);
        $attendant->libraries()->attach($lib->id, ['role' => 'attendant']);

        $reader = User::factory()->create(['role' => 'user', 'phone' => '11999990000']);
        $reader->libraries()->attach($lib->id, ['role' => 'user']);

        $book = CentralItem::create(['title' => 'Livro Ciclo', 'item_type' => 'book']);
        $copy = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $lib->id,
            'quantity' => 1,
            'status' => 'borrowed',
        ]);

        $due = Carbon::today()->addDays(7);
        $loan = Loan::create([
            'local_copy_id' => $copy->id,
            'user_id' => $reader->id,
            'attendant_id' => $attendant->id,
            'loan_date' => Carbon::today(),
            'due_date' => $due,
            'status' => 'borrowed',
        ]);

        // Renew +14 days
        $this->actingAs($attendant)->post(route('loans.renew', $loan->id), ['days' => 14])
            ->assertRedirect()
            ->assertSessionHas('last_loan_whatsapp');
        $loan->refresh();
        $this->assertSame(1, $loan->renewals_count);
        $this->assertSame($due->copy()->addDays(14)->toDateString(), $loan->due_date->toDateString());

        // Return then reopen
        $this->actingAs($attendant)->post(route('loans.return', $loan->id))->assertRedirect();
        $this->assertNotNull($loan->fresh()->return_date);
        $this->assertSame('available', $copy->fresh()->status);

        $this->actingAs($attendant)->post(route('loans.reopen', $loan->id))->assertRedirect();
        $this->assertNull($loan->fresh()->return_date);
        $this->assertSame('borrowed', $copy->fresh()->status);

        // Cancel active loan (soft delete) and free copy
        $this->actingAs($attendant)->delete(route('loans.destroy', $loan->id))->assertRedirect();
        $this->assertSoftDeleted('loans', ['id' => $loan->id]);
        $this->assertSame('available', $copy->fresh()->status);
    }

    public function test_dashboard_new_loan_button_points_to_loans_create_and_search_is_case_insensitive(): void
    {
        $lib = Library::create(['name' => 'Lib Dash', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'manager']);
        $manager->libraries()->attach($lib->id, ['role' => 'manager']);

        $reader = User::factory()->create(['role' => 'user', 'name' => 'Maria Clara']);
        $reader->libraries()->attach($lib->id, ['role' => 'user']);

        $book = CentralItem::create(['title' => 'Dom Casmurro', 'item_type' => 'book']);
        $copy = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $lib->id,
            'quantity' => 1,
            'status' => 'borrowed',
        ]);
        Loan::create([
            'local_copy_id' => $copy->id,
            'user_id' => $reader->id,
            'attendant_id' => $manager->id,
            'loan_date' => Carbon::today(),
            'due_date' => Carbon::yesterday(),
            'status' => 'borrowed',
        ]);

        $this->actingAs($manager)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('href="' . route('loans.create') . '"', false)
            ->assertSee('status=late', false);

        $this->actingAs($manager)->get(route('loans.index', ['search' => 'dom casmurro']))
            ->assertStatus(200)
            ->assertSee('Dom Casmurro');
    }
}
