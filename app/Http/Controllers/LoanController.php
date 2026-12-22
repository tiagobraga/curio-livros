<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BookReview;
use App\Models\Library;
use App\Models\Loan;
use App\Models\LocalCopy;
use App\Models\User;
use App\Models\UserReading;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

class LoanController extends Controller
{
    /**
     * Display a listing of the loans.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->isLibraryUser()) {
            $loans = Loan::with(['localCopy.centralItem', 'localCopy.library', 'attendant'])
                ->where('user_id', $user->id)
                ->orderBy('loan_date', 'desc')
                ->paginate(15)
                ->withQueryString();

            $itemIds = $loans->getCollection()
                ->map(fn ($l) => $l->localCopy?->central_item_id)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $userReviews = !empty($itemIds)
                ? BookReview::where('user_id', $user->id)->whereIn('central_item_id', $itemIds)->get()->keyBy('central_item_id')
                : collect();

            $userReadings = !empty($itemIds)
                ? UserReading::where('user_id', $user->id)->whereIn('central_item_id', $itemIds)->get()->keyBy('central_item_id')
                : collect();

            return view('loans.my_loans', compact('loans', 'userReviews', 'userReadings'));
        }

        if (!$user->isAttendant() && !$user->isCurator()) {
            abort(403, 'Acesso negado.');
        }

        $search = $request->input('search');
        $statusFilter = $request->input('status');
        if (is_null($statusFilter) || $statusFilter === '') {
            $statusFilter = 'active';
        }
        $libraryFilter = $request->input('library_id');

        // Obter a lista de bibliotecas permitidas para o filtro (apenas onde é gestor ou atendente)
        $libraries = $user->getStaffLibraries();
        $allowedLibraryIds = $user->getStaffLibraryIds();

        $query = Loan::with(['localCopy.centralItem', 'user', 'attendant']);

        // Se o atendente for associado a bibliotecas específicas, filtra os empréstimos dessas bibliotecas
        if (!$user->isCurator()) {
            $query->whereHas('localCopy', function($q) use ($allowedLibraryIds) {
                $q->whereIn('library_id', $allowedLibraryIds);
            });
        }

        // Aplica o filtro de biblioteca selecionada se for válida
        if ($libraryFilter && in_array($libraryFilter, $allowedLibraryIds)) {
            $query->whereHas('localCopy', function($q) use ($libraryFilter) {
                $q->where('library_id', $libraryFilter);
            });
            $scopedLibraryIds = [$libraryFilter];
        } else {
            $scopedLibraryIds = $allowedLibraryIds;
        }

        // Filtro de Busca (case e accent-insensitive no PostgreSQL, fallback portável no SQLite)
        if ($search) {
            $isPgsql = DB::getDriverName() === 'pgsql';
            $query->where(function ($q) use ($search, $isPgsql) {
                if ($isPgsql) {
                    $q->whereHas('localCopy.centralItem', function ($sub) use ($search) {
                        $sub->whereRaw('unaccent(title) ILIKE unaccent(?)', ["%{$search}%"])
                            ->orWhereRaw('isbn ILIKE ?', ["%{$search}%"]);
                    })->orWhereHas('user', function ($sub) use ($search) {
                        $sub->whereRaw('unaccent(name) ILIKE unaccent(?)', ["%{$search}%"])
                            ->orWhereRaw('email ILIKE ?', ["%{$search}%"]);
                    });
                } else {
                    $like = '%' . mb_strtolower($search) . '%';
                    $q->whereHas('localCopy.centralItem', function ($sub) use ($like) {
                        $sub->whereRaw('LOWER(title) LIKE ?', [$like])
                            ->orWhereRaw("LOWER(COALESCE(isbn, '')) LIKE ?", [$like]);
                    })->orWhereHas('user', function ($sub) use ($like) {
                        $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
                    });
                }
            });
        }

        // Filtro de Status
        if ($statusFilter === 'active') {
            $query->active();
        } elseif ($statusFilter === 'late') {
            $query->late();
        } elseif ($statusFilter === 'returned') {
            $query->whereNotNull('return_date');
        }

        $loans = $query->orderBy('loan_date', 'desc')->paginate(15)->withQueryString();

        // Estatísticas de circulação sob o escopo selecionado
        $totalBooks = LocalCopy::whereIn('library_id', $scopedLibraryIds)->sum('quantity');
        $activeLoansCount = Loan::active()
            ->whereHas('localCopy', function($q) use ($scopedLibraryIds) {
                $q->whereIn('library_id', $scopedLibraryIds);
            })->count();
        $lateLoansCount = Loan::late()
            ->whereHas('localCopy', function($q) use ($scopedLibraryIds) {
                $q->whereIn('library_id', $scopedLibraryIds);
            })->count();
        $recentLoansCount = Loan::where('loan_date', '>=', now()->subDays(30))
            ->whereHas('localCopy', function($q) use ($scopedLibraryIds) {
                $q->whereIn('library_id', $scopedLibraryIds);
            })->count();

        return view('loans.index', compact(
            'loans', 'search', 'statusFilter', 'libraries', 'libraryFilter',
            'totalBooks', 'activeLoansCount', 'lateLoansCount', 'recentLoansCount'
        ));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        if (!$user->isAttendant() && !$user->isCurator()) {
            abort(403, 'Acesso negado.');
        }

        $associatedLibraryIds = $user->getStaffLibraryIds();
        $staffLibraries = $user->getStaffLibraries();

        // Qualquer usuário vinculado às unidades (leitores, gestores de outra biblioteca, atendentes) pode pegar livros emprestados
        $readersQuery = User::with('libraries:id,name')
            ->withCount([
                'loans as active_loans_count' => fn ($q) => $q->active(),
                'loans as overdue_loans_count' => fn ($q) => $q->late(),
            ]);
        if (!$user->isCurator()) {
            $readersQuery->where(function ($q) use ($associatedLibraryIds) {
                $q->whereHas('libraries', function ($sub) use ($associatedLibraryIds) {
                    $sub->whereIn('libraries.id', $associatedLibraryIds);
                })->orWhereIn('id', Library::whereIn('id', $associatedLibraryIds)->whereNotNull('owner_id')->pluck('owner_id'));
            });
        }
        $readers = $readersQuery->orderBy('name', 'asc')->get();

        // Lista cópias locais dessas unidades (com contagem de empréstimos ativos sem N+1)
        $localCopiesQuery = LocalCopy::with(['centralItem', 'library'])
            ->where('status', '!=', 'unavailable')
            ->withCount(['loans as active_loans_count' => function ($q) {
                $q->active();
            }]);
        if (!$user->isCurator()) {
            $localCopiesQuery->whereIn('library_id', $associatedLibraryIds);
        }
        $localCopies = $localCopiesQuery->get();

        // Filtra quais cópias realmente possuem exemplares disponíveis fisicamente
        $availableCopies = $localCopies->filter(function ($copy) {
            return $copy->centralItem && $copy->active_loans_count < $copy->quantity;
        })->values();

        $preselectedCopyId = null;
        if ($request->filled('copy_id')) {
            $candidate = $availableCopies->firstWhere('id', (int) $request->query('copy_id'));
            $preselectedCopyId = $candidate?->id;
        } elseif ($request->filled('book_id')) {
            $candidate = $availableCopies->firstWhere('central_item_id', (int) $request->query('book_id'));
            $preselectedCopyId = $candidate?->id;
        }

        // Sugestão de data de devolução: 14 dias a partir de hoje
        $defaultDueDate = Carbon::today()->addDays(14)->format('Y-m-d');

        return view('loans.create', compact('readers', 'availableCopies', 'defaultDueDate', 'staffLibraries', 'preselectedCopyId'));
    }

    /**
     * Store a newly created loan in storage.
     */
    public function store(Request $request)
    {
        $attendant = Auth::user();
        if (!$attendant->isAttendant() && !$attendant->isCurator()) {
            abort(403, 'Acesso negado.');
        }

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'local_copy_id' => 'required|exists:local_copies,id',
            'due_date' => 'required|date|after_or_equal:today',
            'notes' => 'nullable|string|max:500',
            'confirm_duplicate_loan' => 'nullable|boolean',
        ]);

        $reader = User::findOrFail($validated['user_id']);
        $copyPreview = LocalCopy::with(['library', 'centralItem'])->findOrFail($validated['local_copy_id']);

        // Verifica se a cópia e o leitor pertencem ESPECIFICAMENTE à biblioteca do exemplar
        if (!$attendant->isCurator()) {
            $associatedLibraryIds = $attendant->getStaffLibraryIds();

            if (!in_array($copyPreview->library_id, $associatedLibraryIds)) {
                abort(403, 'Você não tem permissão para emprestar exemplares de outras bibliotecas.');
            }

            $readerLinkedToCopyLibrary = $reader->libraries()
                ->where('libraries.id', $copyPreview->library_id)
                ->exists()
                || (int) ($copyPreview->library?->owner_id ?? 0) === (int) $reader->id;

            if (!$readerLinkedToCopyLibrary) {
                return back()->withErrors(['user_id' => __('O leitor selecionado deve estar vinculado à unidade :library.', ['library' => $copyPreview->library->name])])->withInput();
            }
        }

        // Verifica disponibilidade, concorrência e empréstimo duplicado em transação
        $result = DB::transaction(function () use ($copyPreview, $reader, $attendant, $validated, $request) {
            $copy = LocalCopy::where('id', $copyPreview->id)->lockForUpdate()->firstOrFail();

            if ($copy->status === 'unavailable') {
                return ['error' => 'Este exemplar está marcado como indisponível na unidade no momento.'];
            }

            $activeLoansCount = Loan::where('local_copy_id', $copy->id)->active()->count();
            if ($activeLoansCount >= $copy->quantity) {
                return ['error' => 'Não há exemplares disponíveis deste livro no momento. Todos estão emprestados.'];
            }

            $hasSameBookActive = Loan::where('user_id', $reader->id)
                ->active()
                ->whereHas('localCopy', function ($q) use ($copy) {
                    $q->where('central_item_id', $copy->central_item_id)
                        ->where('library_id', $copy->library_id);
                })
                ->exists();

            if ($hasSameBookActive && !$request->boolean('confirm_duplicate_loan')) {
                return ['duplicate_warning' => __('Este leitor já está com um exemplar de ":title" emprestado nesta unidade. Confirme para registrar outro empréstimo.', ['title' => $copy->centralItem?->title ?? ''])];
            }

            $loan = Loan::create([
                'local_copy_id' => $copy->id,
                'user_id' => $reader->id,
                'attendant_id' => $attendant->id,
                'loan_date' => Carbon::today(),
                'due_date' => $validated['due_date'],
                'status' => 'borrowed',
                'renewals_count' => 0,
                'notes' => isset($validated['notes']) ? (trim($validated['notes']) ?: null) : null,
            ]);

            $copy->syncStatus();

            return ['loan' => $loan];
        });

        if (!empty($result['error'])) {
            return back()->with('error', $result['error'])->withInput();
        }

        if (!empty($result['duplicate_warning'])) {
            return back()->with('duplicate_loan_warning', $result['duplicate_warning'])->withInput();
        }

        /** @var Loan $loan */
        $loan = $result['loan']->load(['localCopy.centralItem', 'localCopy.library', 'user']);

        // Enviar e-mail apenas para contas com e-mail real
        if (!str_ends_with(strtolower($reader->email), '@local.biblio.invalid')) {
            try {
                \Mail::to($reader->email)->send(new \App\Mail\BookBorrowedMail($loan));
            } catch (\Exception $e) {
                \Log::error('Erro ao enviar e-mail de empréstimo: ' . $e->getMessage());
            }
        }

        $redirect = redirect()->route('loans.index')->with('success', 'Empréstimo registrado com sucesso!');

        if (!empty($reader->phone)) {
            $redirect->with('last_loan_whatsapp', $this->buildLoanWhatsAppPayload($loan, 'created'));
        }

        return $redirect;
    }

    /**
     * Quick-create a reader directly from the loan registration screen.
     */
    public function quickCreateReader(Request $request)
    {
        $staff = Auth::user();
        if (!$staff->isAttendant() && !$staff->isCurator()) {
            abort(403, __('Acesso negado.'));
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'library_id' => 'required|integer|exists:libraries,id',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255|unique:users,email',
        ]);

        $libraryId = (int) $validated['library_id'];
        if (!$staff->isCurator() && !in_array($libraryId, $staff->getStaffLibraryIds())) {
            abort(403, __('Acesso negado. Você não pode cadastrar leitores nesta unidade.'));
        }

        $hasRealEmail = !empty($validated['email']);
        $email = $hasRealEmail
            ? strtolower(trim($validated['email']))
            : 'leitor+' . Str::lower(Str::random(10)) . '@local.biblio.invalid';
        $plainPassword = Str::random(10);

        $reader = User::create([
            'name' => trim($validated['name']),
            'email' => $email,
            'phone' => !empty($validated['phone']) ? trim($validated['phone']) : null,
            'password' => Hash::make($plainPassword),
            'role' => 'user',
        ]);

        $reader->libraries()->attach($libraryId, ['role' => 'user']);

        if ($hasRealEmail) {
            try {
                \Mail::to($reader->email)->send(new \App\Mail\UserCreatedMail($reader, $plainPassword));
            } catch (\Exception $e) {
                \Log::error('Erro ao enviar e-mail de boas-vindas (cadastro rápido): ' . $e->getMessage());
            }
        }

        return response()->json([
            'id' => $reader->id,
            'name' => $reader->name,
            'email' => $reader->email,
            'phone' => $reader->phone,
            'is_placeholder_email' => !$hasRealEmail,
            'library_ids' => [$libraryId],
            'active_loans_count' => 0,
            'overdue_loans_count' => 0,
        ], 201);
    }

    /**
     * Renew (extend due date) of an active loan.
     */
    public function renewLoan(Request $request, $id)
    {
        $attendant = Auth::user();
        if (!$attendant->isAttendant() && !$attendant->isCurator()) {
            abort(403, __('Acesso negado.'));
        }

        $loan = Loan::with(['localCopy.centralItem', 'localCopy.library', 'user'])->findOrFail($id);

        if (!$attendant->isCurator() && !in_array($loan->localCopy->library_id, $attendant->getStaffLibraryIds())) {
            abort(403, __('Acesso negado.'));
        }

        if ($loan->return_date) {
            return redirect()->route('loans.index')->with('error', __('Não é possível renovar um empréstimo já devolvido.'));
        }

        $validated = $request->validate([
            'days' => 'nullable|integer|min:1|max:90',
            'due_date' => 'nullable|date|after_or_equal:today',
        ]);

        if (!empty($validated['due_date'])) {
            $newDueDate = Carbon::parse($validated['due_date'])->startOfDay();
        } elseif (!empty($validated['days'])) {
            $base = $loan->due_date->gt(Carbon::today()) ? $loan->due_date->copy() : Carbon::today();
            $newDueDate = $base->addDays((int) $validated['days']);
        } else {
            return redirect()->back()->with('error', __('Informe a nova data ou quantidade de dias para renovar.'));
        }

        $loan->update([
            'due_date' => $newDueDate->toDateString(),
            'renewals_count' => ((int) $loan->renewals_count) + 1,
            'status' => 'borrowed',
        ]);

        $redirect = redirect()->back()->with(
            'success',
            __('Empréstimo renovado até :date!', ['date' => $newDueDate->format('d/m/Y')])
        );

        if (!empty($loan->user?->phone)) {
            $redirect->with('last_loan_whatsapp', $this->buildLoanWhatsAppPayload($loan->fresh(['localCopy.centralItem', 'localCopy.library', 'user']), 'renewed'));
        }

        return $redirect;
    }

    /**
     * Undo an accidental book return and reopen the loan.
     */
    public function reopenLoan($id)
    {
        $attendant = Auth::user();
        if (!$attendant->isAttendant() && !$attendant->isCurator()) {
            abort(403, __('Acesso negado.'));
        }

        $loan = Loan::with('localCopy')->findOrFail($id);

        if (!$attendant->isCurator() && !in_array($loan->localCopy->library_id, $attendant->getStaffLibraryIds())) {
            abort(403, __('Acesso negado.'));
        }

        if (!$loan->return_date) {
            return redirect()->back()->with('error', __('Este empréstimo já está em aberto.'));
        }

        $copy = $loan->localCopy;
        if ($copy->status === 'unavailable') {
            return redirect()->back()->with('error', __('Este exemplar está marcado como indisponível na unidade.'));
        }

        $activeLoansCount = Loan::where('local_copy_id', $copy->id)->active()->count();
        if ($activeLoansCount >= $copy->quantity) {
            return redirect()->back()->with('error', __('Não há saldo disponível para reabrir este empréstimo.'));
        }

        $loan->update([
            'return_date' => null,
            'status' => 'borrowed',
        ]);
        $copy->syncStatus();

        return redirect()->back()->with('success', __('Devolução desfeita. Empréstimo reaberto com sucesso.'));
    }

    /**
     * Cancel (soft delete) an active loan recorded by mistake.
     */
    public function destroy($id)
    {
        $attendant = Auth::user();
        if (!$attendant->isAttendant() && !$attendant->isCurator()) {
            abort(403, __('Acesso negado.'));
        }

        $loan = Loan::with('localCopy')->findOrFail($id);

        if (!$attendant->isCurator() && !in_array($loan->localCopy->library_id, $attendant->getStaffLibraryIds())) {
            abort(403, __('Acesso negado.'));
        }

        if ($loan->return_date) {
            return redirect()->back()->with('error', __('Não é possível cancelar um empréstimo já devolvido.'));
        }

        $copy = $loan->localCopy;
        $loan->delete();
        $copy->syncStatus();

        return redirect()->back()->with('success', __('Empréstimo cancelado com sucesso e exemplar liberado novamente.'));
    }

    /**
     * Build a ready-to-send WhatsApp message link for loan receipts or renewals.
     *
     * @return array{reader_name: string, phone: string, whatsapp_url: string, book_title: string}
     */
    private function buildLoanWhatsAppPayload(Loan $loan, string $event = 'created'): array
    {
        $phoneDigits = preg_replace('/\D+/', '', (string) ($loan->user->phone ?? '')) ?? '';
        if (strlen($phoneDigits) === 10 || strlen($phoneDigits) === 11) {
            $phoneDigits = '55' . $phoneDigits;
        }

        $bookTitle = $loan->localCopy?->centralItem?->title ?? '';
        $libraryName = $loan->localCopy?->library?->name ?? 'Biblió';
        $dueFormatted = $loan->due_date->format('d/m/Y');

        if ($event === 'renewed') {
            $message = "Olá, {$loan->user->name}! Confirmamos a renovação do empréstimo de \"{$bookTitle}\" na {$libraryName}. Nova data combinada de devolução: {$dueFormatted}. Boa leitura!";
        } elseif ($event === 'overdue') {
            $message = "Olá, {$loan->user->name}! Passando para lembrar com carinho do livro \"{$bookTitle}\" ({$libraryName}), cuja data combinada foi {$dueFormatted}. Quando puder devolver ou se quiser renovar o prazo, é só avisar!";
        } else {
            $message = "Olá, {$loan->user->name}! Registramos o empréstimo de \"{$bookTitle}\" na {$libraryName}. Data combinada para devolução: {$dueFormatted}. Boa leitura!";
        }

        return [
            'reader_name' => (string) $loan->user->name,
            'phone' => $phoneDigits,
            'whatsapp_url' => ($phoneDigits !== '' ? "https://wa.me/{$phoneDigits}" : 'https://wa.me/') . '?text=' . rawurlencode($message),
            'book_title' => $bookTitle,
        ];
    }

    /**
     * Mark the loan as returned.
     */
    public function returnLoan($id)
    {
        $attendant = Auth::user();
        if (!$attendant->isAttendant() && !$attendant->isCurator()) {
            abort(403, 'Acesso negado.');
        }

        $loan = Loan::findOrFail($id);

        // Verifica se pertence à biblioteca do atendente
        if (!$attendant->isCurator()) {
            $associatedLibraryIds = $attendant->getStaffLibraryIds();
            if (!in_array($loan->localCopy->library_id, $associatedLibraryIds)) {
                abort(403, 'Acesso negado.');
            }
        }

        if ($loan->return_date) {
            return redirect()->route('loans.index')->with('error', 'Este empréstimo já foi devolvido anteriormente.');
        }

        $loan->update([
            'return_date' => Carbon::today(),
            'status' => 'returned',
        ]);

        $loan->localCopy->syncStatus();

        // Enviar e-mail de notificação de devolução
        try {
            \Mail::to($loan->user->email)->send(new \App\Mail\BookReturnedMail($loan));
        } catch (\Exception $e) {
            \Log::error('Erro ao enviar e-mail de devolução: ' . $e->getMessage());
        }

        return redirect()->route('loans.index')->with('success', 'Livro devolvido com sucesso!');
    }
}
