<?php

namespace App\Http\Controllers;

use App\Models\BorrowRequest;
use App\Models\Library;
use App\Models\Loan;
use App\Models\LocalCopy;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BorrowRequestController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $staffLibraryIds = $user->getStaffLibraryIds();

        $receivedRequests = !empty($staffLibraryIds)
            ? BorrowRequest::with(['localCopy.centralItem', 'library', 'requester', 'loan'])
                ->whereIn('library_id', $staffLibraryIds)
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->latest()
                ->get()
            : collect();

        $sentRequests = BorrowRequest::with(['localCopy.centralItem', 'library', 'responder', 'loan'])
            ->where('requester_id', $user->id)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        return view('social.borrow_requests', compact('receivedRequests', 'sentRequests'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'local_copy_id' => 'required|integer|exists:local_copies,id',
            'message' => 'nullable|string|max:300',
        ]);

        $copy = LocalCopy::with(['library', 'centralItem'])->findOrFail((int) $validated['local_copy_id']);
        $library = $copy->library;

        if (!$library || !$library->is_active) {
            return redirect()->back()->with('error', __('Esta biblioteca não está aceitando pedidos no momento.'));
        }

        $isMemberOfLibrary = $user->libraries()->where('libraries.id', $library->id)->exists();
        if (!$library->is_public_page && !$isMemberOfLibrary) {
            abort(403, __('Esta estante não é pública.'));
        }

        if ($user->isAttendantOf($library->id) && !$user->isCurator()) {
            return redirect()->back()->with('error', __('Este exemplar já pertence a uma estante que você gerencia.'));
        }

        if ($copy->status === 'unavailable') {
            return redirect()->back()->with('error', __('Este exemplar está temporariamente indisponível.'));
        }

        $alreadyPending = BorrowRequest::where('local_copy_id', $copy->id)
            ->where('requester_id', $user->id)
            ->where('status', BorrowRequest::STATUS_PENDING)
            ->exists();

        if ($alreadyPending) {
            return redirect()->back()->with('error', __('Você já tem um pedido pendente para este livro.'));
        }

        $borrowRequest = BorrowRequest::create([
            'local_copy_id' => $copy->id,
            'library_id' => $library->id,
            'requester_id' => $user->id,
            'status' => BorrowRequest::STATUS_PENDING,
            'message' => isset($validated['message']) && trim($validated['message']) !== '' ? trim($validated['message']) : null,
        ]);

        // Notify library owner and managers
        $recipientIds = DB::table('library_user')
            ->where('library_id', $library->id)
            ->whereIn('role', ['manager', 'attendant'])
            ->pluck('user_id')
            ->all();
        if ($library->owner_id) {
            $recipientIds[] = $library->owner_id;
        }
        $recipientIds = array_values(array_unique(array_map('intval', $recipientIds)));

        $bookTitle = $copy->centralItem?->title ?? __('Livro');
        foreach ($recipientIds as $recipientId) {
            UserNotification::notify(
                $recipientId,
                $user->id,
                'borrow_request',
                __(':name pediu ":book" emprestado', ['name' => $user->name, 'book' => $bookTitle]),
                $borrowRequest->message,
                route('borrow_requests.index')
            );
        }

        if ($request->wantsJson()) {
            return response()->json(['id' => $borrowRequest->id, 'status' => $borrowRequest->status], 201);
        }

        return redirect()->back()->with('success', __('Pedido enviado! Você será avisado assim que o dono responder.'));
    }

    public function approve(Request $request, BorrowRequest $borrowRequest)
    {
        $user = Auth::user();
        if (!$user->isAttendantOf($borrowRequest->library_id)) {
            abort(403, __('Acesso negado.'));
        }

        $validated = $request->validate([
            'due_date' => 'nullable|date|after_or_equal:today',
            'response_note' => 'nullable|string|max:300',
        ]);

        $error = null;
        $loan = null;

        DB::transaction(function () use ($borrowRequest, $user, $validated, &$error, &$loan) {
            $lockedReq = BorrowRequest::lockForUpdate()->findOrFail($borrowRequest->id);
            if ($lockedReq->status !== BorrowRequest::STATUS_PENDING) {
                $error = __('Este pedido já foi respondido.');
                return;
            }

            $copy = LocalCopy::with('centralItem')->lockForUpdate()->findOrFail($lockedReq->local_copy_id);
            $activeLoansCount = Loan::where('local_copy_id', $copy->id)->active()->count();

            if ($copy->status === 'unavailable' || $activeLoansCount >= (int) $copy->quantity) {
                $error = __('Não há exemplar disponível no momento para aprovar este empréstimo.');
                return;
            }

            // Ensure requester is linked as a reader on the library
            $requester = $lockedReq->requester;
            $requester->libraries()->syncWithoutDetaching([$lockedReq->library_id => ['role' => 'user']]);

            $dueDate = !empty($validated['due_date']) ? $validated['due_date'] : now()->addDays(14)->toDateString();
            $note = isset($validated['response_note']) && trim($validated['response_note']) !== ''
                ? trim($validated['response_note'])
                : $lockedReq->message;

            $loan = Loan::create([
                'local_copy_id' => $copy->id,
                'user_id' => $requester->id,
                'attendant_id' => $user->id,
                'loan_date' => now()->toDateString(),
                'due_date' => $dueDate,
                'notes' => $note,
            ]);

            $copy->syncStatus();

            $lockedReq->update([
                'status' => BorrowRequest::STATUS_APPROVED,
                'response_note' => isset($validated['response_note']) ? trim($validated['response_note']) ?: null : null,
                'responded_by' => $user->id,
                'responded_at' => now(),
                'loan_id' => $loan->id,
            ]);

            UserNotification::notify(
                $requester->id,
                $user->id,
                'borrow_approved',
                __('Pedido aprovado: ":book"', ['book' => $copy->centralItem?->title ?? __('Livro')]),
                __('Devolução combinada até :date.', ['date' => \Carbon\Carbon::parse($dueDate)->format('d/m/Y')]),
                route('loans.index')
            );
        });

        if ($error) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->route('borrow_requests.index')->with('success', __('Pedido aprovado e empréstimo registrado!'));
    }

    public function reject(Request $request, BorrowRequest $borrowRequest)
    {
        $user = Auth::user();
        if (!$user->isAttendantOf($borrowRequest->library_id)) {
            abort(403, __('Acesso negado.'));
        }

        if ($borrowRequest->status !== BorrowRequest::STATUS_PENDING) {
            return redirect()->back()->with('error', __('Este pedido já foi respondido.'));
        }

        $validated = $request->validate([
            'response_note' => 'nullable|string|max:300',
        ]);

        $note = isset($validated['response_note']) && trim($validated['response_note']) !== ''
            ? trim($validated['response_note'])
            : null;

        $borrowRequest->update([
            'status' => BorrowRequest::STATUS_REJECTED,
            'response_note' => $note,
            'responded_by' => $user->id,
            'responded_at' => now(),
        ]);

        $bookTitle = $borrowRequest->localCopy?->centralItem?->title ?? __('Livro');
        UserNotification::notify(
            $borrowRequest->requester_id,
            $user->id,
            'borrow_rejected',
            __('Pedido não aprovado: ":book"', ['book' => $bookTitle]),
            $note,
            route('borrow_requests.index')
        );

        return redirect()->back()->with('success', __('Pedido recusado.'));
    }

    public function cancel(BorrowRequest $borrowRequest)
    {
        $user = Auth::user();
        if ((int) $borrowRequest->requester_id !== (int) $user->id) {
            abort(403, __('Acesso negado.'));
        }

        if ($borrowRequest->status !== BorrowRequest::STATUS_PENDING) {
            return redirect()->back()->with('error', __('Apenas pedidos pendentes podem ser cancelados.'));
        }

        $borrowRequest->update([
            'status' => BorrowRequest::STATUS_CANCELLED,
        ]);

        return redirect()->back()->with('success', __('Pedido cancelado.'));
    }
}
