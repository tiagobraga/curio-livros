<?php

namespace App\Http\Controllers;

use App\Models\BookReview;
use App\Models\CentralItem;
use App\Models\Library;
use App\Models\Loan;
use App\Models\User;
use App\Models\UserReading;
use App\Services\BookCatalogService;
use App\Support\ShareHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReadingController extends Controller
{
    public function __construct(
        protected BookCatalogService $bookCatalogService
    ) {}

    public function create(Request $request)
    {
        $user = Auth::user();
        $allowedStatuses = [
            UserReading::STATUS_READ,
            UserReading::STATUS_READING,
            UserReading::STATUS_WANT_TO_READ,
        ];
        $allowedSources = array_keys(UserReading::sourceLabels());

        $statusDefault = in_array($request->query('status'), $allowedStatuses, true)
            ? $request->query('status')
            : UserReading::STATUS_READ;

        $sourceDefault = in_array($request->query('source'), $allowedSources, true)
            ? $request->query('source')
            : UserReading::SOURCE_BORROWED;

        $canAddToShelf = $user->isAttendant() || $user->isCurator();
        $sourceLabels = UserReading::sourceLabels();

        return view('readings.create', compact(
            'statusDefault',
            'sourceDefault',
            'canAddToShelf',
            'sourceLabels'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'central_item_id' => 'nullable|integer|exists:central_items,id',
            'title' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'isbn' => 'nullable|string|max:30',
            'publication_year' => 'nullable|string|max:4',
            'pages' => 'nullable|integer|min:1|max:99999',
            'cover_url' => ['nullable', 'string', 'max:2048', $this->bookCatalogService->safeCoverUrlRule()],
            'cover_file' => 'nullable|image|max:12288',
            'description' => 'nullable|string',
            'subjects' => 'nullable|string',
            'status' => 'required|string|in:want_to_read,reading,read',
            'source' => 'nullable|string|in:borrowed,external_library,digital,own,other',
            'source_note' => 'nullable|string|max:140',
            'finished_at' => 'nullable|date',
            'rating' => 'nullable|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $coverUrl = $this->bookCatalogService->handleCoverUpload($request, $validated['cover_url'] ?? null);
        $selectedId = !empty($validated['central_item_id']) ? (int) $validated['central_item_id'] : null;

        // Reading-only flow NEVER creates LocalCopy and never clutters curator queue on reuse
        $result = $this->bookCatalogService->findOrCreateCentralItem(
            $validated,
            $coverUrl,
            $user,
            $selectedId,
            false
        );
        $centralItem = $result['item'];

        $status = $validated['status'];
        $finishedAt = null;
        if ($status === UserReading::STATUS_READ) {
            $finishedAt = !empty($validated['finished_at'])
                ? $validated['finished_at']
                : now()->toDateString();
        }

        UserReading::updateOrCreate(
            [
                'user_id' => $user->id,
                'central_item_id' => $centralItem->id,
            ],
            [
                'status' => $status,
                'source' => $validated['source'] ?? UserReading::SOURCE_BORROWED,
                'source_note' => isset($validated['source_note']) && trim($validated['source_note']) !== ''
                    ? trim($validated['source_note'])
                    : null,
                'finished_at' => $finishedAt,
            ]
        );

        $sanitizedComment = $this->bookCatalogService->sanitizeReviewComment($validated['comment'] ?? null);
        if (!empty($validated['rating']) || $sanitizedComment !== null) {
            $this->bookCatalogService->upsertBookReview(
                $user,
                $centralItem->id,
                (int) ($validated['rating'] ?? 5),
                $sanitizedComment
            );
        }

        $msg = __('Leitura registrada em "Minhas Leituras" (sem adicionar à estante física).');

        if ($request->boolean('save_and_next')) {
            return redirect()
                ->route('readings.create')
                ->with('success', $msg)
                ->with('last_reading_book_id', $centralItem->id)
                ->with('last_reading_book_title', $centralItem->title);
        }

        return redirect()->route('readings.index')->with('success', $msg);
    }
    public function index()
    {
        $user = Auth::user();

        $readings = UserReading::with('centralItem')
            ->where('user_id', $user->id)
            ->orderByDesc('updated_at')
            ->get()
            ->filter(fn ($r) => $r->centralItem !== null)
            ->values();

        $groupedReadings = [
            UserReading::STATUS_READING => $readings->where('status', UserReading::STATUS_READING)->values(),
            UserReading::STATUS_WANT_TO_READ => $readings->where('status', UserReading::STATUS_WANT_TO_READ)->values(),
            UserReading::STATUS_READ => $readings->where('status', UserReading::STATUS_READ)->values(),
        ];

        $userReviews = BookReview::where('user_id', $user->id)
            ->get()
            ->keyBy('central_item_id');

        $loansCount = Loan::where('user_id', $user->id)->count();

        $publicShareUrl = $user->is_public_readings && $user->reading_share_code
            ? route('readings.public', $user->reading_share_code)
            : null;

        $shareText = __('Confira as leituras de :name no Biblió!', ['name' => $user->name]);
        $shareLinks = $publicShareUrl
            ? ShareHelper::buildShareUrls($publicShareUrl, $shareText, __('Leituras de :name', ['name' => $user->name]))
            : [];

        return view('readings.index', compact(
            'user',
            'readings',
            'groupedReadings',
            'userReviews',
            'loansCount',
            'publicShareUrl',
            'shareText',
            'shareLinks'
        ));
    }

    public function upsertStatus(Request $request, $id)
    {
        $user = Auth::user();
        $item = CentralItem::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|string|in:want_to_read,reading,read,none',
            'source' => 'nullable|string|in:borrowed,external_library,digital,own,other',
            'source_note' => 'nullable|string|max:140',
        ]);

        $status = $validated['status'];

        if ($status === 'none') {
            UserReading::where('user_id', $user->id)
                ->where('central_item_id', $item->id)
                ->delete();

            if ($request->wantsJson()) {
                return response()->json(['status' => null, 'message' => __('Removido da sua estante de leituras.')]);
            }

            return redirect()->back()->with('success', __('Removido da sua estante de leituras.'));
        }

        $existing = UserReading::where('user_id', $user->id)
            ->where('central_item_id', $item->id)
            ->first();

        $payload = [
            'status' => $status,
            'finished_at' => $status === UserReading::STATUS_READ ? ($existing?->finished_at ?? now()->toDateString()) : null,
        ];
        if (array_key_exists('source', $validated)) {
            $payload['source'] = $validated['source'];
        }
        if (array_key_exists('source_note', $validated)) {
            $trimmedNote = trim((string) ($validated['source_note'] ?? ''));
            $payload['source_note'] = $trimmedNote !== '' ? $trimmedNote : null;
        }

        $reading = UserReading::updateOrCreate(
            [
                'user_id' => $user->id,
                'central_item_id' => $item->id,
            ],
            $payload
        );

        $labels = [
            UserReading::STATUS_WANT_TO_READ => __('Adicionado à lista "Quero ler".'),
            UserReading::STATUS_READING => __('Marcado como "Lendo agora".'),
            UserReading::STATUS_READ => __('Marcado como "Já li".'),
        ];

        if ($request->wantsJson()) {
            return response()->json(['status' => $reading->status, 'message' => $labels[$status]]);
        }

        return redirect()->back()->with('success', $labels[$status]);
    }

    public function updateSettings(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'is_public_readings' => 'nullable|boolean',
            'reading_bio' => 'nullable|string|max:255',
            'reading_share_code' => [
                'nullable',
                'string',
                'min:3',
                'max:16',
                'regex:/^[A-Za-z0-9_-]+$/',
                function ($attribute, $value, $fail) use ($user) {
                    if (ShareHelper::isReservedCode($value)) {
                        $fail(__('Este código de compartilhamento é reservado pelo sistema.'));
                        return;
                    }
                    $exists = User::whereRaw('LOWER(reading_share_code) = ?', [strtolower($value)])
                        ->where('id', '!=', $user->id)
                        ->exists();
                    if ($exists) {
                        $fail(__('Este endereço de estante já está sendo utilizado por outro leitor.'));
                    }
                },
            ],
        ]);

        $isPublic = $request->boolean('is_public_readings');
        $shareCode = !empty($validated['reading_share_code'])
            ? strtolower(trim($validated['reading_share_code']))
            : $user->reading_share_code;

        if ($isPublic && empty($shareCode)) {
            $shareCode = User::generateUniqueReadingShareCode();
        }

        $user->update([
            'is_public_readings' => $isPublic,
            'reading_bio' => isset($validated['reading_bio']) ? trim($validated['reading_bio']) ?: null : null,
            'reading_share_code' => $shareCode ?: null,
        ]);

        return redirect()->route('readings.index')->with('success', __('Configurações da estante de leituras atualizadas!'));
    }

    public function publicShelf(string $code)
    {
        $owner = User::whereRaw('LOWER(reading_share_code) = ?', [strtolower($code)])
            ->where('is_public_readings', true)
            ->firstOrFail();

        $readings = UserReading::with('centralItem')
            ->where('user_id', $owner->id)
            ->orderByDesc('updated_at')
            ->get()
            ->filter(fn ($r) => $r->centralItem !== null)
            ->values();

        $readingNow = $readings->where('status', UserReading::STATUS_READING)->values();
        $readBooks = $readings->where('status', UserReading::STATUS_READ)->values();
        $wantToRead = $readings->where('status', UserReading::STATUS_WANT_TO_READ)->values();

        $reviews = BookReview::where('user_id', $owner->id)
            ->get()
            ->keyBy('central_item_id');

        $managedIds = $owner->getOwnedOrManagedLibraryIds();
        $publicLibraries = !empty($managedIds)
            ? Library::whereIn('id', $managedIds)
                ->where('is_public_page', true)
                ->where('is_active', true)
                ->get()
            : collect();

        $shortUrl = route('readings.public', $owner->reading_share_code);
        $pageTitle = __('Leituras de :name', ['name' => $owner->name]);
        $ogDescription = $owner->reading_bio
            ? trim($owner->reading_bio)
            : __('Confira os livros lidos, em andamento e recomendações de :name no Biblió.', ['name' => $owner->name]);

        $firstCover = $readingNow->first()?->centralItem?->metadata['cover_url']
            ?? $readBooks->first()?->centralItem?->metadata['cover_url']
            ?? null;
        $ogImageMeta = ShareHelper::resolveOgImage($firstCover);
        $shareText = $pageTitle . ' — Biblió';
        $shareLinks = ShareHelper::buildShareUrls($shortUrl, $shareText, $pageTitle);

        return view('readings.public', compact(
            'owner',
            'readingNow',
            'readBooks',
            'wantToRead',
            'reviews',
            'publicLibraries',
            'shortUrl',
            'pageTitle',
            'ogDescription',
            'ogImageMeta',
            'shareText',
            'shareLinks'
        ));
    }
}
