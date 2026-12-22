@extends('layouts.app')

@php
    $user = Auth::user();
    $isPersonalMode = $user->isPersonalLibraryMode();
    $waReceipt = session('last_loan_whatsapp');
@endphp

@section('title', __('Empréstimos'))

@section('content')
<div class="space-y-5">
    <x-ui.page-header
        :title="$isPersonalMode ? __('Empréstimos') : __('Circulação & Empréstimos')"
        :subtitle="$isPersonalMode ? __('Acompanhe com quem estão seus livros e envie lembretes amigáveis.') : __('Gerencie a saída, renovação e devolução de livros das unidades físicas.')"
    >
        <x-slot:actions>
            <x-ui.button variant="primary" size="sm" :href="route('loans.create')">
                + {{ __('Novo Empréstimo') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if($waReceipt)
        <x-ui.alert type="success">
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <span>{{ __('Deseja enviar o comprovante para :name pelo WhatsApp?', ['name' => $waReceipt['reader_name']]) }}</span>
                <x-ui.button variant="whatsapp" size="xs" :href="$waReceipt['whatsapp_url']" target="_blank" rel="noopener noreferrer">
                    {{ __('Enviar no WhatsApp') }}
                </x-ui.button>
            </div>
        </x-ui.alert>
    @endif

    <!-- Compact Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <x-ui.stat-card :label="__('Exemplares')" :value="$totalBooks" tone="primary" />
        <x-ui.stat-card :label="__('Emprestados')" :value="$activeLoansCount" tone="info" />
        <x-ui.stat-card :label="__('Atrasados')" :value="$lateLoansCount" :tone="$lateLoansCount > 0 ? 'danger' : 'neutral'" />
        <x-ui.stat-card :label="__('Últimos 30 dias')" :value="$recentLoansCount" />
    </div>

    <!-- Search & Barcode Return Scanner -->
    <x-ui.card padding="sm" class="space-y-3">
        <form action="{{ route('loans.index') }}" method="GET" class="flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center">
            @if($statusFilter)
                <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif
            @if($libraries->count() > 1 || $user->isCurator())
                <x-ui.select id="library_id" name="library_id" class="sm:w-52">
                    <option value="">{{ __('Todas as unidades') }}</option>
                    @foreach($libraries as $lib)
                        <option value="{{ $lib->id }}" {{ $libraryFilter == $lib->id ? 'selected' : '' }}>{{ $lib->name }}</option>
                    @endforeach
                </x-ui.select>
            @endif
            <div class="relative flex-1">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <x-ui.input type="text" id="search" name="search" value="{{ $search }}"
                    :placeholder="__('Buscar livro, amigo ou ISBN...')" class="pl-10" />
            </div>
            <div class="flex gap-2">
                <x-ui.button type="button" id="loan-scan-btn" variant="secondary" size="md">{{ __('ISBN') }}</x-ui.button>
                <x-ui.button type="button" id="loan-stop-scan-btn" variant="danger-outline" size="md" class="hidden">{{ __('Parar') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="md" class="flex-1 sm:flex-initial">{{ __('Filtrar') }}</x-ui.button>
                @if($libraryFilter || $search)
                    <x-ui.button variant="ghost" size="md" :href="route('loans.index', ['status' => $statusFilter])">{{ __('Limpar') }}</x-ui.button>
                @endif
            </div>
        </form>

        <div id="loan-scanner-error-box" class="hidden rounded-xl p-2.5 text-xs bg-red-50 border border-red-200 text-red-800">
            <span id="loan-scanner-error-text"></span>
        </div>
        <div id="loan-scanner-container" class="hidden overflow-hidden rounded-2xl border border-border-subtle bg-black max-w-md">
            <video id="loan-scanner-video" class="w-full max-h-56 object-cover block" playsinline webkit-playsinline muted autoplay></video>
            <div class="p-2 bg-surface flex items-center justify-between gap-2 text-xs text-ink-secondary">
                <span id="loan-scanner-status-text"></span>
                <div id="loan-camera-select-wrapper" class="hidden">
                    <select id="loan-camera-select" class="bg-surface-subtle border border-border-subtle rounded px-2 py-0.5 text-xs"></select>
                </div>
                <button type="button" id="loan-torch-btn" class="hidden px-2 py-0.5 rounded border border-border-subtle text-xs cursor-pointer">{{ __('Lanterna') }}</button>
            </div>
        </div>
    </x-ui.card>

    <!-- Status Filter Pills -->
    <x-ui.filter-pills>
        @foreach([
            'active' => __('Emprestados'),
            'late' => __('Atrasados'),
            'returned' => __('Devolvidos'),
            'all' => __('Todos'),
        ] as $stKey => $stLabel)
            <a href="{{ route('loans.index', ['status' => $stKey, 'search' => $search, 'library_id' => $libraryFilter]) }}"
               class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap transition {{ ($statusFilter === $stKey || ($stKey === 'all' && !$statusFilter)) ? 'bg-primary text-white border-primary' : 'bg-surface text-ink-secondary border-border-subtle hover:border-border-strong' }}">
                {{ $stLabel }}
            </a>
        @endforeach
    </x-ui.filter-pills>

    @if($loans->isEmpty())
        <x-ui.empty-state
            :title="__('Nenhum empréstimo registrado')"
            :description="__('Nenhum registro corresponde aos filtros selecionados.')"
        >
            <x-slot:actions>
                <x-ui.button variant="primary" size="sm" :href="route('loans.create')">
                    + {{ __('Registrar empréstimo') }}
                </x-ui.button>
            </x-slot:actions>
        </x-ui.empty-state>
    @else
        <!-- Mobile Cards (< md) -->
        <div class="space-y-3 md:hidden">
            @foreach($loans as $loan)
                @php
                    $isOverdue = $loan->isOverdue();
                    $isDueToday = $loan->isDueToday();
                    $phoneDigits = preg_replace('/\D+/', '', (string) ($loan->user?->phone ?? '')) ?? '';
                    if (strlen($phoneDigits) === 10 || strlen($phoneDigits) === 11) {
                        $phoneDigits = '55' . $phoneDigits;
                    }
                    $waMsg = $isOverdue
                        ? "Olá, {$loan->user->name}! Passando para lembrar com carinho do livro \"{$loan->localCopy->centralItem->title}\" ({$loan->localCopy->library->name}), com data combinada em {$loan->due_date->format('d/m/Y')}. Quando puder devolver ou se quiser renovar, é só avisar!"
                        : "Olá, {$loan->user->name}! Lembrete amigável sobre o livro \"{$loan->localCopy->centralItem->title}\" ({$loan->localCopy->library->name}), previsto para devolução em {$loan->due_date->format('d/m/Y')}. Boa leitura!";
                    $waUrl = $phoneDigits !== '' ? "https://wa.me/{$phoneDigits}?text=" . rawurlencode($waMsg) : null;
                    $cover = $loan->localCopy->centralItem->metadata['cover_url'] ?? null;
                @endphp
                <x-ui.card padding="sm" class="space-y-3 {{ $isOverdue ? 'border-red-200 bg-red-50/30' : '' }}">
                    <div class="flex gap-3 items-start">
                        <x-ui.book-cover :src="$cover" :alt="$loan->localCopy->centralItem->title" size="xs" />
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('catalog.show', $loan->localCopy->centralItem->id) }}" class="font-bold text-sm text-ink hover:text-primary line-clamp-2 leading-snug">
                                    {{ $loan->localCopy->centralItem->title }}
                                </a>
                                @if($loan->return_date)
                                    <x-ui.badge tone="success" size="xs">{{ __('Devolvido') }}</x-ui.badge>
                                @elseif($isOverdue)
                                    <x-ui.badge tone="danger" size="xs">{{ __('Atrasado') }}</x-ui.badge>
                                @elseif($isDueToday)
                                    <x-ui.badge tone="warning" size="xs">{{ __('Vence hoje') }}</x-ui.badge>
                                @else
                                    <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                @endif
                            </div>
                            <p class="text-xs font-semibold text-ink-secondary truncate">{{ $loan->user->name }}</p>
                            <p class="text-[11px] text-ink-muted">
                                {{ __('Prazo:') }} <strong class="{{ $isOverdue ? 'text-red-600' : 'text-ink-secondary' }}">{{ $loan->due_date->format('d/m/Y') }}</strong>
                                @if($loan->renewals_count > 0)
                                    · {{ $loan->renewals_count }}x {{ __('renov.') }}
                                @endif
                                @if($loan->return_date)
                                    · {{ __('Devolvido em') }} {{ $loan->return_date->format('d/m/Y') }}
                                @endif
                            </p>
                            @if($loan->notes)
                                <p class="text-[11px] text-ink-muted italic">{{ $loan->notes }}</p>
                            @endif
                        </div>
                    </div>

                    @if(!$loan->return_date)
                        <div class="flex flex-wrap gap-2 pt-2 border-t border-border-subtle/70">
                            <form action="{{ route('loans.return', $loan->id) }}" method="POST" class="flex-1 min-w-[110px]">
                                @csrf
                                <x-ui.button type="submit" variant="primary" size="sm" :full-width="true"
                                    onclick="return confirm('{{ __('Deseja confirmar a devolução deste exemplar?') }}')">
                                    {{ __('Devolver') }}
                                </x-ui.button>
                            </form>
                            <x-ui.button type="button" variant="secondary" size="sm"
                                onclick="openRenewModal({{ $loan->id }}, @js($loan->localCopy->centralItem->title), '{{ $loan->due_date->format('Y-m-d') }}')">
                                {{ __('Renovar') }}
                            </x-ui.button>
                            @if($waUrl)
                                <x-ui.button variant="whatsapp" size="sm" :href="$waUrl" target="_blank" rel="noopener noreferrer">
                                    WhatsApp
                                </x-ui.button>
                            @endif
                            <form action="{{ route('loans.destroy', $loan->id) }}" method="POST" class="inline">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger-outline" size="sm"
                                    onclick="return confirm('{{ __('Deseja cancelar este empréstimo registrado por engano?') }}')">
                                    {{ __('Cancelar') }}
                                </x-ui.button>
                            </form>
                        </div>
                    @else
                        <div class="pt-2 border-t border-border-subtle/70 flex justify-end">
                            <form action="{{ route('loans.reopen', $loan->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" onclick="return confirm('{{ __('Deseja desfazer esta devolução e reabrir o empréstimo?') }}')"
                                    class="text-xs text-ink-muted hover:text-primary font-semibold underline underline-offset-2 cursor-pointer">
                                    {{ __('Desfazer devolução') }}
                                </button>
                            </form>
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>

        <!-- Desktop Table (md+) -->
        <x-ui.card padding="md" class="hidden md:block">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-border-subtle text-ink-muted text-xs uppercase tracking-wider font-bold">
                            <th class="py-3 px-3">{{ __('Livro') }}</th>
                            <th class="py-3 px-3">{{ $isPersonalMode ? __('Amigo / Leitor') : __('Leitor') }}</th>
                            <th class="py-3 px-3">{{ __('Empréstimo') }}</th>
                            <th class="py-3 px-3">{{ __('Data Limite') }}</th>
                            <th class="py-3 px-3">{{ __('Devolução') }}</th>
                            <th class="py-3 px-3">{{ __('Status') }}</th>
                            <th class="py-3 px-3 text-right">{{ __('Ação') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle/60 text-sm">
                        @foreach($loans as $loan)
                            @php
                                $isOverdue = $loan->isOverdue();
                                $isDueToday = $loan->isDueToday();
                                $phoneDigits = preg_replace('/\D+/', '', (string) ($loan->user?->phone ?? '')) ?? '';
                                if (strlen($phoneDigits) === 10 || strlen($phoneDigits) === 11) {
                                    $phoneDigits = '55' . $phoneDigits;
                                }
                                $waMsg = $isOverdue
                                    ? "Olá, {$loan->user->name}! Passando para lembrar com carinho do livro \"{$loan->localCopy->centralItem->title}\" ({$loan->localCopy->library->name}), com data combinada em {$loan->due_date->format('d/m/Y')}. Quando puder devolver ou se quiser renovar, é só avisar!"
                                    : "Olá, {$loan->user->name}! Lembrete amigável sobre o livro \"{$loan->localCopy->centralItem->title}\" ({$loan->localCopy->library->name}), previsto para devolução em {$loan->due_date->format('d/m/Y')}. Boa leitura!";
                                $waUrl = $phoneDigits !== '' ? "https://wa.me/{$phoneDigits}?text=" . rawurlencode($waMsg) : null;
                            @endphp
                            <tr class="hover:bg-surface-subtle/60 transition">
                                <td class="py-3 px-3">
                                    <a href="{{ route('catalog.show', $loan->localCopy->centralItem->id) }}" class="font-semibold text-primary hover:underline">{{ $loan->localCopy->centralItem->title }}</a>
                                    <div class="text-[11px] text-ink-muted">{{ $loan->localCopy->library->name }}</div>
                                    @if($loan->notes)
                                        <div class="text-[11px] text-ink-muted italic">{{ $loan->notes }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    @if($user->canEditUser($loan->user))
                                        <a href="{{ route('users.edit', $loan->user->id) }}" class="font-semibold text-ink hover:text-primary hover:underline">{{ $loan->user->name }}</a>
                                    @else
                                        <span class="font-medium text-ink">{{ $loan->user->name }}</span>
                                    @endif
                                    <div class="text-[11px] text-ink-muted">
                                        {{ str_ends_with(strtolower($loan->user->email), '@local.biblio.invalid') ? ($loan->user->phone ?: __('Cadastro rápido')) : $loan->user->email }}
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-xs text-ink-secondary">
                                    {{ $loan->loan_date->format('d/m/Y') }}
                                    <span class="block text-[10px] text-ink-muted">{{ __('por') }} {{ $loan->attendant->name }}</span>
                                </td>
                                <td class="py-3 px-3 text-xs font-semibold {{ $isOverdue ? 'text-red-600' : ($isDueToday ? 'text-amber-700' : 'text-ink-secondary') }}">
                                    {{ $loan->due_date->format('d/m/Y') }}
                                    @if($loan->renewals_count > 0)
                                        <span class="block text-[10px] text-ink-muted font-normal">
                                            {{ $loan->renewals_count }} {{ $loan->renewals_count === 1 ? __('renovação') : __('renovações') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-xs text-ink-muted">{{ $loan->return_date ? $loan->return_date->format('d/m/Y') : '—' }}</td>
                                <td class="py-3 px-3">
                                    @if($loan->return_date)
                                        <x-ui.badge tone="success" size="xs">{{ __('Devolvido') }}</x-ui.badge>
                                    @elseif($isOverdue)
                                        <x-ui.badge tone="danger" size="xs">{{ __('Atrasado') }}</x-ui.badge>
                                    @elseif($isDueToday)
                                        <x-ui.badge tone="warning" size="xs">{{ __('Vence hoje') }}</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    @if(!$loan->return_date)
                                        <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                            <form action="{{ route('loans.return', $loan->id) }}" method="POST" class="inline">
                                                @csrf
                                                <x-ui.button type="submit" variant="primary" size="xs" onclick="return confirm('{{ __('Deseja confirmar a devolução deste exemplar?') }}')">
                                                    {{ __('Devolver') }}
                                                </x-ui.button>
                                            </form>
                                            <x-ui.button type="button" variant="secondary" size="xs"
                                                onclick="openRenewModal({{ $loan->id }}, @js($loan->localCopy->centralItem->title), '{{ $loan->due_date->format('Y-m-d') }}')">
                                                {{ __('Renovar') }}
                                            </x-ui.button>
                                            @if($waUrl)
                                                <x-ui.button variant="whatsapp" size="xs" :href="$waUrl" target="_blank" rel="noopener noreferrer">
                                                    WhatsApp
                                                </x-ui.button>
                                            @endif
                                            <form action="{{ route('loans.destroy', $loan->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button type="submit" variant="danger-outline" size="xs" onclick="return confirm('{{ __('Deseja cancelar este empréstimo registrado por engano?') }}')">
                                                    {{ __('Cancelar') }}
                                                </x-ui.button>
                                            </form>
                                        </div>
                                    @else
                                        <form action="{{ route('loans.reopen', $loan->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" onclick="return confirm('{{ __('Deseja desfazer esta devolução e reabrir o empréstimo?') }}')"
                                                class="text-xs text-ink-muted hover:text-primary font-semibold underline underline-offset-2 cursor-pointer">
                                                {{ __('Desfazer devolução') }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <div class="pt-1">
            {{ $loans->links() }}
        </div>
    @endif
</div>

<!-- Renew Loan Modal (Bottom-sheet on mobile, centered on desktop) -->
<x-ui.modal id="renew-loan-modal" heading-id="renew-modal-heading" max-width="max-w-sm">
    <div class="space-y-4">
        <div class="flex items-start justify-between gap-2 pb-3 border-b border-border-subtle">
            <div class="min-w-0">
                <h3 id="renew-modal-heading" class="text-base font-bold text-ink">{{ __('Renovar Empréstimo') }}</h3>
                <p id="renew-book-title" class="text-xs text-ink-muted truncate mt-0.5"></p>
            </div>
            <button type="button" onclick="closeRenewModal()" aria-label="{{ __('Fechar') }}" class="text-ink-muted hover:text-ink p-1 text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <div class="grid grid-cols-3 gap-2">
            @foreach([7, 14, 30] as $days)
                <form method="POST" action="" class="renew-quick-form">
                    @csrf
                    <input type="hidden" name="days" value="{{ $days }}">
                    <x-ui.button type="submit" variant="success-outline" size="sm" :full-width="true">
                        +{{ $days }}d
                    </x-ui.button>
                </form>
            @endforeach
        </div>

        <form id="renew-custom-form" method="POST" action="" class="space-y-3 pt-2 border-t border-border-subtle">
            @csrf
            <x-ui.field :label="__('Ou escolha uma nova data')" for="renew_due_date">
                <x-ui.input type="date" id="renew_due_date" name="due_date" min="{{ date('Y-m-d') }}" required />
            </x-ui.field>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="ghost" size="sm" onclick="closeRenewModal()">{{ __('Cancelar') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="sm">{{ __('Salvar prazo') }}</x-ui.button>
            </div>
        </form>
    </div>
</x-ui.modal>
@endsection

@section('scripts')
<script type="application/json" id="loan-scanner-config">@json(['i18n' => ['startingCamera' => __('Iniciando câmera...'), 'scanningHint' => __('Aponte para o código de barras (EAN-13 / ISBN).')]])</script>
@vite('resources/js/loans/scanner.js')
<script>
    function openRenewModal(loanId, bookTitle, currentDue) {
        const url = `/loans/${loanId}/renew`;
        document.getElementById('renew-book-title').textContent = bookTitle;
        document.getElementById('renew-custom-form').action = url;
        document.querySelectorAll('.renew-quick-form').forEach((f) => { f.action = url; });
        document.getElementById('renew_due_date').value = currentDue;
        document.getElementById('renew-loan-modal').classList.remove('hidden');
    }

    function closeRenewModal() {
        document.getElementById('renew-loan-modal').classList.add('hidden');
    }

    document.getElementById('renew-loan-modal')?.addEventListener('click', function (e) {
        if (e.target === this) closeRenewModal();
    });
</script>
@endsection
