<?php

namespace Tests\Feature;

use App\Models\BookReview;
use App\Models\BorrowRequest;
use App\Models\CentralItem;
use App\Models\Library;
use App\Models\Loan;
use App\Models\LocalCopy;
use App\Models\ReadingClub;
use App\Models\ReadingClubPost;
use App\Models\ReviewComment;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserReading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReaderNetworkTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Ana Leitora',
            'email' => 'ana.' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'profile_visibility' => 'public',
        ], $overrides));
    }

    private function makeBook(string $title = 'Dom Casmurro', string $author = 'Machado de Assis'): CentralItem
    {
        return CentralItem::create([
            'title' => $title,
            'item_type' => 'book',
            'share_code' => CentralItem::generateUniqueShareCode(),
            'metadata' => [
                'title' => $title,
                'author' => $author,
            ],
        ]);
    }

    private function makeLibraryWithOwner(User $owner, bool $isPublic = true): Library
    {
        $library = Library::create([
            'name' => 'Estante de ' . $owner->name,
            'owner_id' => $owner->id,
            'is_active' => true,
            'is_public_page' => $isPublic,
            'share_code' => Library::generateUniqueShareCode(),
        ]);

        $owner->libraries()->attach($library->id, ['role' => 'manager']);
        $owner->update(['role' => 'manager']);

        return $library;
    }

    public function test_public_profile_visibility_and_source_note_privacy(): void
    {
        $owner = $this->makeUser(['name' => 'Beatriz', 'username' => 'beatriz.livros', 'profile_visibility' => 'public']);
        $viewer = $this->makeUser(['name' => 'Carlos', 'username' => 'carlos.leitor']);
        $book = $this->makeBook('Grande Sertão: Veredas');

        UserReading::create([
            'user_id' => $owner->id,
            'central_item_id' => $book->id,
            'status' => UserReading::STATUS_READ,
            'source' => UserReading::SOURCE_BORROWED,
            'source_note' => 'Emprestado da tia Marta em março',
        ]);

        // Guest sees public profile & book, NEVER source_note
        $this->get('/@beatriz.livros')
            ->assertOk()
            ->assertSee('Beatriz')
            ->assertSee('Grande Sertão: Veredas')
            ->assertDontSee('Emprestado da tia Marta em março');

        // Other authenticated user sees public profile & book, NEVER source_note
        $this->actingAs($viewer)
            ->get('/@beatriz.livros')
            ->assertOk()
            ->assertSee('Grande Sertão: Veredas')
            ->assertDontSee('Emprestado da tia Marta em março');

        // Owner sees own source_note
        $this->actingAs($owner)
            ->get('/@beatriz.livros')
            ->assertOk()
            ->assertSee('Emprestado da tia Marta em março');

        // Followers-only profile hides readings from non-followers
        $owner->update(['profile_visibility' => 'followers']);
        $this->actingAs($viewer)
            ->get('/@beatriz.livros')
            ->assertOk()
            ->assertSee(__('Este perfil é visível apenas para seguidores'))
            ->assertDontSee('Grande Sertão: Veredas');

        // After following, viewer can see readings (still without source_note)
        $viewer->following()->attach($owner->id);
        $this->actingAs($viewer)
            ->get('/@beatriz.livros')
            ->assertOk()
            ->assertSee('Grande Sertão: Veredas')
            ->assertDontSee('Emprestado da tia Marta em março');

        // Private profile hides content even from followers
        $owner->update(['profile_visibility' => 'private']);
        $this->actingAs($viewer)
            ->get('/@beatriz.livros')
            ->assertOk()
            ->assertSee(__('Este perfil é privado'))
            ->assertDontSee('Grande Sertão: Veredas');
    }

    public function test_follow_toggle_blocks_self_follow_and_creates_notification(): void
    {
        $alice = $this->makeUser(['name' => 'Alice', 'username' => 'alice.reads']);
        $bob = $this->makeUser(['name' => 'Bob', 'username' => 'bob.reads']);

        // Self-follow blocked
        $this->actingAs($alice)
            ->post(route('follow.toggle', $alice->id))
            ->assertRedirect();
        $this->assertFalse($alice->isFollowing($alice));

        // Follow Bob
        $this->actingAs($alice)
            ->post(route('follow.toggle', $bob->id))
            ->assertRedirect();

        $this->assertTrue($alice->isFollowing($bob));
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $bob->id,
            'actor_id' => $alice->id,
            'type' => 'new_follower',
        ]);

        // Notifications inbox renders for Bob and mark-all-read works
        $this->actingAs($bob)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Alice');
        $this->actingAs($bob)
            ->post(route('notifications.read_all'))
            ->assertRedirect();
        $this->assertSame(0, $bob->unreadNotificationsCount());

        // Followers & Following lists render
        $this->actingAs($alice)
            ->get(route('profile.followers', $bob->username))
            ->assertOk()
            ->assertSee('Alice');

        $this->actingAs($alice)
            ->get(route('profile.following', $alice->username))
            ->assertOk()
            ->assertSee('Bob');

        // Unfollow Bob
        $this->actingAs($alice)
            ->post(route('follow.toggle', $bob->id))
            ->assertRedirect();
        $this->assertFalse($alice->isFollowing($bob));
    }

    public function test_feed_and_explore_exclude_quick_readers_and_private_notes(): void
    {
        $alice = $this->makeUser(['name' => 'Alice', 'username' => 'alice.feed']);
        $bob = $this->makeUser(['name' => 'Bob', 'username' => 'bob.feed']);
        $quickReader = User::create([
            'name' => 'Fulano Balcão',
            'email' => 'quick123@local.biblio.invalid',
            'password' => Hash::make('secret123'),
            'role' => 'user',
        ]);
        $book = $this->makeBook('Capitães da Areia', 'Jorge Amado');

        UserReading::create([
            'user_id' => $bob->id,
            'central_item_id' => $book->id,
            'status' => UserReading::STATUS_READING,
            'source' => UserReading::SOURCE_BORROWED,
            'source_note' => 'Nota secreta do Bob',
        ]);

        UserReading::create([
            'user_id' => $quickReader->id,
            'central_item_id' => $book->id,
            'status' => UserReading::STATUS_READ,
            'source' => UserReading::SOURCE_OWN,
        ]);

        // Community feed shows Bob, excludes quickReader & source_note
        $this->actingAs($alice)
            ->get(route('feed.index', ['scope' => 'community']))
            ->assertOk()
            ->assertSee('Capitães da Areia')
            ->assertSee('Bob')
            ->assertDontSee('Fulano Balcão')
            ->assertDontSee('Nota secreta do Bob');

        // Following feed shows empty until Alice follows Bob
        $this->actingAs($alice)
            ->get(route('feed.index', ['scope' => 'following']))
            ->assertOk()
            ->assertSee(__('Comece seguindo outros leitores'));

        $alice->following()->attach($bob->id);
        $this->actingAs($alice)
            ->get(route('feed.index', ['scope' => 'following']))
            ->assertOk()
            ->assertSee('Capitães da Areia')
            ->assertDontSee('Nota secreta do Bob');

        // Explore search excludes quick readers
        $this->actingAs($alice)
            ->get(route('explore.index', ['q' => 'Fulano']))
            ->assertOk()
            ->assertDontSee('Fulano Balcão');

        $this->actingAs($alice)
            ->get(route('explore.index', ['q' => 'bob.feed']))
            ->assertOk()
            ->assertSee('Bob');
    }

    public function test_review_likes_and_comments_flow_and_notifications(): void
    {
        $author = $this->makeUser(['name' => 'Clara', 'username' => 'clara.resenha']);
        $reader = $this->makeUser(['name' => 'Diego', 'username' => 'diego.leitor']);
        $stranger = $this->makeUser(['name' => 'Eva', 'username' => 'eva.leitora']);
        $book = $this->makeBook('A Hora da Estrela', 'Clarice Lispector');

        $review = BookReview::create([
            'central_item_id' => $book->id,
            'user_id' => $author->id,
            'rating' => 5,
            'comment' => 'Obra-prima inesquecível.',
        ]);

        // Like toggle on
        $this->actingAs($reader)
            ->postJson(route('reviews.like', $review->id))
            ->assertOk()
            ->assertJson(['liked' => true, 'likes_count' => 1]);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $author->id,
            'actor_id' => $reader->id,
            'type' => 'review_like',
        ]);

        // Like toggle off
        $this->actingAs($reader)
            ->postJson(route('reviews.like', $review->id))
            ->assertOk()
            ->assertJson(['liked' => false, 'likes_count' => 0]);

        // Comment create
        $this->actingAs($reader)
            ->post(route('reviews.comments.store', $review->id), ['body' => 'Concordo totalmente!'])
            ->assertRedirect();

        $comment = ReviewComment::firstOrFail();
        $this->assertSame('Concordo totalmente!', $comment->body);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $author->id,
            'actor_id' => $reader->id,
            'type' => 'review_comment',
        ]);

        // Stranger cannot delete comment
        $this->actingAs($stranger)
            ->delete(route('reviews.comments.destroy', $comment->id))
            ->assertForbidden();

        // Review owner can delete comment (soft-deleted)
        $this->actingAs($author)
            ->delete(route('reviews.comments.destroy', $comment->id))
            ->assertRedirect();
        $this->assertSoftDeleted('review_comments', ['id' => $comment->id]);

        // Book detail page renders network UI cleanly
        $this->actingAs($reader)
            ->get(route('catalog.show', $book->id))
            ->assertOk()
            ->assertSee(__('Comentários e Críticas'));
    }

    public function test_borrow_request_approve_reject_and_cancel_flows(): void
    {
        $owner = $this->makeUser(['name' => 'Helena', 'username' => 'helena.dona']);
        $requester = $this->makeUser(['name' => 'Igor', 'username' => 'igor.amigo']);
        $library = $this->makeLibraryWithOwner($owner, true);
        $book = $this->makeBook('Vidas Secas', 'Graciliano Ramos');

        $copy = LocalCopy::create([
            'central_item_id' => $book->id,
            'library_id' => $library->id,
            'status' => 'available',
            'quantity' => 1,
        ]);

        // Request to borrow
        $this->actingAs($requester)
            ->post(route('borrow_requests.store'), [
                'local_copy_id' => $copy->id,
                'message' => 'Posso buscar no sábado?',
            ])
            ->assertRedirect();

        $req = BorrowRequest::firstOrFail();
        $this->assertSame('pending', $req->status);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $owner->id,
            'actor_id' => $requester->id,
            'type' => 'borrow_request',
        ]);

        // Approve atomically creates Loan, links reader, marks copy borrowed
        $dueDate = now()->addDays(10)->toDateString();
        $this->actingAs($owner)
            ->post(route('borrow_requests.approve', $req->id), [
                'due_date' => $dueDate,
                'response_note' => 'Combinado!',
            ])
            ->assertRedirect(route('borrow_requests.index'));

        $req->refresh();
        $copy->refresh();

        $this->assertSame('approved', $req->status);
        $this->assertNotNull($req->loan_id);
        $this->assertSame('borrowed', $copy->status);
        $this->assertTrue($requester->libraries()->where('libraries.id', $library->id)->exists());
        $this->assertDatabaseHas('loans', [
            'id' => $req->loan_id,
            'local_copy_id' => $copy->id,
            'user_id' => $requester->id,
            'attendant_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $requester->id,
            'type' => 'borrow_approved',
        ]);

        // Second copy for reject and cancel tests
        $book2 = $this->makeBook('Memórias Póstumas de Brás Cubas');
        $copy2 = LocalCopy::create([
            'central_item_id' => $book2->id,
            'library_id' => $library->id,
            'status' => 'available',
            'quantity' => 1,
        ]);

        $this->actingAs($requester)->post(route('borrow_requests.store'), ['local_copy_id' => $copy2->id]);
        $req2 = BorrowRequest::where('local_copy_id', $copy2->id)->firstOrFail();

        $this->actingAs($requester)->post(route('borrow_requests.cancel', $req2->id))->assertRedirect();
        $this->assertSame('cancelled', $req2->fresh()->status);

        $this->actingAs($requester)->post(route('borrow_requests.store'), ['local_copy_id' => $copy2->id]);
        $req3 = BorrowRequest::where('local_copy_id', $copy2->id)->where('status', 'pending')->firstOrFail();

        $this->actingAs($owner)->post(route('borrow_requests.reject', $req3->id), ['response_note' => 'Estou usando agora.'])->assertRedirect();
        $this->assertSame('rejected', $req3->fresh()->status);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $requester->id,
            'type' => 'borrow_rejected',
        ]);
    }

    public function test_reading_clubs_public_private_invite_and_spoilers(): void
    {
        $owner = $this->makeUser(['name' => 'Julia', 'username' => 'julia.clube']);
        $member = $this->makeUser(['name' => 'Lucas', 'username' => 'lucas.clube']);
        $book = $this->makeBook('Quincas Borba');

        // Create private club
        $this->actingAs($owner)->post(route('clubs.store'), [
            'name' => 'Clube Secreto',
            'description' => 'Grupo fechado de amigos.',
            'visibility' => 'private',
            'current_book_id' => $book->id,
        ])->assertRedirect();

        $club = ReadingClub::firstOrFail();
        $this->assertSame('private', $club->visibility);

        // Non-member blocked without invite code
        $this->actingAs($member)
            ->get(route('clubs.show', $club->slug))
            ->assertOk()
            ->assertSee(__('Este clube é privado. Digite o código de convite recebido para visualizar e entrar.'));

        $this->actingAs($member)
            ->post(route('clubs.join', $club->slug), ['invite' => 'WRONG'])
            ->assertRedirect();
        $this->assertFalse($club->isMember($member));

        // Join with valid invite code
        $this->actingAs($member)
            ->post(route('clubs.join', $club->slug), ['invite' => $club->invite_code])
            ->assertRedirect(route('clubs.show', $club->slug));
        $this->assertTrue($club->isMember($member));

        // Post spoiler message
        $this->actingAs($member)
            ->post(route('clubs.posts.store', $club->slug), [
                'body' => 'Ao vencedor, as batatas!',
                'is_spoiler' => 1,
            ])
            ->assertRedirect(route('clubs.show', $club->slug));

        $post = ReadingClubPost::firstOrFail();
        $this->assertTrue((bool) $post->is_spoiler);

        $this->actingAs($owner)
            ->get(route('clubs.show', $club->slug))
            ->assertOk()
            ->assertSee(__('Contém spoiler — tocar para revelar'))
            ->assertSee('Ao vencedor, as batatas!');

        // Owner/manager can remove member's post (soft-deleted)
        $this->actingAs($owner)
            ->delete(route('clubs.posts.destroy', ['slug' => $club->slug, 'post' => $post->id]))
            ->assertRedirect();
        $this->assertSoftDeleted('reading_club_posts', ['id' => $post->id]);
    }

    public function test_rest_api_v1_token_lifecycle_and_endpoints(): void
    {
        $user = $this->makeUser(['name' => 'Marina', 'username' => 'marina.api', 'email' => 'marina@example.com']);
        $friend = $this->makeUser(['name' => 'Nico', 'username' => 'nico.api']);
        $user->following()->attach($friend->id);

        $book = $this->makeBook('O Cortiço', 'Aluísio Azevedo');
        UserReading::create([
            'user_id' => $friend->id,
            'central_item_id' => $book->id,
            'status' => UserReading::STATUS_READ,
            'source' => UserReading::SOURCE_BORROWED,
            'source_note' => 'Privado do Nico',
        ]);

        // Unauthenticated call returns 401
        $this->getJson('/api/v1/me')->assertUnauthorized();

        // Login returns plain token
        $loginRes = $this->postJson('/api/v1/auth/login', [
            'email' => 'marina@example.com',
            'password' => 'password123',
            'device_name' => 'Test Phone',
        ])->assertOk()->assertJsonStructure(['token', 'user']);

        $token = $loginRes->json('token');
        $headers = ['Authorization' => 'Bearer ' . $token];

        // /me
        $this->getJson('/api/v1/me', $headers)
            ->assertOk()
            ->assertJsonPath('user.username', 'marina.api')
            ->assertJsonPath('stats.following_count', 1);

        // /feed never exposes source_note
        $feedRes = $this->getJson('/api/v1/feed?scope=following', $headers)->assertOk();
        $feedRes->assertJsonFragment(['title' => 'O Cortiço']);
        $this->assertStringNotContainsString('Privado do Nico', $feedRes->getContent());

        // POST /readings
        $this->postJson('/api/v1/readings', [
            'title' => 'Iracema',
            'author' => 'José de Alencar',
            'status' => 'read',
            'source' => 'digital',
            'rating' => 4,
            'comment' => 'Clássico envolvente.',
        ], $headers)->assertCreated()->assertJsonPath('status', 'read');

        // /clubs & /notifications
        $this->getJson('/api/v1/clubs', $headers)->assertOk()->assertJsonStructure(['data']);
        $this->getJson('/api/v1/notifications', $headers)->assertOk()->assertJsonStructure(['unread_count', 'data']);

        // Logout revokes token
        $this->postJson('/api/v1/auth/logout', [], $headers)->assertOk();
        $this->getJson('/api/v1/me', $headers)->assertUnauthorized();
    }

    public function test_profile_social_update_rejects_reserved_username(): void
    {
        $user = $this->makeUser(['name' => 'Paulo', 'username' => 'paulo.ok']);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Paulo',
                'email' => $user->email,
                'username' => 'feed',
            ])
            ->assertSessionHasErrors('username');

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Paulo Silva',
                'email' => $user->email,
                'username' => 'paulo.leitor',
                'reading_bio' => 'Leitor voraz de história.',
                'profile_visibility' => 'followers',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('paulo.leitor', $user->username);
        $this->assertSame('Leitor voraz de história.', $user->reading_bio);
        $this->assertSame('followers', $user->profile_visibility);

        // Updated dashboard & profile pages render without Blade errors
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee(__('Na sua rede'));
        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee(__('Perfil Social na Rede de Leitores'));
    }
}
