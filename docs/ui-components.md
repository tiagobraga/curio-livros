# Componentes de Interface (`<x-ui.*>`)

Todos os novos elementos visuais e refatorações do Biblió devem utilizar os Blade Components em `resources/views/components/ui/` e os tokens semânticos de `resources/css/app.css`.

## Tokens Semânticos

| Token Tailwind | Cor Padrão | Uso |
|---|---|---|
| `bg-surface` | `#FFFFFF` | Cards, modais, barras de navegação |
| `bg-surface-subtle` | `#F7F5F0` | Fundo de página e inputs |
| `bg-surface-muted` | `#EFECE5` | Badges neutros, fallback de capa, hover suave |
| `text-ink` | `#1C1B18` | Títulos e texto principal |
| `text-ink-secondary` | `#4A4842` | Labels e texto de apoio |
| `text-ink-muted` | `#6B675E` | Metadados, subtítulos e dicas |
| `border-border-subtle` | `#E0DDD8` | Bordas padrão |
| `border-border-strong` | `#C9C3B8` | Hover e estrelas inativas |
| `bg-primary` / `text-primary` | `#1E4D2B` (dinâmico) | Cor principal da biblioteca ativa |
| `bg-whatsapp` | `#25D366` | Ações de compartilhamento/lembrete no WhatsApp |

> **Atenção:** o tema antigo remapeava `slate-900` para branco e `slate-100` para preto. Em código novo, evite `slate-*` e prefira sempre os tokens semânticos acima.

## Catálogo de Componentes

- **`<x-ui.pwa-head :theme-color="$hex" />`** — meta viewport (`viewport-fit=cover`), `theme-color`, manifest, ícones Apple/favicon e registro do Service Worker.
- **`<x-ui.button variant="primary|secondary|subtle|ghost|danger|danger-outline|whatsapp|amber|success-outline" size="xs|sm|md|lg" :href="null" type="button" :full-width="false">`** — único componente para botões e links com visual de botão.
- **`<x-ui.card padding="none|sm|md|lg" :interactive="false" as="div">`** — contêiner de cartão padrão.
- **`<x-ui.page-header :title="..." :subtitle="..." :back-url="..." :back-label="...">`** — cabeçalho responsivo com slot `actions`.
- **`<x-ui.badge tone="primary|success|warning|danger|info|neutral" size="xs|sm">`** — selos de status e origem de leitura.
- **`<x-ui.alert type="success|error|warning|info" :title="...">`** — feedback e alertas acionáveis.
- **`<x-ui.field :label="..." :for="..." :required="false" :hint="..." :error="...">`** — wrapper de campo com label, dica e erro.
- **`<x-ui.input />`**, **`<x-ui.select>`**, **`<x-ui.textarea>`** — controles com `text-base sm:text-sm` para evitar zoom automático no iOS.
- **`<x-ui.book-cover :src="..." :alt="..." size="xs|sm|md|lg|full" aspect="aspect-[2/3]">`** — capa padronizada com fallback e slot para selos sobrepostos.
- **`<x-ui.star-rating :rating="0" :interactive="false" name="rating" size="xs|sm|md|lg" :show-value="false" :allow-empty="false" />`** — exibição ou seleção interativa de estrelas.
- **`<x-ui.stat-card :label="..." :value="..." tone="neutral|primary|success|warning|danger|info" :href="null" />`** — métrica compacta.
- **`<x-ui.filter-pills>`** — faixa horizontal rolável de filtros rápidos no celular.
- **`<x-ui.accordion :title="..." :subtitle="..." :open="false">`** — bloco recolhível para opções avançadas e detalhes secundários.
- **`<x-ui.empty-state :title="..." :description="...">`** — estado vazio com slots `icon` e `actions`.
- **`<x-ui.modal :id="..." :heading-id="..." max-width="max-w-md">`** — diálogo centralizado no desktop e bottom-sheet no celular.
