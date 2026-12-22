<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CentralItem;
use App\Models\LocalCopy;
use App\Models\Library;
use App\Services\IsbnLookupService;
use App\Services\CallNumberService;
use App\Support\IsbnHelper;
use App\Support\ShareHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    protected IsbnLookupService $isbnLookupService;

    public function __construct(IsbnLookupService $isbnLookupService)
    {
        $this->isbnLookupService = $isbnLookupService;
    }

    /**
     * Display a listing of cataloged items.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $search = $request->input('search');
        $libraryFilter = $request->input('library_id');
        $authorFilter = $request->input('author');
        $subjectFilter = $request->input('subject');
        $periodFilter = $request->input('period');
        $availableFilter = $request->boolean('available');
        
        $sort = $request->input('sort', 'title');
        $direction = $request->input('direction', 'asc');
        if (!in_array($direction, ['asc', 'desc'])) {
            $direction = 'asc';
        }

        $defaultLayout = Auth::user()->isLibraryUser() ? 'list' : 'card';
        $layout = $request->input('layout', $defaultLayout);
        if (!in_array($layout, ['card', 'list'])) {
            $layout = $defaultLayout;
        }

        // Central Items query
        $query = CentralItem::query();

        if ($user->isAdmin() || $user->isCurator()) {
            $libraries = Library::where('is_active', true)->orderBy('name', 'asc')->get();
        } else {
            $libraries = $user->libraries()->where('is_active', true)->orderBy('name', 'asc')->get();
        }

        // Fetch unique subjects/genres for filter (PostgreSQL jsonb with SQLite fallback)
        $isPgsql = DB::getDriverName() === 'pgsql';
        $uniqueSubjects = [];
        if ($isPgsql) {
            try {
                $uniqueSubjects = DB::table('central_items')
                    ->select(DB::raw("distinct jsonb_array_elements_text(metadata->'subjects') as subject"))
                    ->whereNotNull('metadata->subjects')
                    ->whereNull('deleted_at')
                    ->orderBy('subject')
                    ->pluck('subject')
                    ->toArray();
            } catch (\Exception $e) {
                $uniqueSubjects = [];
            }
        } else {
            $subjectsBag = [];
            foreach (CentralItem::whereNotNull('metadata')->pluck('metadata') as $meta) {
                $subjects = is_array($meta['subjects'] ?? null) ? $meta['subjects'] : [];
                foreach ($subjects as $subject) {
                    $subject = trim((string) $subject);
                    if ($subject !== '') {
                        $subjectsBag[$subject] = true;
                    }
                }
            }
            $uniqueSubjects = array_keys($subjectsBag);
            sort($uniqueSubjects, SORT_NATURAL | SORT_FLAG_CASE);
        }

        // Library unit scoped filtering
        if (!$user->isCurator()) {
            $associatedLibraryIds = $libraries->pluck('id')->toArray();
            if ($libraryFilter && in_array($libraryFilter, $associatedLibraryIds)) {
                $query->whereHas('localCopies', function($q) use ($libraryFilter) {
                    $q->where('library_id', $libraryFilter);
                });
            } else {
                $query->whereHas('localCopies', function($q) use ($associatedLibraryIds) {
                    $q->whereIn('library_id', $associatedLibraryIds);
                });
            }
        } elseif ($libraryFilter) {
            $query->whereHas('localCopies', function($q) use ($libraryFilter) {
                $q->where('library_id', $libraryFilter);
            });
        }

        // Search term (General search) - Case and Accent Insensitive on PostgreSQL, portable fallback on SQLite
        if ($search) {
            $query->where(function ($q) use ($search, $isPgsql) {
                if ($isPgsql) {
                    $q->whereRaw("unaccent(title) ILIKE unaccent(?)", ["%{$search}%"])
                      ->orWhereRaw("isbn ILIKE ?", ["%{$search}%"])
                      ->orWhereRaw("unaccent(metadata->>'author') ILIKE unaccent(?)", ["%{$search}%"]);
                } else {
                    $like = '%' . mb_strtolower($search) . '%';
                    $q->whereRaw("LOWER(title) LIKE ?", [$like])
                      ->orWhereRaw("LOWER(COALESCE(isbn, '')) LIKE ?", [$like])
                      ->orWhereRaw("LOWER(COALESCE(json_extract(metadata, '$.author'), '')) LIKE ?", [$like]);
                }
            });
        }

        // Author filter - Accent and Case Insensitive
        if ($authorFilter) {
            if ($isPgsql) {
                $query->whereRaw("unaccent(metadata->>'author') ILIKE unaccent(?)", ["%{$authorFilter}%"]);
            } else {
                $query->whereRaw("LOWER(COALESCE(json_extract(metadata, '$.author'), '')) LIKE ?", ['%' . mb_strtolower($authorFilter) . '%']);
            }
        }

        // Subject filter
        if ($subjectFilter) {
            $query->whereJsonContains('metadata->subjects', $subjectFilter);
        }

        // Period filter
        if ($periodFilter === '30_days') {
            $query->where('created_at', '>=', now()->subDays(30));
        } elseif ($periodFilter === '90_days') {
            $query->where('created_at', '>=', now()->subDays(90));
        }

        // Availability filter
        if ($availableFilter) {
            $query->whereHas('localCopies', function($q) use ($user, $libraryFilter, $libraries) {
                $q->where('status', 'available');
                
                if (!$user->isCurator()) {
                    $associatedLibraryIds = $libraries->pluck('id')->toArray();
                    if ($libraryFilter && in_array($libraryFilter, $associatedLibraryIds)) {
                        $q->where('library_id', $libraryFilter);
                    } else {
                        $q->whereIn('library_id', $associatedLibraryIds);
                    }
                } elseif ($libraryFilter) {
                    $q->where('library_id', $libraryFilter);
                }
                
                $q->whereRaw('quantity > (select count(*) from loans where loans.local_copy_id = local_copies.id and return_date is null)');
            });
        }

        // Sorting
        if ($isPgsql) {
            if ($sort === 'title') {
                $query->orderByRaw("unaccent(title) " . $direction);
            } elseif ($sort === 'author') {
                $query->orderByRaw("unaccent(metadata->>'author') " . $direction);
            } elseif ($sort === 'publisher') {
                $query->orderByRaw("unaccent(metadata->>'publisher') " . $direction);
            } elseif ($sort === 'year') {
                $query->orderByRaw("(metadata->>'publication_year') " . $direction);
            } else {
                $query->orderByRaw("unaccent(title) asc");
            }
        } else {
            if ($sort === 'title') {
                $query->orderByRaw("LOWER(title) " . $direction);
            } elseif ($sort === 'author') {
                $query->orderByRaw("LOWER(COALESCE(json_extract(metadata, '$.author'), '')) " . $direction);
            } elseif ($sort === 'publisher') {
                $query->orderByRaw("LOWER(COALESCE(json_extract(metadata, '$.publisher'), '')) " . $direction);
            } elseif ($sort === 'year') {
                $query->orderByRaw("COALESCE(json_extract(metadata, '$.publication_year'), '') " . $direction);
            } else {
                $query->orderByRaw("LOWER(title) asc");
            }
        }

        // Fetch paginated central items
        $items = $query->paginate(12)->withQueryString();

        // Ensure every item on the current page has a share_code for instant sharing
        foreach ($items as $item) {
            if (empty($item->share_code)) {
                $item->share_code = CentralItem::generateUniqueShareCode();
                $item->save();
            }
        }

        return view('catalog.index', compact(
            'items', 'search', 'libraries', 'libraryFilter',
            'uniqueSubjects', 'authorFilter', 'subjectFilter',
            'periodFilter', 'availableFilter', 'sort', 'direction', 'layout'
        ));
    }

    /**
     * Show the form for creating a new catalog item.
     */
    public function create(Request $request)
    {
        $user = Auth::user();

        // Only attendants, managers, admins, or curators can catalog
        if (!$user->isAttendant() && !$user->isCurator()) {
            abort(403, 'Acesso negado. Apenas atendentes, curadores ou administradores podem catalogar.');
        }

        if ($user->isAdmin() || $user->isCurator()) {
            $libraries = Library::where('is_active', true)->orderBy('name', 'asc')->get();
        } else {
            $libraries = $user->getStaffLibraries();
        }

        $selectedLibraryId = old('library_id', $request->query('library_id', session('last_catalog_library_id')));

        return view('catalog.create', compact('libraries', 'selectedLibraryId'));
    }

    /**
     * Store a newly created catalog item and its local copy.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        if (!$user->isAttendant() && !$user->isCurator()) {
            abort(403, 'Acesso negado.');
        }

        $validated = $request->validate([
            // Book metadata
            'title' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'isbn' => 'nullable|string|max:30',
            'publication_year' => 'nullable|string|max:4',
            'pages' => 'nullable|integer',
            'cover_url' => ['nullable', 'string', 'max:2048', $this->safeCoverUrlRule()],
            'cover_file' => 'nullable|image|max:4096',
            'description' => 'nullable|string',
            'subjects' => 'nullable|string', // Comma separated tags
            
            // Local physical copy fields
            'library_id' => 'required|exists:libraries,id',
            'call_number' => 'nullable|string|max:100',
            'shelf_location' => 'nullable|string|max:100',
            'quantity' => 'required|integer|min:1',
            'custom_fields_values' => 'nullable',

            // Optional public comment from library owner/manager
            'public_comment' => 'nullable|string|max:1000',
            'public_rating' => 'nullable|integer|min:1|max:5',
        ]);

        // Valida permissão na unidade antes de criar/alterar obra central
        $libraryId = (int) $validated['library_id'];
        if (!$user->isCurator()) {
            $associatedLibraryIds = $user->getStaffLibraryIds();
            if (!in_array($libraryId, $associatedLibraryIds)) {
                abort(403, 'Você não tem permissão para cadastrar exemplares nesta biblioteca.');
            }
        }

        // Trata os assuntos/tags (separa por vírgula)
        $subjectsArray = [];
        if (!empty($validated['subjects'])) {
            $subjectsArray = array_values(array_filter(array_map('trim', explode(',', $validated['subjects']))));
        }

        // Trata o upload opcional da capa já no cadastro
        $coverUrl = $this->handleCoverUpload($request, $validated['cover_url'] ?? null);

        // Normaliza ISBN (preservando 'X' no ISBN-10)
        $cleanIsbn = IsbnHelper::normalize($validated['isbn'] ?? '');
        $isbnVariants = IsbnHelper::variants($cleanIsbn);

        // Modelo de catálogo coletivo: se o livro já existe centralizado (por ISBN ou equivalente 10/13), reutiliza o registro
        $centralItem = null;
        if (!empty($isbnVariants)) {
            $centralItem = CentralItem::whereIn('isbn', $isbnVariants)->first();
        }

        $metadata = $this->buildBibframeMetadata([
            'title' => $validated['title'],
            'author' => $validated['author'] ?? '',
            'publisher' => $validated['publisher'] ?? '',
            'publication_year' => $validated['publication_year'] ?? '',
            'pages' => $validated['pages'] ?? null,
            'isbn' => $cleanIsbn ?: ($centralItem?->isbn ?? ''),
            'cover_url' => $coverUrl,
            'subjects' => $subjectsArray,
            'description' => $validated['description'] ?? '',
        ]);

        $createdNewCentral = false;
        $suggestedEditCreated = false;

        if (!$centralItem) {
            $createdNewCentral = true;
            $centralItem = CentralItem::create([
                'title' => $validated['title'],
                'isbn' => $cleanIsbn ?: null,
                'item_type' => 'book',
                'metadata' => $metadata,
            ]);
        } else {
            // Se a obra já existia na base interna e o gestor/atendente alterou metadados bibliográficos
            $existingMeta = $centralItem->metadata ?? [];
            $existingTitle = $centralItem->title;
            $existingAuthor = $existingMeta['author'] ?? '';
            $existingPublisher = $existingMeta['publisher'] ?? '';
            $existingYear = (string) ($existingMeta['publication_year'] ?? '');
            $existingPages = (string) ($existingMeta['pages'] ?? '');
            $existingDescription = $existingMeta['description'] ?? '';
            $existingCover = $existingMeta['cover_url'] ?? '';
            $existingSubjects = is_array($existingMeta['subjects'] ?? null) ? implode(', ', $existingMeta['subjects']) : '';

            $submittedTitle = $validated['title'];
            $submittedAuthor = $validated['author'] ?? '';
            $submittedPublisher = $validated['publisher'] ?? '';
            $submittedYear = (string) ($validated['publication_year'] ?? '');
            $submittedPages = (string) ($validated['pages'] ?? '');
            $submittedDescription = $validated['description'] ?? '';
            $submittedCover = $coverUrl ?? '';
            $submittedSubjects = implode(', ', $subjectsArray);

            $hasChanges = (
                trim($submittedTitle) !== trim($existingTitle) ||
                trim($submittedAuthor) !== trim($existingAuthor) ||
                trim($submittedPublisher) !== trim($existingPublisher) ||
                trim($submittedYear) !== trim($existingYear) ||
                trim($submittedPages) !== trim($existingPages) ||
                trim($submittedDescription) !== trim($existingDescription) ||
                trim($submittedCover) !== trim($existingCover) ||
                trim($submittedSubjects) !== trim($existingSubjects)
            );

            if ($hasChanges) {
                if ($user->isCurator()) {
                    $centralItem->update([
                        'title' => $validated['title'],
                        'isbn' => $cleanIsbn ?: null,
                        'metadata' => $metadata,
                    ]);
                } else {
                    \App\Models\SuggestedEdit::create([
                        'central_item_id' => $centralItem->id,
                        'user_id' => $user->id,
                        'metadata' => $metadata,
                        'status' => 'pending',
                    ]);
                    $suggestedEditCreated = true;
                }
            }
        }

        $customValues = $request->input('custom_fields_values', []);
        if (is_string($customValues)) {
            $customValues = json_decode($customValues, true) ?: [];
        }
        if (!is_array($customValues)) {
            $customValues = [];
        }

        $targetLibrary = Library::find($libraryId);
        if ($targetLibrary) {
            foreach ($targetLibrary->getCustomFields() as $cf) {
                if (($cf['type'] ?? '') === 'integer' && !empty($cf['auto_increment'])) {
                    if (!isset($customValues[$cf['key']]) || $customValues[$cf['key']] === '' || $customValues[$cf['key']] === null) {
                        $customValues[$cf['key']] = $targetLibrary->getLowestAvailableAutoIncrementValue($cf['key']);
                    }
                }
            }
        }

        $callNumber = $validated['call_number'] ?? null;
        if ($targetLibrary && $targetLibrary->hasCallNumberFormat()) {
            $callNumberService = app(CallNumberService::class);
            if (empty($callNumber)) {
                $callNumber = $callNumberService->generate($targetLibrary, $centralItem, $customValues, true);
            } else {
                foreach ($targetLibrary->getCustomFields() as $cf) {
                    if (!empty($cf['auto_increment']) && isset($customValues[$cf['key']]) && is_numeric($customValues[$cf['key']])) {
                        $targetLibrary->advanceAutoIncrementCounter($cf['key'], (int) $customValues[$cf['key']]);
                    }
                }
            }
        }
        
        $localCopy = LocalCopy::where('central_item_id', $centralItem->id)
            ->where('library_id', $libraryId)
            ->first();

        if ($localCopy) {
            // Se já tem exemplar, apenas soma a quantidade
            $localCopy->quantity += $validated['quantity'];
            if (!empty($customValues)) {
                $localCopy->custom_fields_values = array_merge(
                    is_array($localCopy->custom_fields_values) ? $localCopy->custom_fields_values : [],
                    $customValues
                );
            }
            if (!empty($callNumber) && empty($localCopy->call_number)) {
                $localCopy->call_number = $callNumber;
            }
            $localCopy->save();
        } else {
            // Cria o registro físico (BIBFRAME Item) associado à biblioteca selecionada
            LocalCopy::create([
                'central_item_id' => $centralItem->id,
                'library_id' => $libraryId,
                'call_number' => $callNumber,
                'shelf_location' => $validated['shelf_location'] ?? null,
                'status' => 'available',
                'quantity' => $validated['quantity'],
                'custom_fields_values' => !empty($customValues) ? $customValues : null,
            ]);
        }

        if ($request->filled('public_comment') && $user->isOwnerOrManagerOf($libraryId)) {
            $sanitizedComment = $this->sanitizeReviewComment($validated['public_comment'] ?? null);
            if ($sanitizedComment !== null) {
                $this->upsertBookReview(
                    $user,
                    $centralItem->id,
                    (int) ($validated['public_rating'] ?? 5),
                    $sanitizedComment
                );
            }
        }

        session(['last_catalog_library_id' => $libraryId]);

        if ($suggestedEditCreated) {
            $msg = 'Livro vinculado ao acervo da sua biblioteca! Como você alterou metadados de uma obra já existente no catálogo coletivo, suas alterações foram enviadas como sugestão de edição para a curadoria.';
        } elseif (!$createdNewCentral) {
            $msg = 'Livro vinculado com sucesso ao acervo da sua biblioteca a partir do catálogo coletivo!';
        } else {
            $msg = 'Livro cadastrado com sucesso no acervo!';
        }

        if ($request->boolean('save_and_next')) {
            return redirect()
                ->route('catalog.create', ['library_id' => $libraryId])
                ->with('success', $msg)
                ->with('last_created_book_id', $centralItem->id)
                ->with('last_created_book_title', $centralItem->title);
        }

        return redirect()->route('catalog.index')->with('success', $msg);
    }

    /**
     * Display the specified catalog item.
     */
    public function show($id)
    {
        $item = CentralItem::findOrFail($id);
        
        // Ensure book has a share_code
        if (empty($item->share_code)) {
            $item->share_code = CentralItem::generateUniqueShareCode();
            $item->save();
        }
        $canonicalUrl = route('catalog.shared', $item->share_code);
        $shortUrl = $canonicalUrl;

        // Carrega as cópias físicas nas bibliotecas
        $user = Auth::user();
        $copiesQuery = LocalCopy::with('library')
            ->where('central_item_id', $id);

        // Se o usuário for gestor, atendente ou leitor (não é admin nem curador),
        // ele vê apenas os exemplares disponíveis nas bibliotecas em que possui vínculo.
        if ($user && !$user->isAdmin() && !$user->isCurator()) {
            $associatedLibraryIds = $user->libraries()->pluck('libraries.id')->toArray();
            $copiesQuery->whereIn('library_id', $associatedLibraryIds)
                        ->where('status', 'available');
        }

        $copies = $copiesQuery->get();

        // Mapeia metadados para Dublin Core facilitado para exibição
        $metadata = $item->metadata;
        $dublinCore = [
            'title' => $metadata['title'] ?? $item->title,
            'creator' => $metadata['author'] ?? 'Autor desconhecido',
            'publisher' => $metadata['publisher'] ?? 'Editora não catalogada',
            'date' => $metadata['publication_year'] ?? 'Ano desconhecido',
            'description' => $metadata['description'] ?? 'Sem sinopse.',
            'subject' => implode(', ', $metadata['subjects'] ?? []),
            'identifier' => $metadata['isbn'] ?? 'N/A',
            'pages' => $metadata['pages'] ?? 'N/A',
            'cover_url' => $metadata['cover_url'] ?? null
        ];

        // Load reviews and stats
        $reviews = \App\Models\BookReview::with(['user.libraries'])
            ->where('central_item_id', $id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $avgRating = \App\Models\BookReview::where('central_item_id', $id)->avg('rating');
        $reviewsCount = \App\Models\BookReview::where('central_item_id', $id)->count();
        $userReview = \App\Models\BookReview::where('central_item_id', $id)
            ->where('user_id', Auth::id())
            ->first();

        $itemLibraries = Library::whereIn(
            'id',
            $item->localCopies()->pluck('library_id')->all()
        )->get(['id', 'name', 'owner_id']);
        $itemLibraryIds = $itemLibraries->pluck('id')->all();
        $canReview = $user ? $user->canReviewItem($item) : false;

        // Load loan history of the book strictly scoped to staff libraries (empty for readers)
        if ($user && ($user->isCurator() || $user->isAttendant())) {
            $loansQuery = \App\Models\Loan::with(['user', 'localCopy.library', 'attendant'])
                ->whereHas('localCopy', function ($q) use ($id, $user) {
                    $q->where('central_item_id', $id);
                    if (!$user->isCurator()) {
                        $q->whereIn('library_id', $user->getStaffLibraryIds());
                    }
                })
                ->orderBy('loan_date', 'desc');
            $loans = $loansQuery->paginate(15, ['*'], 'loans_page')->withQueryString();
        } else {
            $loans = collect();
        }

        $ownerReviewComment = $this->findOwnerReviewComment($item, $itemLibraries);
        $ogImageMeta = ShareHelper::resolveOgImage($dublinCore['cover_url'] ?? null);
        $ogDescription = ShareHelper::buildBookOgDescription($dublinCore, $ownerReviewComment);
        $shareText = ShareHelper::buildBookShareText($item->title, $dublinCore['creator'] ?? null);
        $shareLinks = ShareHelper::buildShareUrls($shortUrl, $shareText, $item->title);

        $isShared = false;
        return view('catalog.show', compact(
            'item',
            'copies',
            'dublinCore',
            'reviews',
            'avgRating',
            'reviewsCount',
            'userReview',
            'loans',
            'shortUrl',
            'canonicalUrl',
            'ogImageMeta',
            'ogDescription',
            'shareText',
            'shareLinks',
            'isShared',
            'canReview',
            'itemLibraryIds',
            'itemLibraries'
        ));
    }

    /**
     * Show a shared book catalog item publicly without login.
     */
    public function sharedView(Request $request, $code)
    {
        // 1. Try to find a book (CentralItem)
        $item = CentralItem::where('share_code', $code)->first();
        if ($item) {
            $copiesQuery = LocalCopy::with('library')
                ->where('central_item_id', $item->id)
                ->where('status', 'available');

            $targetLibrary = null;
            $libParam = $request->input('lib') ?: $request->input('library');
            if ($libParam) {
                $targetLibrary = Library::whereRaw('UPPER(share_code) = ?', [strtoupper((string) $libParam)])
                    ->when(is_numeric($libParam), fn ($q) => $q->orWhere('id', (int) $libParam))
                    ->first();
                if ($targetLibrary) {
                    $copiesQuery->where('library_id', $targetLibrary->id);
                }
            }

            $copies = $copiesQuery->get();

            $metadata = $item->metadata;
            $dublinCore = [
                'title' => $metadata['title'] ?? $item->title,
                'creator' => $metadata['author'] ?? 'Autor desconhecido',
                'publisher' => $metadata['publisher'] ?? 'Editora não catalogada',
                'date' => $metadata['publication_year'] ?? 'Ano desconhecido',
                'description' => $metadata['description'] ?? 'Sem sinopse.',
                'subject' => implode(', ', $metadata['subjects'] ?? []),
                'identifier' => $metadata['isbn'] ?? 'N/A',
                'pages' => $metadata['pages'] ?? 'N/A',
                'cover_url' => $metadata['cover_url'] ?? null
            ];

            $reviews = \App\Models\BookReview::with(['user.libraries'])
                ->where('central_item_id', $item->id)
                ->orderBy('created_at', 'desc')
                ->paginate(10);

            $avgRating = \App\Models\BookReview::where('central_item_id', $item->id)->avg('rating');
            $reviewsCount = \App\Models\BookReview::where('central_item_id', $item->id)->count();
            $userReview = Auth::check() 
                ? \App\Models\BookReview::where('central_item_id', $item->id)->where('user_id', Auth::id())->first()
                : null;

            $itemLibraries = Library::whereIn(
                'id',
                $item->localCopies()->pluck('library_id')->all()
            )->get(['id', 'name', 'owner_id']);
            $itemLibraryIds = $itemLibraries->pluck('id')->all();
            $canReview = false;

            // Never expose loan history on public shared pages
            $loans = collect();

            $canonicalUrl = route('catalog.shared', $item->share_code);
            $shortUrl = $targetLibrary
                ? route('catalog.shared', ['code' => $item->share_code, 'lib' => $targetLibrary->share_code])
                : $canonicalUrl;

            $ownerReviewComment = $this->findOwnerReviewComment(
                $item,
                $targetLibrary ? collect([$targetLibrary]) : $itemLibraries
            );
            $ogImageMeta = ShareHelper::resolveOgImage(
                !empty($dublinCore['cover_url']) ? $dublinCore['cover_url'] : $targetLibrary?->custom_logo_url
            );
            $ogDescription = ShareHelper::buildBookOgDescription($dublinCore, $ownerReviewComment, $targetLibrary?->name);
            $shareText = ShareHelper::buildBookShareText($item->title, $dublinCore['creator'] ?? null, $targetLibrary?->name);
            $shareLinks = ShareHelper::buildShareUrls($shortUrl, $shareText, $item->title);

            $isShared = true;
            return view('catalog.show', compact(
                'item',
                'copies',
                'dublinCore',
                'reviews',
                'avgRating',
                'reviewsCount',
                'userReview',
                'loans',
                'shortUrl',
                'canonicalUrl',
                'ogImageMeta',
                'ogDescription',
                'shareText',
                'shareLinks',
                'isShared',
                'targetLibrary',
                'canReview',
                'itemLibraryIds',
                'itemLibraries'
            ));
        }

        // 2. Try to find a public Library
        $library = Library::whereRaw('UPPER(share_code) = ?', [strtoupper((string) $code)])
            ->where('is_public_page', true)
            ->first();
        if ($library) {
            // Load all local copies associated with this library including reviews
            $copies = LocalCopy::with(['centralItem.reviews.user'])
                ->where('library_id', $library->id)
                ->where('status', 'available')
                ->get();

            foreach ($copies as $copy) {
                if ($copy->centralItem && empty($copy->centralItem->share_code)) {
                    $copy->centralItem->share_code = CentralItem::generateUniqueShareCode();
                    $copy->centralItem->save();
                }
            }

            $managerUserIds = DB::table('library_user')
                ->where('library_id', $library->id)
                ->where('role', 'manager')
                ->pluck('user_id')
                ->all();
            if ($library->owner_id) {
                $managerUserIds[] = $library->owner_id;
            }
            $managerUserIds = array_values(array_unique(array_map('intval', $managerUserIds)));

            $shortUrl = route('catalog.shared', $library->share_code);
            $ogImageMeta = ShareHelper::resolveOgImage($library->custom_logo_url);
            $ogDescription = ShareHelper::buildLibraryOgDescription($library, $copies->count());
            $shareText = $library->name . ' — ' . __('Catálogo Público') . ' (Biblió)';
            $shareLinks = ShareHelper::buildShareUrls($shortUrl, $shareText, $library->name);

            return view('libraries.public_catalog', compact(
                'library',
                'copies',
                'shortUrl',
                'managerUserIds',
                'ogImageMeta',
                'ogDescription',
                'shareText',
                'shareLinks'
            ));
        }

        // 3. Not found
        abort(404, 'Código inválido ou catálogo privado.');
    }

    /**
     * Find the latest non-empty comment left by an owner or manager of the given libraries.
     */
    private function findOwnerReviewComment(CentralItem $item, $libraries): ?string
    {
        $libraryIds = $libraries->pluck('id')->all();
        if (empty($libraryIds)) {
            return null;
        }

        $staffIds = DB::table('library_user')
            ->whereIn('library_id', $libraryIds)
            ->where('role', 'manager')
            ->pluck('user_id')
            ->all();

        foreach ($libraries as $lib) {
            if (!empty($lib->owner_id)) {
                $staffIds[] = (int) $lib->owner_id;
            }
        }

        $staffIds = array_values(array_unique(array_map('intval', $staffIds)));
        if (empty($staffIds)) {
            return null;
        }

        $comment = \App\Models\BookReview::where('central_item_id', $item->id)
            ->whereIn('user_id', $staffIds)
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->orderByDesc('updated_at')
            ->value('comment');

        return $comment ? trim((string) $comment) : null;
    }

    /**
     * Lookup metadata of a book via internal DB first, then ISBN APIs (JSON endpoint).
     */
    public function lookup(Request $request)
    {
        $isbn = $request->query('isbn');

        if (empty($isbn)) {
            return response()->json(['error' => 'ISBN é obrigatório'], 400);
        }

        $cleanIsbn = IsbnHelper::normalize($isbn);
        $variants = IsbnHelper::variants($cleanIsbn);

        if (!empty($variants)) {
            // 1. Busca primeiro na base de dados interna do Catálogo Coletivo (inclui equivalentes ISBN-10/13)
            $centralItem = CentralItem::whereIn('isbn', $variants)->first();

            if ($centralItem) {
                $metadata = $centralItem->metadata ?? [];
                $existingCopyPayload = null;
                $libraryId = $request->query('library_id');
                $user = Auth::user();

                if ($libraryId && is_numeric($libraryId) && $user) {
                    $libraryIdInt = (int) $libraryId;
                    $canInspectLibrary = $user->isCurator() || in_array($libraryIdInt, $user->getStaffLibraryIds());
                    if ($canInspectLibrary) {
                        $existingCopy = LocalCopy::where('central_item_id', $centralItem->id)
                            ->where('library_id', $libraryIdInt)
                            ->first();
                        if ($existingCopy) {
                            $existingCopyPayload = [
                                'id' => $existingCopy->id,
                                'quantity' => $existingCopy->quantity,
                                'call_number' => $existingCopy->call_number,
                                'shelf_location' => $existingCopy->shelf_location,
                                'status' => $existingCopy->status,
                            ];
                        }
                    }
                }

                return response()->json([
                    'title' => $metadata['title'] ?? $centralItem->title,
                    'subtitle' => $metadata['subtitle'] ?? '',
                    'author' => $metadata['author'] ?? '',
                    'publisher' => $metadata['publisher'] ?? '',
                    'publication_year' => (string) ($metadata['publication_year'] ?? ''),
                    'pages' => $metadata['pages'] ?? null,
                    'isbn' => $centralItem->isbn ?: $cleanIsbn,
                    'cover_url' => $metadata['cover_url'] ?? null,
                    'subjects' => $metadata['subjects'] ?? [],
                    'description' => $metadata['description'] ?? '',
                    'source' => 'internal',
                    'central_item_id' => $centralItem->id,
                    'existing_copy' => $existingCopyPayload,
                ]);
            }
        }

        // 2. Apenas se NÃO encontrar na base interna, faz a busca nas APIs públicas de internet
        $data = $this->isbnLookupService->lookup($cleanIsbn);

        if (!$data) {
            return response()->json(['error' => 'Livro não localizado nas bases de dados internas ou externas'], 404);
        }

        $data['source'] = 'external';
        $data['existing_copy'] = null;
        return response()->json($data);
    }

    /**
     * Show the edit form for a catalog item.
     */
    public function edit($id)
    {
        $user = Auth::user();
        if (!$user->isAttendant() && !$user->isCurator()) {
            abort(403, 'Acesso negado.');
        }

        $item = CentralItem::findOrFail($id);

        if (!$user->isCurator()) {
            $associatedLibraryIds = $user->libraries()->pluck('libraries.id')->toArray();
            $hasCopy = $item->localCopies()->whereIn('library_id', $associatedLibraryIds)->exists();
            if (!$hasCopy) {
                abort(403, 'Acesso negado. Esta obra não está disponível nas suas bibliotecas associadas.');
            }
        }

        $metadata = $item->metadata;

        $fields = [
            'title' => $metadata['title'] ?? $item->title,
            'author' => $metadata['author'] ?? '',
            'publisher' => $metadata['publisher'] ?? '',
            'publication_year' => $metadata['publication_year'] ?? '',
            'pages' => $metadata['pages'] ?? null,
            'isbn' => $metadata['isbn'] ?? $item->isbn,
            'cover_url' => $metadata['cover_url'] ?? null,
            'subjects' => implode(', ', $metadata['subjects'] ?? []),
            'description' => $metadata['description'] ?? '',
        ];

        // Load existing physical copies and active libraries
        $localCopiesQuery = LocalCopy::where('central_item_id', $id)->with('library');
        if (!$user->isCurator()) {
            $associatedLibraryIds = $user->getStaffLibraryIds();
            $localCopiesQuery->whereIn('library_id', $associatedLibraryIds);
        }
        $localCopies = $localCopiesQuery->get();

        if ($user->isAdmin() || $user->isCurator()) {
            $libraries = Library::where('is_active', true)->orderBy('name', 'asc')->get();
        } else {
            $libraries = $user->getStaffLibraries();
        }

        return view('catalog.edit', compact('item', 'fields', 'localCopies', 'libraries'));
    }

    /**
     * Update the catalog item (directly or via suggestion queue).
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user->isAttendant() && !$user->isCurator()) {
            abort(403, 'Acesso negado.');
        }

        $item = CentralItem::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'publication_year' => 'nullable|string|max:4',
            'pages' => 'nullable|integer',
            'cover_url' => ['nullable', 'string', 'max:2048', $this->safeCoverUrlRule()],
            'description' => 'nullable|string',
            'subjects' => 'nullable|string',
            'cover_file' => 'nullable|image|max:4096',

            // Exemplares físicos existentes
            'copies' => 'nullable|array',
            'copies.*.library_id' => 'required|exists:libraries,id',
            'copies.*.call_number' => 'nullable|string|max:100',
            'copies.*.shelf_location' => 'nullable|string|max:100',
            'copies.*.quantity' => 'required|integer|min:0',
            'copies.*.is_available' => 'required|in:0,1',

            // Novo exemplar físico
            'new_copy_library_id' => 'nullable|exists:libraries,id',
            'new_copy_call_number' => 'nullable|string|max:100',
            'new_copy_shelf_location' => 'nullable|string|max:100',
            'new_copy_quantity' => 'nullable|integer|min:1',

            // Lista de IDs deletados
            'deleted_copies' => 'nullable|string',
        ]);

        // Trata os assuntos/tags (separa por vírgula)
        $subjectsArray = [];
        if (!empty($request->subjects)) {
            $subjectsArray = array_values(array_filter(array_map('trim', explode(',', $request->subjects))));
        }

        // Trata o upload da capa
        $coverUrl = $this->handleCoverUpload($request, $request->cover_url);

        // --- GERENCIAMENTO DE EXEMPLARES FÍSICOS (FASE 8) ---
        // Obter os IDs das bibliotecas associadas se não for curador
        $associatedLibraryIds = !$user->isCurator() ? $user->getStaffLibraryIds() : null;

        // Atualiza exemplares existentes
        if ($request->has('copies')) {
            foreach ($request->copies as $copyId => $copyData) {
                $localCopy = LocalCopy::where('central_item_id', $item->id)->find($copyId);
                if ($localCopy) {
                    if (!$user->isCurator()) {
                        if (!in_array($localCopy->library_id, $associatedLibraryIds)) {
                            continue;
                        }
                        if (!in_array($copyData['library_id'], $associatedLibraryIds)) {
                            abort(403, 'Acesso negado.');
                        }
                    }
                    $status = $copyData['is_available'] == '1' ? 'available' : 'unavailable';
                    $copyCustomValues = $copyData['custom_fields_values'] ?? null;
                    if (is_string($copyCustomValues)) {
                        $copyCustomValues = json_decode($copyCustomValues, true) ?: [];
                    }

                    if (is_array($copyCustomValues) && $localCopy->library) {
                        foreach ($localCopy->library->getCustomFields() as $cf) {
                            if (($cf['type'] ?? '') === 'integer' && !empty($cf['auto_increment'])) {
                                if (!isset($copyCustomValues[$cf['key']]) || $copyCustomValues[$cf['key']] === '' || $copyCustomValues[$cf['key']] === null) {
                                    $copyCustomValues[$cf['key']] = $localCopy->library->getLowestAvailableAutoIncrementValue($cf['key'], $localCopy->id);
                                }
                            }
                        }
                    }

                    $updateData = [
                        'library_id' => $copyData['library_id'],
                        'call_number' => $copyData['call_number'] ?? null,
                        'shelf_location' => $copyData['shelf_location'] ?? null,
                        'quantity' => $copyData['quantity'],
                        'status' => $status,
                    ];
                    if (is_array($copyCustomValues)) {
                        $updateData['custom_fields_values'] = $copyCustomValues;
                    }

                    $localCopy->update($updateData);
                    $localCopy->syncStatus();
                }
            }
        }

        // Processa exclusão de exemplares físicos
        if ($request->filled('deleted_copies')) {
            $deletedIds = explode(',', $request->deleted_copies);
            $deletedCopiesQuery = LocalCopy::where('central_item_id', $item->id)
                ->whereIn('id', $deletedIds);
            
            if (!$user->isCurator()) {
                $deletedCopiesQuery->whereIn('library_id', $associatedLibraryIds);
            }
            
            $deletedCopiesQuery->delete();
        }

        // Processa cadastro de novo exemplar físico
        if ($request->new_copy_library_id && $request->new_copy_quantity) {
            if (!$user->isCurator() && !in_array($request->new_copy_library_id, $associatedLibraryIds)) {
                abort(403, 'Acesso negado.');
            }

            $newCopyCustomValues = $request->input('new_copy_custom_fields_values', []);
            if (is_string($newCopyCustomValues)) {
                $newCopyCustomValues = json_decode($newCopyCustomValues, true) ?: [];
            }
            if (!is_array($newCopyCustomValues)) {
                $newCopyCustomValues = [];
            }

            $newTargetLibrary = Library::find($request->new_copy_library_id);
            if ($newTargetLibrary) {
                foreach ($newTargetLibrary->getCustomFields() as $cf) {
                    if (($cf['type'] ?? '') === 'integer' && !empty($cf['auto_increment'])) {
                        if (!isset($newCopyCustomValues[$cf['key']]) || $newCopyCustomValues[$cf['key']] === '' || $newCopyCustomValues[$cf['key']] === null) {
                            $newCopyCustomValues[$cf['key']] = $newTargetLibrary->getLowestAvailableAutoIncrementValue($cf['key']);
                        }
                    }
                }
            }

            $newCallNumber = $request->new_copy_call_number ?: null;
            if ($newTargetLibrary && $newTargetLibrary->hasCallNumberFormat()) {
                $callNumberService = app(CallNumberService::class);
                if (empty($newCallNumber)) {
                    $newCallNumber = $callNumberService->generate($newTargetLibrary, $item, $newCopyCustomValues, true);
                } else {
                    foreach ($newTargetLibrary->getCustomFields() as $cf) {
                        if (!empty($cf['auto_increment']) && isset($newCopyCustomValues[$cf['key']]) && is_numeric($newCopyCustomValues[$cf['key']])) {
                            $newTargetLibrary->advanceAutoIncrementCounter($cf['key'], (int)$newCopyCustomValues[$cf['key']]);
                        }
                    }
                }
            }

            $existingCopy = LocalCopy::where('central_item_id', $item->id)
                ->where('library_id', $request->new_copy_library_id)
                ->first();

            if ($existingCopy) {
                $existingCopy->update([
                    'quantity' => $existingCopy->quantity + $request->new_copy_quantity,
                    'call_number' => $newCallNumber ?: $existingCopy->call_number,
                    'shelf_location' => $request->new_copy_shelf_location ?: $existingCopy->shelf_location,
                    'custom_fields_values' => !empty($newCopyCustomValues) ? array_merge(is_array($existingCopy->custom_fields_values) ? $existingCopy->custom_fields_values : [], $newCopyCustomValues) : $existingCopy->custom_fields_values,
                ]);
                $existingCopy->syncStatus();
            } else {
                LocalCopy::create([
                    'central_item_id' => $item->id,
                    'library_id' => $request->new_copy_library_id,
                    'call_number' => $newCallNumber,
                    'shelf_location' => $request->new_copy_shelf_location ?? null,
                    'quantity' => $request->new_copy_quantity,
                    'status' => 'available',
                    'custom_fields_values' => !empty($newCopyCustomValues) ? $newCopyCustomValues : null,
                ]);
            }
        }
        // ---------------------------------------------------
        // Reconstrói a estrutura BIBFRAME JSON-LD
        $cleanIsbn = IsbnHelper::normalize($request->isbn ?? $item->isbn);
        $metadata = $this->buildBibframeMetadata([
            'title' => $request->title,
            'author' => $request->author ?? '',
            'publisher' => $request->publisher ?? '',
            'publication_year' => $request->publication_year ?? '',
            'pages' => $request->pages ?? null,
            'isbn' => $cleanIsbn,
            'cover_url' => $coverUrl,
            'subjects' => $subjectsArray,
            'description' => $request->description ?? '',
        ]);

        if ($user->isCurator()) {
            // Curador/Admin: Atualiza diretamente o Catálogo Central
            $item->update([
                'title' => $request->title,
                'isbn' => $cleanIsbn ?: null,
                'metadata' => $metadata,
            ]);
            return redirect()->route('catalog.show', $item->id)->with('success', 'Livro atualizado com sucesso no catálogo central!');
        }

        // Gestor/Atendente: só cria sugestão de edição se possuir vínculo de staff com a obra
        $hasCopyInStaffLibraries = $item->localCopies()->whereIn('library_id', $associatedLibraryIds)->exists();
        if ($hasCopyInStaffLibraries) {
            \App\Models\SuggestedEdit::create([
                'central_item_id' => $item->id,
                'user_id' => Auth::id(),
                'metadata' => $metadata,
                'status' => 'pending',
            ]);
            return redirect()->route('catalog.show', $item->id)->with('success', 'Sua sugestão de alteração foi enviada para análise da curadoria.');
        }

        return redirect()->route('catalog.show', $item->id)->with('info', 'Nenhuma alteração aplicada: esta obra não possui exemplares nas suas unidades.');
    }

    /**
     * Remove the specified catalog item from central storage (soft delete).
     */
    public function destroy($id)
    {
        $user = Auth::user();
        if (!$user->isCurator()) {
            abort(403, 'Acesso negado. Apenas curadores ou administradores podem excluir livros.');
        }

        $item = CentralItem::findOrFail($id);

        // Cascade soft delete to all local copies
        $item->localCopies()->delete();

        // Soft delete the central item itself
        $item->delete();

        return redirect()->route('catalog.index')->with('success', 'Livro excluído com sucesso do catálogo central (registros históricos de circulação preservados).');
    }

    /**
     * Store or update a book review.
     */
    public function storeReview(Request $request, $id)
    {
        $user = Auth::user();
        $item = CentralItem::findOrFail($id);

        if (!$user->canReviewItem($item)) {
            abort(403, 'Apenas leitores ou gestores da biblioteca onde a obra está cadastrada podem avaliar ou comentar.');
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $this->upsertBookReview(
            $user,
            $item->id,
            (int) $validated['rating'],
            $this->sanitizeReviewComment($validated['comment'] ?? null)
        );

        return redirect()->back()->with('success', 'Sua avaliação foi publicada com sucesso!');
    }

    /**
     * Delete (soft delete) a book review comment.
     */
    public function destroyReview($id)
    {
        $user = Auth::user();
        $review = \App\Models\BookReview::findOrFail($id);

        if (!$user->isCurator() && $review->user_id !== $user->id) {
            abort(403, 'Acesso negado. Apenas curadores, administradores ou o próprio autor podem apagar comentários.');
        }

        $review->delete();
 
        return redirect()->back()->with('success', 'Comentário apagado com sucesso!');
    }

    /**
     * Filter offensive terms from review comments and normalize empty strings to null.
     */
    private function sanitizeReviewComment(?string $comment): ?string
    {
        if ($comment === null) {
            return null;
        }

        $trimmed = trim($comment);
        if ($trimmed === '') {
            return null;
        }

        $swearWords = [
            'filho da puta', 'filho da p.', 'puta', 'caralho', 'porra',
            'merda', 'foder', 'bosta', 'cuceta', 'cu', 'viado', 'cacete',
        ];

        foreach ($swearWords as $word) {
            $pattern = '/\b' . preg_quote($word, '/') . '\b/ui';
            $trimmed = preg_replace($pattern, '***', $trimmed);
        }

        return $trimmed;
    }

    /**
     * Create, update, or restore (if previously soft-deleted) a user's review for a catalog item.
     */
    private function upsertBookReview(\App\Models\User $user, int $centralItemId, int $rating, ?string $comment): \App\Models\BookReview
    {
        $existing = \App\Models\BookReview::withTrashed()
            ->where('user_id', $user->id)
            ->where('central_item_id', $centralItemId)
            ->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update([
                'rating' => $rating,
                'comment' => $comment,
            ]);
            return $existing;
        }

        return \App\Models\BookReview::create([
            'user_id' => $user->id,
            'central_item_id' => $centralItemId,
            'rating' => $rating,
            'comment' => $comment,
        ]);
    }

    /**
     * Build a consistent BIBFRAME JSON-LD metadata payload.
     */
    private function buildBibframeMetadata(array $data): array
    {
        $title = (string) ($data['title'] ?? '');
        $author = (string) ($data['author'] ?? '');
        $publisher = (string) ($data['publisher'] ?? '');
        $publicationYear = (string) ($data['publication_year'] ?? '');
        $pages = $data['pages'] ?? null;
        $isbn = (string) ($data['isbn'] ?? '');
        $coverUrl = $data['cover_url'] ?? null;
        $subjects = is_array($data['subjects'] ?? null) ? array_values($data['subjects']) : [];
        $description = (string) ($data['description'] ?? '');

        return [
            '@context' => [
                'bf' => 'http://id.loc.gov/ontologies/bibframe/',
                'schema' => 'http://schema.org/',
            ],
            '@type' => 'bf:Instance',
            'title' => $title,
            'author' => $author,
            'publisher' => $publisher,
            'publication_year' => $publicationYear,
            'pages' => $pages,
            'isbn' => $isbn,
            'cover_url' => $coverUrl,
            'subjects' => $subjects,
            'description' => $description,
            'bf:hasWork' => [
                '@type' => 'bf:Work',
                'bf:title' => [
                    '@type' => 'bf:Title',
                    'bf:mainTitle' => $title,
                ],
                'bf:contribution' => [
                    '@type' => 'bf:Contribution',
                    'bf:agent' => [
                        '@type' => 'bf:Agent',
                        'schema:name' => $author,
                    ],
                ],
                'bf:language' => 'http://id.loc.gov/vocabulary/languages/por',
                'bf:subject' => array_map(function ($subject) {
                    return ['@type' => 'bf:Topic', 'schema:name' => $subject];
                }, $subjects),
            ],
            'bf:provisionActivity' => [
                '@type' => 'bf:ProvisionActivity',
                'bf:agent' => ['@type' => 'bf:Agent', 'schema:name' => $publisher],
                'bf:date' => $publicationYear,
            ],
            'bf:identifiedBy' => $isbn !== '' ? [
                ['@type' => 'bf:Isbn', 'rdf:value' => $isbn],
            ] : [],
            'bf:extent' => [
                '@type' => 'bf:Extent',
                'rdf:value' => $pages ? $pages . ' p.' : '',
            ],
        ];
    }

    /**
     * Validate that a cover URL uses http(s) or a local /covers/ path.
     */
    private function safeCoverUrlRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (!is_string($value)) {
                $fail('A URL da capa deve ser um texto válido.');
                return;
            }

            $trimmed = trim($value);
            if (str_starts_with($trimmed, '/covers/') || preg_match('#^https?://#i', $trimmed)) {
                return;
            }

            $fail('A URL da capa deve começar com https://, http:// ou /covers/.');
        };
    }

    /**
     * Handle optional cover file upload using validated MIME extension.
     */
    private function handleCoverUpload(Request $request, ?string $fallbackUrl): ?string
    {
        if (!$request->hasFile('cover_file')) {
            return $fallbackUrl ?: null;
        }

        $file = $request->file('cover_file');
        $extension = $file->extension() ?: 'jpg';
        $fileName = time() . '_' . uniqid() . '.' . $extension;
        $targetDir = public_path('covers');
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0775, true);
        }
        $file->move($targetDir, $fileName);

        return '/covers/' . $fileName;
    }
}
