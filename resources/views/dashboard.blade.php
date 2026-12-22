@extends('layouts.app')

@section('title', __('Início'))

@section('content')
@php
    $user = Auth::user();
    $isReader = $user->isLibraryUser();
    $isPersonal = $isPersonalMode ?? $user->isPersonalLibraryMode();
@endphp

@if($isReader)
    {{-- READER DASHBOARD --}}
    <div class="space-y-6">
        <x-ui.page-header
            :title="__('Olá, :name!', ['name' => $user->name])"
            :subtitle="$library ? __('Você está vinculado à: :name', ['name' => $library->name]) : __('Registre suas leituras e descubra livros das bibliotecas do Biblió.')"
        />

        <!-- Quick Actions -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <x-ui.button variant="primary" :href="route('readings.create')" :full-width="true">
                + {{ __('Registrar leitura') }}
            </x-ui.button>
            <x-ui.button variant="secondary" :href="route('readings.index')" :full-width="true">
                {{ __('Minhas Leituras') }}
            </x-ui.button>
            <x-ui.button variant="secondary" :href="route('catalog.index')" :full-width="true" class="col-span-2 sm:col-span-1">
                {{ __('Explorar acervo') }}
            </x-ui.button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <x-ui.stat-card :label="__('Minhas leituras')" :value="$readingsCount ?? 0" tone="primary" :href="route('readings.index')" />
            <x-ui.stat-card :label="__('Empréstimos ativos')" :value="$myLoans->whereNull('return_date')->count()" tone="info" :href="route('loans.index')" />
            <x-ui.stat-card :label="__('Livros disponíveis')" :value="$totalBooks" class="col-span-2 sm:col-span-1" :href="route('catalog.index')" />
        </div>

        @if(($currentlyReading ?? collect())->isNotEmpty())
            <x-ui.card class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-ink">{{ __('Lendo agora') }}</h2>
                    <a href="{{ route('readings.index') }}" class="text-xs font-semibold text-primary hover:underline">{{ __('Ver todas') }} →</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($currentlyReading as $reading)
                        @php
                            $book = $reading->centralItem;
                            $meta = $book->metadata ?? [];
                        @endphp
                        <a href="{{ route('catalog.show', $book->id) }}" class="flex items-center gap-3 p-3 rounded-2xl border border-border-subtle bg-surface-subtle hover:border-primary/50 transition">
                            <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="xs" />
                            <div class="min-w-0 flex-1 space-y-1">
                                <h3 class="text-sm font-bold text-ink truncate">{{ $book->title }}</h3>
                                <p class="text-xs text-ink-muted truncate">{{ $meta['author'] ?? __('Autor desconhecido') }}</p>
                                @if($reading->sourceLabel())
                                    <x-ui.badge tone="info" size="xs">{{ $reading->sourceLabel() }}</x-ui.badge>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </x-ui.card>
        @endif

        <!-- My Loans -->
        <x-ui.card class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-ink">{{ __('Meus Empréstimos') }}</h2>
                @if($myLoans->isNotEmpty())
                    <a href="{{ route('loans.index') }}" class="text-xs font-semibold text-primary hover:underline">{{ __('Ver todos') }} →</a>
                @endif
            </div>

            @if($myLoans->isEmpty())
                <x-ui.empty-state
                    :title="__('Nenhum empréstimo registrado')"
                    :description="__('Quando pegar livros emprestados na biblioteca, eles aparecerão aqui.')"
                />
            @else
                <!-- Mobile cards -->
                <div class="space-y-3 md:hidden">
                    @foreach($myLoans->take(5) as $loan)
                        <div class="p-3.5 rounded-2xl border border-border-subtle bg-surface-subtle space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('catalog.show', $loan->localCopy->centralItem->id) }}" class="font-bold text-sm text-ink hover:text-primary leading-snug">
                                    {{ $loan->localCopy->centralItem->title }}
                                </a>
                                @if($loan->return_date)
                                    <x-ui.badge tone="success" size="xs">{{ __('Devolvido') }}</x-ui.badge>
                                @elseif($loan->isOverdue())
                                    <x-ui.badge tone="danger" size="xs">{{ __('Atrasado') }}</x-ui.badge>
                                @elseif($loan->isDueToday())
                                    <x-ui.badge tone="warning" size="xs">{{ __('Vence hoje') }}</x-ui.badge>
                                @else
                                    <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                @endif
                            </div>
                            <p class="text-xs text-ink-muted">{{ __('Prazo:') }} <strong class="text-ink-secondary">{{ $loan->due_date->format('d/m/Y') }}</strong></p>
                        </div>
                    @endforeach
                </div>

                <!-- Desktop table -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-border-subtle text-ink-muted text-xs uppercase tracking-wider font-bold">
                                <th class="py-3 px-3">{{ __('Livro') }}</th>
                                <th class="py-3 px-3">{{ __('Data Empréstimo') }}</th>
                                <th class="py-3 px-3">{{ __('Prazo Devolução') }}</th>
                                <th class="py-3 px-3">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/60 text-sm">
                            @foreach($myLoans->take(8) as $loan)
                                <tr class="hover:bg-surface-subtle/60 transition">
                                    <td class="py-3 px-3 font-semibold text-ink">
                                        <a href="{{ route('catalog.show', $loan->localCopy->centralItem->id) }}" class="hover:text-primary hover:underline">
                                            {{ $loan->localCopy->centralItem->title }}
                                        </a>
                                    </td>
                                    <td class="py-3 px-3 text-ink-muted text-xs">{{ $loan->loan_date->format('d/m/Y') }}</td>
                                    <td class="py-3 px-3 text-ink-muted text-xs">{{ $loan->due_date->format('d/m/Y') }}</td>
                                    <td class="py-3 px-3">
                                        @if($loan->return_date)
                                            <x-ui.badge tone="success" size="xs">{{ __('Devolvido') }}</x-ui.badge>
                                        @elseif($loan->isOverdue())
                                            <x-ui.badge tone="danger" size="xs">{{ __('Atrasado') }}</x-ui.badge>
                                        @elseif($loan->isDueToday())
                                            <x-ui.badge tone="warning" size="xs">{{ __('Vence hoje') }}</x-ui.badge>
                                        @else
                                            <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <x-ui.card class="lg:col-span-2 space-y-4">
                <h2 class="text-lg font-bold text-ink">{{ __('Novidades do Acervo') }}</h2>
                @if($recentBooks->isEmpty())
                    <p class="text-sm text-ink-muted text-center py-6">{{ __('Nenhum livro recém-cadastrado na sua unidade.') }}</p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($recentBooks->take(6) as $book)
                            @php $meta = $book->metadata ?? []; @endphp
                            <a href="{{ route('catalog.show', $book->id) }}" class="group space-y-1.5">
                                <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="full" />
                                <h3 class="text-xs font-bold text-ink group-hover:text-primary line-clamp-2 leading-tight">{{ $book->title }}</h3>
                                <p class="text-[11px] text-ink-muted truncate">{{ $meta['author'] ?? '' }}</p>
                            </a>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card class="space-y-4">
                <h2 class="text-lg font-bold text-ink">{{ __('Mais Bem Avaliados') }}</h2>
                @if($topRatedBooks->isEmpty())
                    <p class="text-sm text-ink-muted text-center py-6">{{ __('Nenhum livro avaliado ainda.') }}</p>
                @else
                    <div class="space-y-3">
                        @foreach($topRatedBooks as $book)
                            @php $meta = $book->metadata ?? []; @endphp
                            <a href="{{ route('catalog.show', $book->id) }}" class="flex items-center gap-3 p-2.5 rounded-2xl border border-border-subtle bg-surface-subtle hover:border-primary/40 transition">
                                <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="xs" />
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-xs font-bold text-ink truncate">{{ $book->title }}</h3>
                                    <x-ui.star-rating :rating="$book->reviews_avg_rating ?? 0" size="xs" :show-value="true" class="mt-0.5" />
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>

        <!-- Network Feed Preview (Reader) -->
        <x-ui.card class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-ink">{{ __('Na sua rede') }}</h2>
                <div class="flex items-center gap-3 text-xs font-semibold">
                    <a href="{{ route('explore.index') }}" class="text-ink-muted hover:text-primary">{{ __('Explorar') }}</a>
                    <a href="{{ route('feed.index') }}" class="text-primary hover:underline">{{ __('Ver feed') }} →</a>
                </div>
            </div>
            @if(($networkFeedPreview ?? collect())->isEmpty())
                <p class="text-sm text-ink-muted">{{ __('Siga leitores ou explore clubes para acompanhar novidades por aqui.') }}</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @foreach($networkFeedPreview as $entry)
                        @php $meta = $entry->book->metadata ?? []; @endphp
                        <a href="{{ route('catalog.show', $entry->book->id) }}" class="flex items-center gap-3 p-3 rounded-2xl border border-border-subtle bg-surface-subtle hover:border-primary/40 transition">
                            <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$entry->book->title" size="xs" />
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <p class="text-[11px] text-ink-muted truncate">
                                    <strong class="text-ink">{{ $entry->user->name }}</strong>
                                    @if($entry->type === 'review') {{ __('avaliou') }} @elseif($entry->type === 'reading') {{ __('registrou leitura') }} @else {{ __('adicionou') }} @endif
                                </p>
                                <h3 class="text-xs font-bold text-ink truncate">{{ $entry->book->title }}</h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </div>
@else
    {{-- STAFF / PERSONAL LIBRARY OWNER / CURATOR DASHBOARD --}}
    <div class="space-y-6">
        <x-ui.page-header
            :title="__('Olá, :name!', ['name' => $user->name])"
            :subtitle="$library
                ? ($isPersonal ? __('Sua estante: :name', ['name' => $library->name]) : __('Operando em: :name', ['name' => $library->name]))
                : __('Visão global do sistema e curadoria de acervos.')"
        />

        <!-- Quick Actions -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <x-ui.button variant="primary" :href="route('catalog.create')" :full-width="true">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                </svg>
                {{ __('Escanear livro') }}
            </x-ui.button>

            <x-ui.button variant="secondary" :href="route('readings.create')" :full-width="true">
                + {{ __('Registrar leitura') }}
            </x-ui.button>

            <x-ui.button variant="secondary" :href="route('loans.create')" :full-width="true">
                {{ __('Emprestar livro') }}
            </x-ui.button>

            @if(!empty($primaryPublicLibrary) && !empty($primaryLibraryShareUrl))
                <x-ui.button variant="whatsapp" :full-width="true"
                    onclick="openBiblioShareFromElement(this)"
                    data-share-heading="{{ __('Compartilhar Minha Estante') }}"
                    data-share-title="{{ $primaryPublicLibrary->name }}"
                    data-share-text="{{ $primaryLibraryShareText }}"
                    data-share-url="{{ $primaryLibraryShareUrl }}"
                    data-share-library="{{ $primaryPublicLibrary->name }}">
                    {{ __('Compartilhar estante') }}
                </x-ui.button>
            @elseif(!empty($firstManagedLibrary))
                <x-ui.button variant="subtle" :href="route('libraries.edit', $firstManagedLibrary->id)" :full-width="true">
                    {{ __('Ativar página pública') }}
                </x-ui.button>
            @else
                <x-ui.button variant="subtle" :href="route('catalog.index')" :full-width="true">
                    {{ __('Abrir catálogo') }}
                </x-ui.button>
            @endif
        </div>

        <!-- Actionable Alerts -->
        @if(($pendingBorrowRequestsCount ?? 0) > 0 || ($lateLoansCount ?? 0) > 0 || ($pendingUserRequestsCount ?? 0) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @if(($pendingBorrowRequestsCount ?? 0) > 0)
                    <a href="{{ route('borrow_requests.index') }}" class="block">
                        <x-ui.alert type="info" :title="$pendingBorrowRequestsCount . ' ' . ($pendingBorrowRequestsCount === 1 ? __('pedido de empréstimo pendente') : __('pedidos de empréstimo pendentes'))">
                            {{ __('Leitores da rede solicitaram livros da sua estante. Toque para responder.') }}
                        </x-ui.alert>
                    </a>
                @endif
                @if(($lateLoansCount ?? 0) > 0)
                    <a href="{{ route('loans.index', ['status' => 'late']) }}" class="block">
                        <x-ui.alert type="error" :title="$lateLoansCount . ' ' . ($lateLoansCount === 1 ? __('empréstimo atrasado') : __('empréstimos atrasados'))">
                            {{ __('Toque para revisar e enviar um lembrete amigável pelo WhatsApp.') }}
                        </x-ui.alert>
                    </a>
                @endif
                @if(($pendingUserRequestsCount ?? 0) > 0)
                    <a href="{{ route('users.index') }}" class="block">
                        <x-ui.alert type="warning" :title="$pendingUserRequestsCount . ' ' . ($pendingUserRequestsCount === 1 ? __('solicitação de vínculo pendente') : __('solicitações de vínculo pendentes'))">
                            {{ __('Novos leitores aguardando aprovação para acessar sua estante.') }}
                        </x-ui.alert>
                    </a>
                @endif
            </div>
        @endif

        <!-- Compact Metrics Grid -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <x-ui.stat-card :label="$isPersonal ? __('Na estante') : __('Total de Livros')" :value="$totalBooks" tone="primary" :href="route('catalog.index')" />
            <x-ui.stat-card :label="__('Emprestados')" :value="$activeLoansCount" tone="info" :href="route('loans.index', ['status' => 'active'])" />
            <x-ui.stat-card :label="__('Atrasados')" :value="$lateLoansCount" :tone="$lateLoansCount > 0 ? 'danger' : 'neutral'" :href="route('loans.index', ['status' => 'late'])" />
            @if($isPersonal)
                <x-ui.stat-card :label="__('Minhas leituras')" :value="$readingsCount ?? 0" tone="success" :href="route('readings.index')" />
            @else
                <x-ui.stat-card :label="__('Usuários')" :value="$totalUsers" :href="route('users.index')" />
            @endif
        </div>

        @if($isPersonal)
            {{-- PERSONAL LIBRARY ACTION-FIRST HOME --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <!-- Active Loans (with 1-tap Return & WhatsApp) -->
                <x-ui.card class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-bold text-ink">{{ __('Com quem estão meus livros') }}</h2>
                        <a href="{{ route('loans.index') }}" class="text-xs font-semibold text-primary hover:underline">{{ __('Ver todos') }} →</a>
                    </div>

                    @if(($activeLoansList ?? collect())->isEmpty())
                        <x-ui.empty-state
                            :title="__('Tudo na estante!')"
                            :description="__('Nenhum livro emprestado no momento. Quando emprestar para um amigo, registre aqui para não esquecer.')"
                        >
                            <x-slot:actions>
                                <x-ui.button variant="secondary" size="sm" :href="route('loans.create')">
                                    {{ __('Registrar empréstimo') }}
                                </x-ui.button>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    @else
                        <div class="space-y-3">
                            @foreach($activeLoansList as $loan)
                                @php
                                    $item = $loan->localCopy->centralItem;
                                    $meta = $item->metadata ?? [];
                                    $isOverdue = $loan->isOverdue();
                                    $phoneDigits = preg_replace('/\D+/', '', (string) ($loan->user?->phone ?? '')) ?? '';
                                    if (strlen($phoneDigits) === 10 || strlen($phoneDigits) === 11) {
                                        $phoneDigits = '55' . $phoneDigits;
                                    }
                                    $waMsg = $isOverdue
                                        ? "Olá, {$loan->user->name}! Passando para lembrar com carinho do livro \"{$item->title}\" ({$loan->localCopy->library->name}), com data combinada em {$loan->due_date->format('d/m/Y')}. Quando puder devolver ou se quiser renovar, é só avisar!"
                                        : "Olá, {$loan->user->name}! Lembrete amigável sobre o livro \"{$item->title}\" ({$loan->localCopy->library->name}), previsto para devolução em {$loan->due_date->format('d/m/Y')}. Boa leitura!";
                                    $waUrl = $phoneDigits !== '' ? "https://wa.me/{$phoneDigits}?text=" . rawurlencode($waMsg) : null;
                                @endphp
                                <div class="p-3.5 rounded-2xl border {{ $isOverdue ? 'border-red-200 bg-red-50/40' : 'border-border-subtle bg-surface-subtle' }} space-y-3">
                                    <div class="flex items-start gap-3">
                                        <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$item->title" size="xs" />
                                        <div class="min-w-0 flex-1 space-y-0.5">
                                            <a href="{{ route('catalog.show', $item->id) }}" class="font-bold text-sm text-ink hover:text-primary line-clamp-1">{{ $item->title }}</a>
                                            <p class="text-xs text-ink-secondary truncate">{{ $loan->user->name }}</p>
                                            <div class="flex items-center gap-2 pt-0.5">
                                                @if($isOverdue)
                                                    <x-ui.badge tone="danger" size="xs">{{ __('Atrasado') }} · {{ $loan->due_date->format('d/m') }}</x-ui.badge>
                                                @elseif($loan->isDueToday())
                                                    <x-ui.badge tone="warning" size="xs">{{ __('Vence hoje') }}</x-ui.badge>
                                                @else
                                                    <x-ui.badge tone="info" size="xs">{{ __('Até') }} {{ $loan->due_date->format('d/m/Y') }}</x-ui.badge>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <form action="{{ route('loans.return', $loan->id) }}" method="POST" class="flex-1">
                                            @csrf
                                            <x-ui.button type="submit" variant="success-outline" size="sm" :full-width="true">
                                                {{ __('Marcar devolvido') }}
                                            </x-ui.button>
                                        </form>
                                        @if($waUrl)
                                            <x-ui.button variant="whatsapp" size="sm" :href="$waUrl" target="_blank" rel="noopener noreferrer">
                                                WhatsApp
                                            </x-ui.button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>

                <!-- Currently Reading -->
                <x-ui.card class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-bold text-ink">{{ __('Lendo agora') }}</h2>
                        <a href="{{ route('readings.index') }}" class="text-xs font-semibold text-primary hover:underline">{{ __('Minhas Leituras') }} →</a>
                    </div>

                    @if(($currentlyReading ?? collect())->isEmpty())
                        <x-ui.empty-state
                            :title="__('Qual livro você está lendo?')"
                            :description="__('Registre até livros emprestados ou digitais — eles ficam em Minhas Leituras sem entrar na sua estante.')"
                        >
                            <x-slot:actions>
                                <x-ui.button variant="primary" size="sm" :href="route('readings.create', ['status' => 'reading'])">
                                    + {{ __('Registrar leitura') }}
                                </x-ui.button>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    @else
                        <div class="space-y-3">
                            @foreach($currentlyReading as $reading)
                                @php
                                    $book = $reading->centralItem;
                                    $meta = $book->metadata ?? [];
                                @endphp
                                <a href="{{ route('catalog.show', $book->id) }}" class="flex items-center gap-3 p-3 rounded-2xl border border-border-subtle bg-surface-subtle hover:border-primary/50 transition">
                                    <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="sm" />
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <h3 class="text-sm font-bold text-ink line-clamp-1">{{ $book->title }}</h3>
                                        <p class="text-xs text-ink-muted truncate">{{ $meta['author'] ?? __('Autor desconhecido') }}</p>
                                        <div class="flex flex-wrap gap-1.5 pt-0.5">
                                            <x-ui.badge tone="primary" size="xs">{{ __('Lendo agora') }}</x-ui.badge>
                                            @if($reading->sourceLabel())
                                                <x-ui.badge tone="neutral" size="xs">{{ $reading->sourceLabel() }}</x-ui.badge>
                                            @endif
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>
            </div>

            <!-- Recently Added on Shelf -->
            @if(($recentShelfBooks ?? collect())->isNotEmpty())
                <x-ui.card class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-bold text-ink">{{ __('Últimos livros na sua estante') }}</h2>
                        <a href="{{ route('catalog.index') }}" class="text-xs font-semibold text-primary hover:underline">{{ __('Ver estante') }} →</a>
                    </div>
                    <div class="grid grid-cols-3 sm:grid-cols-6 gap-3">
                        @foreach($recentShelfBooks as $book)
                            @php $meta = $book->metadata ?? []; @endphp
                            <a href="{{ route('catalog.show', $book->id) }}" class="group space-y-1.5">
                                <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="full" />
                                <span class="block text-[11px] font-semibold text-ink group-hover:text-primary line-clamp-2 leading-tight">{{ $book->title }}</span>
                            </a>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        @endif

        <!-- Network Feed Preview (Staff / Personal) -->
        <x-ui.card class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-ink">{{ __('Na sua rede') }}</h2>
                <div class="flex items-center gap-3 text-xs font-semibold">
                    <a href="{{ route('explore.index') }}" class="text-ink-muted hover:text-primary">{{ __('Explorar') }}</a>
                    <a href="{{ route('feed.index') }}" class="text-primary hover:underline">{{ __('Ver feed') }} →</a>
                </div>
            </div>
            @if(($networkFeedPreview ?? collect())->isEmpty())
                <p class="text-sm text-ink-muted">{{ __('Siga leitores ou participe de clubes para acompanhar novidades por aqui.') }}</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @foreach($networkFeedPreview as $entry)
                        @php $meta = $entry->book->metadata ?? []; @endphp
                        <a href="{{ route('catalog.show', $entry->book->id) }}" class="flex items-center gap-3 p-3 rounded-2xl border border-border-subtle bg-surface-subtle hover:border-primary/40 transition">
                            <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$entry->book->title" size="xs" />
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <p class="text-[11px] text-ink-muted truncate">
                                    <strong class="text-ink">{{ $entry->user->name }}</strong>
                                    @if($entry->type === 'review') {{ __('avaliou') }} @elseif($entry->type === 'reading') {{ __('registrou leitura') }} @else {{ __('adicionou') }} @endif
                                </p>
                                <h3 class="text-xs font-bold text-ink truncate">{{ $entry->book->title }}</h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <!-- Getting Started Checklist for Small/New Libraries -->
        @if($user->isAttendant() && ($totalBooks < 3 || $totalUsers === 0))
            <x-ui.card class="space-y-4">
                <div>
                    <h2 class="text-base font-bold text-ink">{{ __('Primeiros passos na sua estante') }}</h2>
                    <p class="text-xs text-ink-muted mt-0.5">{{ __('Siga esta lista rápida para deixar tudo pronto:') }}</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
                    <a href="{{ route('catalog.create') }}" class="p-3.5 rounded-2xl border {{ $totalBooks > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-surface-subtle border-border-subtle text-ink hover:border-primary' }}">
                        <span class="font-bold block">{{ $totalBooks > 0 ? '✓ ' : '1. ' }}{{ __('Cadastrar primeiro livro') }}</span>
                        <span class="text-[11px] opacity-80">{{ __('Use a câmera ou digite o ISBN.') }}</span>
                    </a>
                    @if(!empty($firstManagedLibrary))
                        <a href="{{ route('libraries.edit', $firstManagedLibrary->id) }}" class="p-3.5 rounded-2xl border {{ $firstManagedLibrary->is_public_page ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-surface-subtle border-border-subtle text-ink hover:border-primary' }}">
                            <span class="font-bold block">{{ $firstManagedLibrary->is_public_page ? '✓ ' : '2. ' }}{{ __('Ativar página pública') }}</span>
                            <span class="text-[11px] opacity-80">{{ __('Gere seu link para compartilhar.') }}</span>
                        </a>
                    @endif
                    <a href="{{ route('readings.create') }}" class="p-3.5 rounded-2xl border {{ ($readingsCount ?? 0) > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-surface-subtle border-border-subtle text-ink hover:border-primary' }}">
                        <span class="font-bold block">{{ ($readingsCount ?? 0) > 0 ? '✓ ' : '3. ' }}{{ __('Registrar uma leitura') }}</span>
                        <span class="text-[11px] opacity-80">{{ __('Inclua livros emprestados ou digitais.') }}</span>
                    </a>
                    <a href="{{ route('loans.create') }}" class="p-3.5 rounded-2xl border {{ ($totalLoansEver ?? 0) > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-surface-subtle border-border-subtle text-ink hover:border-primary' }}">
                        <span class="font-bold block">{{ ($totalLoansEver ?? 0) > 0 ? '✓ ' : '4. ' }}{{ __('Registrar empréstimo') }}</span>
                        <span class="text-[11px] opacity-80">{{ __('Acompanhe prazos e devoluções.') }}</span>
                    </a>
                </div>
            </x-ui.card>
        @endif

        <!-- Statistics & History: collapsed for personal mode, open for institutional/curator mode -->
        @php
            $statsContent = view()->exists('dashboard') ? true : false;
        @endphp

        @if($isPersonal)
            <x-ui.accordion :title="__('Estatísticas e movimentações recentes')" :subtitle="__('Gráfico de 30 dias e histórico de empréstimos e devoluções')">
                <div class="space-y-6 pt-3">
                    <div class="h-56 relative">
                        <canvas id="circulationChart"></canvas>
                    </div>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-ink">{{ __('Últimas movimentações') }}</h3>
                            <a href="{{ route('transactions.index') }}" class="text-xs font-semibold text-primary hover:underline">{{ __('Ver histórico completo') }} →</a>
                        </div>
                        @if($recentTransactions->isEmpty())
                            <p class="text-xs text-ink-muted">{{ __('Nenhuma movimentação registrada ainda.') }}</p>
                        @else
                            <div class="space-y-2">
                                @foreach($recentTransactions as $tx)
                                    <div class="p-3 rounded-xl border border-border-subtle bg-surface-subtle text-xs flex items-center justify-between gap-3">
                                        <span class="text-ink-secondary min-w-0 truncate">{{ $tx->description }}</span>
                                        <span class="text-[11px] text-ink-muted flex-shrink-0">{{ $tx->date->format('d/m') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </x-ui.accordion>
        @else
            {{-- INSTITUTIONAL / CURATOR FULL STATS --}}
            <x-ui.card class="space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-ink">{{ __('Fluxo de Circulação') }}</h2>
                        <p class="text-xs text-ink-muted mt-0.5">{{ __('Empréstimos vs Devoluções diárias nos últimos 30 dias.') }}</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-semibold">
                        <span class="flex items-center gap-1.5 text-blue-700"><span class="w-2.5 h-2.5 bg-blue-500 rounded-full"></span> {{ __('Empréstimos') }}</span>
                        <span class="flex items-center gap-1.5 text-emerald-700"><span class="w-2.5 h-2.5 bg-emerald-500 rounded-full"></span> {{ __('Devoluções') }}</span>
                    </div>
                </div>
                <div class="h-64 relative">
                    <canvas id="circulationChart"></canvas>
                </div>
            </x-ui.card>

            <x-ui.card class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-ink">{{ __('Transações Recentes') }}</h2>
                        <p class="text-xs text-ink-muted">{{ __('Últimos eventos e atualizações no sistema.') }}</p>
                    </div>
                    <x-ui.button variant="secondary" size="sm" :href="route('transactions.index')">
                        {{ __('Ver todas') }} →
                    </x-ui.button>
                </div>

                @if($recentTransactions->isEmpty())
                    <x-ui.empty-state :title="__('Nenhuma transação registrada recentemente.')" />
                @else
                    <!-- Mobile cards -->
                    <div class="space-y-2.5 md:hidden">
                        @foreach($recentTransactions as $tx)
                            <div class="p-3.5 rounded-2xl border border-border-subtle bg-surface-subtle space-y-1.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <x-ui.badge :tone="match($tx->type) { 'loan' => 'info', 'return' => 'success', 'overdue' => 'danger', 'new_book' => 'primary', default => 'neutral' }" size="xs">
                                        {{ __($tx->type_label) }}
                                    </x-ui.badge>
                                    <span class="text-[11px] text-ink-muted">{{ $tx->date->format('d/m/Y H:i') }}</span>
                                </div>
                                <p class="text-ink-secondary">{{ $tx->description }}</p>
                                <p class="text-[11px] text-ink-muted">{{ $tx->library_name }}</p>
                            </div>
                        @endforeach
                    </div>

                    <!-- Desktop table -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-border-subtle text-ink-muted text-xs uppercase tracking-wider font-bold">
                                    <th class="py-3 px-3">{{ __('Tipo') }}</th>
                                    <th class="py-3 px-3">{{ __('Descrição') }}</th>
                                    <th class="py-3 px-3">{{ __('Unidade') }}</th>
                                    <th class="py-3 px-3">{{ __('Data / Hora') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-subtle/60 text-sm">
                                @foreach($recentTransactions as $tx)
                                    <tr class="hover:bg-surface-subtle/60 transition">
                                        <td class="py-3 px-3">
                                            <x-ui.badge :tone="match($tx->type) { 'loan' => 'info', 'return' => 'success', 'overdue' => 'danger', 'new_book' => 'primary', default => 'neutral' }" size="xs">
                                                {{ __($tx->type_label) }}
                                            </x-ui.badge>
                                        </td>
                                        <td class="py-3 px-3 text-ink-secondary text-xs">{{ $tx->description }}</td>
                                        <td class="py-3 px-3 text-xs text-ink-muted">{{ $tx->library_name }}</td>
                                        <td class="py-3 px-3 text-xs text-ink-muted">{{ $tx->date->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        @endif
    </div>

    @if(!empty($primaryPublicLibrary) && !empty($primaryLibraryShareUrl))
        @include('partials.share-modal', [
            'defaultShareHeading' => __('Compartilhar Minha Estante'),
            'defaultShareTitle' => $primaryPublicLibrary->name,
            'defaultShareText' => $primaryLibraryShareText,
            'defaultShareUrl' => $primaryLibraryShareUrl,
        ])
    @endif
@endif
@endsection

@section('scripts')
@if(!$isReader)
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('circulationChart');
        if (!ctx) return;

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels ?? []),
                datasets: [
                    {
                        label: @json(__('Empréstimos')),
                        data: @json($loansChartValues ?? []),
                        backgroundColor: '#3b82f6',
                        borderRadius: 6,
                        borderSkipped: false,
                    },
                    {
                        label: @json(__('Devoluções')),
                        data: @json($returnsChartValues ?? []),
                        backgroundColor: '#1E4D2B',
                        borderRadius: 6,
                        borderSkipped: false,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#6B675E', font: { size: 10 } }
                    },
                    y: {
                        grid: { color: '#E0DDD8', drawTicks: false },
                        ticks: { color: '#6B675E', font: { size: 10 }, precision: 0 }
                    }
                }
            }
        });
    });
</script>
@endif
@endsection
