<?php

namespace App\Http\Controllers;

use App\Models\CentralItem;
use App\Models\ReadingClub;
use App\Models\ReadingClubPost;
use App\Models\UserNotification;
use App\Services\BookCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReadingClubController extends Controller
{
    public function __construct(
        protected BookCatalogService $bookCatalogService
    ) {}

    public function index()
    {
        $user = Auth::user();

        $myClubs = $user->readingClubs()
            ->with(['owner', 'currentBook'])
            ->withCount('members')
            ->orderBy('name')
            ->get();

        $myClubIds = $myClubs->pluck('id')->all();

        $publicClubs = ReadingClub::with(['owner', 'currentBook'])
            ->withCount('members')
            ->where('visibility', 'public')
            ->when(!empty($myClubIds), fn ($q) => $q->whereNotIn('id', $myClubIds))
            ->orderByDesc('members_count')
            ->take(20)
            ->get();

        return view('clubs.index', compact('myClubs', 'publicClubs'));
    }

    public function create()
    {
        $books = CentralItem::orderBy('title')->limit(100)->get(['id', 'title', 'metadata']);

        return view('clubs.create', compact('books'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'visibility' => 'required|in:public,private',
            'current_book_id' => 'nullable|integer|exists:central_items,id',
            'current_book_deadline' => 'nullable|date',
        ]);

        $club = ReadingClub::create([
            'name' => trim($validated['name']),
            'slug' => ReadingClub::generateUniqueSlug($validated['name']),
            'description' => isset($validated['description']) && trim($validated['description']) !== '' ? trim($validated['description']) : null,
            'owner_id' => $user->id,
            'visibility' => $validated['visibility'],
            'current_book_id' => $validated['current_book_id'] ?? null,
            'current_book_deadline' => $validated['current_book_deadline'] ?? null,
            'invite_code' => ReadingClub::generateUniqueInviteCode(),
        ]);

        $club->members()->attach($user->id, ['role' => 'owner']);

        return redirect()->route('clubs.show', $club->slug)->with('success', __('Clube de leitura criado com sucesso!'));
    }

    public function show(Request $request, string $slug)
    {
        $user = Auth::user();
        $club = ReadingClub::with(['owner', 'currentBook', 'members'])
            ->where('slug', $slug)
            ->firstOrFail();

        $isMember = $club->isMember($user);
        $isManager = $club->isManager($user);
        $inviteParam = strtoupper(trim((string) $request->query('invite', '')));
        $hasValidInvite = $inviteParam !== '' && hash_equals(strtoupper($club->invite_code), $inviteParam);

        $canAccess = $club->visibility === 'public' || $isMember || $hasValidInvite;

        $posts = $canAccess
            ? $club->posts()->with(['user', 'centralItem'])->paginate(20)
            : collect();

        $books = $isManager ? CentralItem::orderBy('title')->limit(100)->get(['id', 'title']) : collect();
        $inviteUrl = route('clubs.show', ['slug' => $club->slug, 'invite' => $club->invite_code]);

        return view('clubs.show', compact(
            'club',
            'isMember',
            'isManager',
            'canAccess',
            'hasValidInvite',
            'inviteParam',
            'inviteUrl',
            'posts',
            'books'
        ));
    }

    public function join(Request $request, string $slug)
    {
        $user = Auth::user();
        $club = ReadingClub::where('slug', $slug)->firstOrFail();

        if ($club->visibility === 'private' && !$club->isMember($user)) {
            $invite = strtoupper(trim((string) $request->input('invite', '')));
            if ($invite === '' || !hash_equals(strtoupper($club->invite_code), $invite)) {
                return redirect()->route('clubs.show', $club->slug)->with('error', __('Este clube é privado. Peça o link de convite ao organizador.'));
            }
        }

        $club->members()->syncWithoutDetaching([$user->id => ['role' => 'member']]);

        UserNotification::notify(
            $club->owner_id,
            $user->id,
            'club_join',
            __(':name entrou no clube ":club"', ['name' => $user->name, 'club' => $club->name]),
            null,
            route('clubs.show', $club->slug)
        );

        return redirect()->route('clubs.show', $club->slug)->with('success', __('Você entrou no clube!'));
    }

    public function leave(string $slug)
    {
        $user = Auth::user();
        $club = ReadingClub::where('slug', $slug)->firstOrFail();

        if ((int) $club->owner_id === (int) $user->id) {
            return redirect()->back()->with('error', __('Quem criou o clube não pode sair sem transferir ou encerrar o grupo.'));
        }

        $club->members()->detach($user->id);

        return redirect()->route('clubs.index')->with('success', __('Você saiu do clube.'));
    }

    public function updateBook(Request $request, string $slug)
    {
        $user = Auth::user();
        $club = ReadingClub::where('slug', $slug)->firstOrFail();

        if (!$club->isManager($user)) {
            abort(403, __('Apenas organizadores podem definir o livro do mês.'));
        }

        $validated = $request->validate([
            'current_book_id' => 'nullable|integer|exists:central_items,id',
            'current_book_deadline' => 'nullable|date',
        ]);

        $club->update([
            'current_book_id' => $validated['current_book_id'] ?? null,
            'current_book_deadline' => $validated['current_book_deadline'] ?? null,
        ]);

        return redirect()->route('clubs.show', $club->slug)->with('success', __('Leitura atual do clube atualizada!'));
    }

    public function storePost(Request $request, string $slug)
    {
        $user = Auth::user();
        $club = ReadingClub::where('slug', $slug)->firstOrFail();

        if (!$club->isMember($user)) {
            abort(403, __('Entre no clube para participar da conversa.'));
        }

        $validated = $request->validate([
            'body' => 'required|string|max:2000',
            'central_item_id' => 'nullable|integer|exists:central_items,id',
            'is_spoiler' => 'nullable|boolean',
        ]);

        $sanitized = $this->bookCatalogService->sanitizeReviewComment($validated['body']);
        if ($sanitized === null) {
            return redirect()->back()->with('error', __('Escreva uma mensagem válida.'));
        }

        ReadingClubPost::create([
            'reading_club_id' => $club->id,
            'user_id' => $user->id,
            'central_item_id' => $validated['central_item_id'] ?? $club->current_book_id,
            'body' => $sanitized,
            'is_spoiler' => $request->boolean('is_spoiler'),
        ]);

        return redirect()->route('clubs.show', $club->slug)->with('success', __('Mensagem publicada no clube!'));
    }

    public function destroyPost(string $slug, ReadingClubPost $post)
    {
        $user = Auth::user();
        $club = ReadingClub::where('slug', $slug)->firstOrFail();

        if ((int) $post->reading_club_id !== (int) $club->id) {
            abort(404);
        }

        if ((int) $post->user_id !== (int) $user->id && !$club->isManager($user)) {
            abort(403, __('Acesso negado.'));
        }

        $post->delete();

        return redirect()->route('clubs.show', $club->slug)->with('success', __('Mensagem removida.'));
    }
}
