# Biblió — API REST v1 (`/api/v1`)

Base mobile-ready para futuros aplicativos Android/iOS (Capacitor, Flutter, React Native).

## Autenticação

Envie o token Bearer no cabeçalho `Authorization`:

```http
Authorization: Bearer <token>
Accept: application/json
```

Apenas o hash SHA-256 do token é armazenado em `personal_api_tokens`.

### Endpoints

| Método | Rota | Autenticação | Descrição |
|---|---|---|---|
| `POST` | `/api/v1/auth/login` | Pública (`throttle:10,1`) | Autentica (`email`, `password`, `device_name`) e retorna `{ token, user }` |
| `POST` | `/api/v1/auth/logout` | Bearer | Revoga o token atual |
| `GET` | `/api/v1/me` | Bearer | Dados e contadores do leitor autenticado |
| `GET` | `/api/v1/feed?scope=following\|community` | Bearer | Feed social de leituras, resenhas e novidades (sem `source_note`) |
| `GET` | `/api/v1/explore` | Bearer | Livros em alta na rede |
| `GET` | `/api/v1/readings` | Bearer | Leituras do próprio usuário (inclui `source_note` privado) |
| `POST` | `/api/v1/readings` | Bearer | Registra leitura fora da estante (+ nota/comentário opcional) |
| `GET` | `/api/v1/clubs` | Bearer | Clubes públicos e clubes do usuário |
| `GET` | `/api/v1/notifications` | Bearer | Notificações e contagem de não lidas |
| `POST` | `/api/v1/notifications/read-all` | Bearer | Marca todas como lidas |
| `GET` | `/api/v1/borrow-requests` | Bearer | Pedidos de empréstimo recebidos e enviados |
