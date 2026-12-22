<?php

namespace Tests\Feature;

use App\Models\CentralItem;
use App\Models\User;
use App\Models\BookReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_can_submit_review_with_valid_rating_and_comment(): void
    {
        $reader = User::factory()->create(['role' => 'user']);
        $book = CentralItem::create([
            'title' => 'Livro de Teste',
            'isbn' => '9788535902777',
            'item_type' => 'book',
            'metadata' => [
                'title' => 'Livro de Teste',
                'author' => 'Autor Teste',
                'subjects' => ['Ficção']
            ]
        ]);

        $response = $this->actingAs($reader)->post(route('catalog.reviews.store', $book->id), [
            'rating' => 4,
            'comment' => 'Ótimo livro, gostei bastante da leitura.',
        ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('book_reviews', [
            'user_id' => $reader->id,
            'central_item_id' => $book->id,
            'rating' => 4,
            'comment' => 'Ótimo livro, gostei bastante da leitura.',
        ]);
    }

    public function test_reader_comment_filters_swear_words(): void
    {
        $reader = User::factory()->create(['role' => 'user']);
        $book = CentralItem::create([
            'title' => 'Livro de Teste',
            'isbn' => '9788535902777',
            'item_type' => 'book',
            'metadata' => [
                'title' => 'Livro de Teste',
                'author' => 'Autor Teste',
                'subjects' => []
            ]
        ]);

        // "puta" and "caralho" are swear words and should be replaced by "***"
        $response = $this->actingAs($reader)->post(route('catalog.reviews.store', $book->id), [
            'rating' => 3,
            'comment' => 'Que livro puta e caralho de bom!',
        ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('book_reviews', [
            'user_id' => $reader->id,
            'central_item_id' => $book->id,
            'rating' => 3,
            'comment' => 'Que livro *** e *** de bom!',
        ]);
    }

    public function test_reader_comment_validation_limit_of_1000_characters(): void
    {
        $reader = User::factory()->create(['role' => 'user']);
        $book = CentralItem::create([
            'title' => 'Livro de Teste',
            'isbn' => '9788535902777',
            'item_type' => 'book',
            'metadata' => ['title' => 'Livro de Teste']
        ]);

        // Comment with 1001 characters
        $longComment = str_repeat('a', 1001);

        $response = $this->actingAs($reader)->post(route('catalog.reviews.store', $book->id), [
            'rating' => 5,
            'comment' => $longComment,
        ]);

        $response->assertSessionHasErrors('comment');
        $this->assertDatabaseMissing('book_reviews', [
            'user_id' => $reader->id,
            'central_item_id' => $book->id,
        ]);
    }

    public function test_curator_or_admin_can_delete_comments_but_manager_cannot(): void
    {
        $reader = User::factory()->create(['role' => 'user']);
        $manager = User::factory()->create(['role' => 'manager']);
        $curator = User::factory()->create(['role' => 'curator']);
        $book = CentralItem::create([
            'title' => 'Livro de Teste',
            'isbn' => '9788535902777',
            'item_type' => 'book',
            'metadata' => ['title' => 'Livro de Teste']
        ]);

        $review = BookReview::create([
            'user_id' => $reader->id,
            'central_item_id' => $book->id,
            'rating' => 5,
            'comment' => 'Um comentário qualquer.',
        ]);

        // Attempting to delete review with another reader should fail
        $otherReader = User::factory()->create(['role' => 'user']);
        $response = $this->actingAs($otherReader)->delete(route('catalog.reviews.destroy', $review->id));
        $response->assertStatus(403);
        $this->assertDatabaseHas('book_reviews', ['id' => $review->id, 'deleted_at' => null]);

        // Attempting with manager should fail
        $response2 = $this->actingAs($manager)->delete(route('catalog.reviews.destroy', $review->id));
        $response2->assertStatus(403);
        $this->assertDatabaseHas('book_reviews', ['id' => $review->id, 'deleted_at' => null]);

        // Attempting with curator should succeed
        $response3 = $this->actingAs($curator)->delete(route('catalog.reviews.destroy', $review->id));
        $response3->assertRedirect();
        
        // Assert review is soft deleted
        $this->assertSoftDeleted('book_reviews', ['id' => $review->id]);
    }

    public function test_reviews_are_paginated_on_book_details_page(): void
    {
        $reader = User::factory()->create(['role' => 'user']);
        $book = CentralItem::create([
            'title' => 'Livro de Teste',
            'isbn' => '9788535902777',
            'item_type' => 'book',
            'metadata' => [
                'title' => 'Livro de Teste',
                'author' => 'Autor Teste',
                'description' => 'Minha Sinopse',
                'subjects' => []
            ]
        ]);

        // Create 11 reviews
        for ($i = 0; $i < 11; $i++) {
            $user = User::factory()->create(['role' => 'user']);
            BookReview::create([
                'user_id' => $user->id,
                'central_item_id' => $book->id,
                'rating' => 4,
                'comment' => "Review number {$i}",
            ]);
        }

        $response = $this->actingAs($reader)->get(route('catalog.show', $book->id));
        $response->assertStatus(200);
        $response->assertViewHas('reviews');
        
        $reviewsInView = $response->viewData('reviews');
        $this->assertInstanceOf(\Illuminate\Pagination\LengthAwarePaginator::class, $reviewsInView);
        $this->assertEquals(11, $reviewsInView->total());
        $this->assertEquals(10, $reviewsInView->count()); // Page 1 has 10 reviews
    }

    public function test_library_manager_can_submit_and_update_public_comment_on_book_registered_in_own_library(): void
    {
        $library = \App\Models\Library::create([
            'name' => 'Biblioteca do Dono',
            'share_code' => 'DONO01',
            'is_public_page' => true,
            'is_active' => true,
        ]);
        $manager = User::factory()->create(['role' => 'manager', 'name' => 'Carlos Gestor']);
        $library->update(['owner_id' => $manager->id]);
        $manager->libraries()->attach($library->id, ['role' => 'manager']);

        $book = CentralItem::create([
            'title' => 'Grande Sertão: Veredas',
            'isbn' => '9788535911664',
            'item_type' => 'book',
            'share_code' => 'GSV001',
            'metadata' => ['title' => 'Grande Sertão: Veredas', 'author' => 'Guimarães Rosa'],
        ]);
        \App\Models\LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        // Manager sees review form on catalog.show
        $this->actingAs($manager)->get(route('catalog.show', $book->id))
            ->assertStatus(200)
            ->assertSee(route('catalog.reviews.store', $book->id));

        // Manager submits public comment
        $this->actingAs($manager)->post(route('catalog.reviews.store', $book->id), [
            'rating' => 5,
            'comment' => 'Obra indispensável da literatura brasileira!',
        ])->assertRedirect();

        $this->assertDatabaseHas('book_reviews', [
            'user_id' => $manager->id,
            'central_item_id' => $book->id,
            'rating' => 5,
            'comment' => 'Obra indispensável da literatura brasileira!',
        ]);

        // Manager updates comment
        $this->actingAs($manager)->post(route('catalog.reviews.store', $book->id), [
            'rating' => 4,
            'comment' => 'Recomendação atualizada pelo gestor da unidade.',
        ])->assertRedirect();

        // Public book share page displays the comment and manager badge
        $this->get('/GSV001')
            ->assertStatus(200)
            ->assertSee('Recomendação atualizada pelo gestor da unidade.')
            ->assertSee('Biblioteca do Dono');

        // Public library catalog highlights the library note
        $this->get('/DONO01')
            ->assertStatus(200)
            ->assertSee('Recomendação atualizada pelo gestor da unidade.');
    }

    public function test_library_manager_can_submit_public_comment_during_book_registration(): void
    {
        $library = \App\Models\Library::create([
            'name' => 'Biblioteca Cadastro',
            'is_active' => true,
        ]);
        $manager = User::factory()->create(['role' => 'manager']);
        $library->update(['owner_id' => $manager->id]);
        $manager->libraries()->attach($library->id, ['role' => 'manager']);

        $response = $this->actingAs($manager)->post(route('catalog.store'), [
            'title' => 'Vidas Secas',
            'author' => 'Graciliano Ramos',
            'isbn' => '9788501012074',
            'library_id' => $library->id,
            'quantity' => 1,
            'public_rating' => 5,
            'public_comment' => 'Clássico absoluto, porra muito bom!',
        ]);

        $response->assertRedirect(route('catalog.index'));

        $book = CentralItem::where('title', 'Vidas Secas')->firstOrFail();
        $this->assertDatabaseHas('book_reviews', [
            'user_id' => $manager->id,
            'central_item_id' => $book->id,
            'rating' => 5,
            'comment' => 'Clássico absoluto, *** muito bom!',
        ]);
    }

    public function test_library_manager_can_comment_on_book_not_in_own_library_without_manager_badge(): void
    {
        $ownLib = \App\Models\Library::create(['name' => 'Minha Lib', 'is_active' => true]);
        $otherLib = \App\Models\Library::create(['name' => 'Outra Lib', 'is_active' => true]);

        $manager = User::factory()->create(['role' => 'manager']);
        $manager->libraries()->attach($ownLib->id, ['role' => 'manager']);

        $book = CentralItem::create([
            'title' => 'Obra Externa',
            'item_type' => 'book',
            'metadata' => ['title' => 'Obra Externa'],
        ]);
        \App\Models\LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $otherLib->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        $this->actingAs($manager)->post(route('catalog.reviews.store', $book->id), [
            'rating' => 4,
            'comment' => 'Comentário pessoal de leitura.',
        ])->assertRedirect();

        $this->assertDatabaseHas('book_reviews', [
            'user_id' => $manager->id,
            'central_item_id' => $book->id,
            'rating' => 4,
            'comment' => 'Comentário pessoal de leitura.',
        ]);

        $this->get('/' . $book->share_code)
            ->assertStatus(200)
            ->assertSee('Comentário pessoal de leitura.')
            ->assertDontSee('Gestor · Minha Lib');
    }

    public function test_attendant_can_submit_book_review(): void
    {
        $library = \App\Models\Library::create(['name' => 'Lib Atendente', 'is_active' => true]);
        $attendant = User::factory()->create(['role' => 'attendant']);
        $attendant->libraries()->attach($library->id, ['role' => 'attendant']);

        $book = CentralItem::create([
            'title' => 'Obra Atendente',
            'item_type' => 'book',
            'metadata' => ['title' => 'Obra Atendente'],
        ]);
        \App\Models\LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        $this->actingAs($attendant)->post(route('catalog.reviews.store', $book->id), [
            'rating' => 3,
            'comment' => 'Comentário de atendente.',
        ])->assertRedirect();

        $this->assertDatabaseHas('book_reviews', [
            'user_id' => $attendant->id,
            'central_item_id' => $book->id,
            'rating' => 3,
            'comment' => 'Comentário de atendente.',
        ]);
    }

    public function test_library_manager_can_delete_own_comment_and_resubmit_without_unique_error(): void
    {
        $library = \App\Models\Library::create(['name' => 'Lib Delete', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'manager']);
        $manager->libraries()->attach($library->id, ['role' => 'manager']);

        $book = CentralItem::create([
            'title' => 'Obra Reavaliada',
            'item_type' => 'book',
            'metadata' => ['title' => 'Obra Reavaliada'],
        ]);
        \App\Models\LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'available',
        ]);

        $this->actingAs($manager)->post(route('catalog.reviews.store', $book->id), [
            'rating' => 3,
            'comment' => 'Primeiro comentário.',
        ])->assertRedirect();

        $review = BookReview::where('user_id', $manager->id)->where('central_item_id', $book->id)->firstOrFail();

        $this->actingAs($manager)->delete(route('catalog.reviews.destroy', $review->id))
            ->assertRedirect();
        $this->assertSoftDeleted('book_reviews', ['id' => $review->id]);

        // Re-submitting restores soft-deleted review without unique constraint error
        $this->actingAs($manager)->post(route('catalog.reviews.store', $book->id), [
            'rating' => 5,
            'comment' => 'Novo comentário após exclusão.',
        ])->assertRedirect();

        $this->assertDatabaseHas('book_reviews', [
            'id' => $review->id,
            'deleted_at' => null,
            'rating' => 5,
            'comment' => 'Novo comentário após exclusão.',
        ]);
    }
}
