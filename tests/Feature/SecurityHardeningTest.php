<?php

namespace Tests\Feature;

use App\Mail\UserCreatedMail;
use App\Mail\UserPasswordChangedMail;
use App\Models\CentralItem;
use App\Models\Library;
use App\Models\Loan;
use App\Models\LocalCopy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_plaintext_passwords_are_sent_in_mail_but_never_stored_in_database_or_queueable(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $library = Library::create(['name' => 'Biblioteca Segura', 'is_active' => true]);

        $plainCreated = 'SenhaSuperForte!123';
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Usuario Seguro',
            'email' => 'seguro@example.com',
            'password' => $plainCreated,
            'password_confirmation' => $plainCreated,
            'library_roles' => [$library->id => 'user'],
        ])->assertRedirect(route('users.index'));

        $user = User::where('email', 'seguro@example.com')->firstOrFail();
        $this->assertNotEquals($plainCreated, $user->password);
        $this->assertTrue(Hash::check($plainCreated, $user->password));

        Mail::assertSent(UserCreatedMail::class, function ($mail) use ($plainCreated) {
            return $mail->hasTo('seguro@example.com') && $mail->password === $plainCreated;
        });

        $plainUpdated = 'NovaSenhaSegura!456';
        $this->actingAs($admin)->put(route('users.update-password', $user->id), [
            'password' => $plainUpdated,
            'password_confirmation' => $plainUpdated,
        ])->assertRedirect();

        $user->refresh();
        $this->assertNotEquals($plainUpdated, $user->password);
        $this->assertTrue(Hash::check($plainUpdated, $user->password));

        Mail::assertSent(UserPasswordChangedMail::class, function ($mail) use ($plainUpdated) {
            return $mail->hasTo('seguro@example.com') && $mail->password === $plainUpdated;
        });

        $this->assertEquals(0, DB::table('jobs')->count());
        $this->assertEquals(0, DB::table('failed_jobs')->count());

        $this->expectException(\LogicException::class);
        app('queue')->connection();
        (new UserCreatedMail($user, $plainCreated))->queue(app('queue'));
    }

    public function test_password_changed_mail_cannot_be_queued(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->expectException(\LogicException::class);
        (new UserPasswordChangedMail($user, 'Segredo123'))->later(60, app('queue'));
    }

    public function test_catalog_show_scopes_loan_history_and_shared_view_never_exposes_loans(): void
    {
        $libA = Library::create(['name' => 'Biblioteca A', 'is_active' => true]);
        $libB = Library::create(['name' => 'Biblioteca B', 'is_active' => true]);

        $attendantA = User::factory()->create(['role' => 'attendant']);
        $attendantA->libraries()->attach($libA->id, ['role' => 'attendant']);

        $readerA = User::factory()->create(['role' => 'user', 'name' => 'Leitor Secreto A', 'email' => 'leitor-a@example.com']);
        $readerB = User::factory()->create(['role' => 'user', 'name' => 'Leitor Secreto B', 'email' => 'leitor-b@example.com']);

        $book = CentralItem::create([
            'title' => 'Obra Compartilhada',
            'item_type' => 'book',
            'metadata' => ['title' => 'Obra Compartilhada'],
        ]);

        $copyA = LocalCopy::create(['central_item_id' => $book->id, 'library_id' => $libA->id, 'quantity' => 1, 'status' => 'available']);
        $copyB = LocalCopy::create(['central_item_id' => $book->id, 'library_id' => $libB->id, 'quantity' => 1, 'status' => 'available']);

        Loan::create([
            'local_copy_id' => $copyA->id,
            'user_id' => $readerA->id,
            'attendant_id' => $attendantA->id,
            'loan_date' => now(),
            'due_date' => now()->addDays(7),
            'status' => 'borrowed',
        ]);

        Loan::create([
            'local_copy_id' => $copyB->id,
            'user_id' => $readerB->id,
            'attendant_id' => $attendantA->id,
            'loan_date' => now(),
            'due_date' => now()->addDays(7),
            'status' => 'borrowed',
        ]);

        // Authenticated attendant A sees only library A loans
        $showRes = $this->actingAs($attendantA)->get(route('catalog.show', $book->id));
        $showRes->assertStatus(200);
        $showRes->assertSee('Leitor Secreto A');
        $showRes->assertDontSee('Leitor Secreto B');

        // Public shared view never exposes loans even when viewed by an authenticated attendant
        $sharedRes = $this->actingAs($attendantA)->get('/' . $book->share_code);
        $sharedRes->assertStatus(200);
        $sharedRes->assertDontSee('Leitor Secreto A');
        $sharedRes->assertDontSee('Leitor Secreto B');
        $sharedRes->assertViewHas('loans', fn ($loans) => $loans->isEmpty());
    }

    public function test_manager_cannot_update_user_from_reader_only_library(): void
    {
        $libManaged = Library::create(['name' => 'Gerenciada', 'is_active' => true]);
        $libReaderOnly = Library::create(['name' => 'Apenas Leitor', 'is_active' => true]);

        $manager = User::factory()->create(['role' => 'manager']);
        $manager->libraries()->attach($libManaged->id, ['role' => 'manager']);
        $manager->libraries()->attach($libReaderOnly->id, ['role' => 'user']);

        $targetReader = User::factory()->create(['role' => 'user']);
        $targetReader->libraries()->attach($libReaderOnly->id, ['role' => 'user']);

        $response = $this->actingAs($manager)->put(route('users.update', $targetReader->id), [
            'name' => 'Tentativa Indevida',
            'email' => $targetReader->email,
            'library_roles' => [$libReaderOnly->id => 'user'],
        ]);

        $response->assertStatus(403);
    }

    public function test_custom_fields_endpoint_requires_staff_access_to_library(): void
    {
        $libA = Library::create(['name' => 'Lib A', 'is_active' => true]);
        $libB = Library::create(['name' => 'Lib B', 'is_active' => true]);

        $reader = User::factory()->create(['role' => 'user']);
        $reader->libraries()->attach($libA->id, ['role' => 'user']);

        $attendantA = User::factory()->create(['role' => 'attendant']);
        $attendantA->libraries()->attach($libA->id, ['role' => 'attendant']);

        $this->actingAs($reader)->getJson(route('libraries.custom_fields', $libA->id))->assertStatus(403);
        $this->actingAs($attendantA)->getJson(route('libraries.custom_fields', $libB->id))->assertStatus(403);
        $this->actingAs($attendantA)->getJson(route('libraries.custom_fields', $libA->id))->assertStatus(200);
    }
}
