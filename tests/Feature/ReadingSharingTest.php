<?php

namespace Tests\Feature;

use App\Mail\BookReturnedMail;
use App\Models\BookReview;
use App\Models\CentralItem;
use App\Models\Library;
use App\Models\Loan;
use App\Models\LocalCopy;
use App\Models\User;
use App\Models\UserReading;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_toggle_reading_statuses_and_publish_reading_shelf(): void
    {
        $user = User::factory()->create(['name' => 'Ana Leitora', 'role' => 'user']);
        $book = CentralItem::create([
            'title' => 'Quarto de Despejo',
            'item_type' => 'book',
            'metadata' => ['author' => 'Carolina Maria de Jesus'],
        ]);

        // Set status -> reading
        $this->actingAs($user)->post(route('readings.upsert', $book->id), ['status' => 'reading'])
            ->assertRedirect();
        $this->assertDatabaseHas('user_readings', [
            'user_id' => $user->id,
            'central_item_id' => $book->id,
            'status' => 'reading',
        ]);

        // Set status -> read + review
        $this->actingAs($user)->post(route('readings.upsert', $book->id), ['status' => 'read'])
            ->assertRedirect();
        BookReview::create([
            'user_id' => $user->id,
            'central_item_id' => $book->id,
            'rating' => 5,
            'comment' => 'Leitura transformadora!',
        ]);

        // Reject reserved share code
        $this->actingAs($user)->put(route('readings.settings'), [
            'is_public_readings' => '1',
            'reading_share_code' => 'catalog',
        ])->assertSessionHasErrors('reading_share_code');

        // Enable public shelf with custom code
        $this->actingAs($user)->put(route('readings.settings'), [
            'is_public_readings' => '1',
            'reading_share_code' => 'ana-lendo',
            'reading_bio' => 'Minhas recomendações literárias.',
        ])->assertRedirect(route('readings.index'));

        $this->get('/leituras/ana-lendo')
            ->assertStatus(200)
            ->assertSee('Ana Leitora')
            ->assertSee('Quarto de Despejo')
            ->assertSee('Leitura transformadora!')
            ->assertSee('og:title', false);

        // Remove reading status
        $this->actingAs($user)->post(route('readings.upsert', $book->id), ['status' => 'none'])
            ->assertRedirect();
        $this->assertSame(0, UserReading::where('user_id', $user->id)->count());
    }

    public function test_returned_book_email_contains_review_cta_link(): void
    {
        $lib = Library::create(['name' => 'Lib Mail', 'is_active' => true]);
        $reader = User::factory()->create(['role' => 'user']);
        $attendant = User::factory()->create(['role' => 'attendant']);
        $book = CentralItem::create(['title' => 'Livro Devolvido', 'item_type' => 'book']);
        $copy = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $lib->id,
            'quantity' => 1,
            'status' => 'available',
        ]);
        $loan = Loan::create([
            'local_copy_id' => $copy->id,
            'user_id' => $reader->id,
            'attendant_id' => $attendant->id,
            'loan_date' => Carbon::today()->subDays(5),
            'due_date' => Carbon::today()->addDays(5),
            'return_date' => Carbon::today(),
            'status' => 'returned',
        ]);

        $rendered = (new BookReturnedMail($loan))->render();
        $this->assertStringContainsString(route('catalog.show', $book->id), $rendered);
        $this->assertStringContainsString('Avaliar e compartilhar esta leitura', $rendered);
    }

    public function test_public_book_shows_whatsapp_request_when_available_and_return_date_when_borrowed(): void
    {
        $lib = Library::create([
            'name' => 'Biblioteca Bairro',
            'share_code' => 'BAIRRO',
            'is_public_page' => true,
            'is_active' => true,
            'phone' => '(21) 99999-1234',
        ]);
        $book = CentralItem::create(['title' => 'A Hora da Estrela', 'item_type' => 'book']);
        $copy = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $lib->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        // Available copy shows WhatsApp borrow button
        $this->get('/' . $book->share_code . '?lib=BAIRRO')
            ->assertStatus(200)
            ->assertSee('https://wa.me/5521999991234?text=', false);

        // Mark as borrowed with active loan -> shows expected return date (without reader name)
        $reader = User::factory()->create(['role' => 'user', 'name' => 'Leitor Oculto']);
        $attendant = User::factory()->create(['role' => 'attendant']);
        $expectedDate = Carbon::today()->addDays(10);
        Loan::create([
            'local_copy_id' => $copy->id,
            'user_id' => $reader->id,
            'attendant_id' => $attendant->id,
            'loan_date' => Carbon::today(),
            'due_date' => $expectedDate,
            'status' => 'borrowed',
        ]);
        $copy->update(['status' => 'borrowed']);

        $this->get('/' . $book->share_code . '?lib=BAIRRO')
            ->assertStatus(200)
            ->assertSee($expectedDate->format('d/m/Y'))
            ->assertDontSee('Leitor Oculto');
    }

    public function test_catalog_index_displays_availability_badges(): void
    {
        $lib = Library::create(['name' => 'Lib Selo', 'is_active' => true]);
        $reader = User::factory()->create(['role' => 'user']);
        $reader->libraries()->attach($lib->id, ['role' => 'user']);

        $availBook = CentralItem::create(['title' => 'Livro Disponível', 'item_type' => 'book']);
        LocalCopy::create([
            'central_item_id' => $availBook->id,
            'library_id' => $lib->id,
            'quantity' => 2,
            'status' => 'available',
        ]);

        $unavailBook = CentralItem::create(['title' => 'Livro Indisponível', 'item_type' => 'book']);
        LocalCopy::create([
            'central_item_id' => $unavailBook->id,
            'library_id' => $lib->id,
            'quantity' => 1,
            'status' => 'unavailable',
        ]);

        $this->actingAs($reader)->get(route('catalog.index', ['layout' => 'card']))
            ->assertStatus(200)
            ->assertSee('2 ' . __('disponíveis'))
            ->assertSee(__('Indisponível'));
    }
}
