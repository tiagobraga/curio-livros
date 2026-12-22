<?php

namespace App\Services;

use App\Support\IsbnHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class IsbnLookupService
{
    /**
     * Look up book metadata by ISBN (with caching, ISBN-10/13 variants, and cover enrichment).
     */
    public function lookup(string $isbn): ?array
    {
        $cleanIsbn = IsbnHelper::normalize($isbn);

        if ($cleanIsbn === '') {
            return null;
        }

        $cacheKey = 'isbn_lookup:' . $cleanIsbn;
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        // 1. BrasilAPI (CBL - excelente para acervos brasileiros)
        $data = $this->fetchFromBrasilApi($cleanIsbn);

        // 2. Se não encontrar, tenta Google Books (variantes ISBN-10/13)
        if (!$data) {
            foreach (IsbnHelper::variants($cleanIsbn) as $variant) {
                $data = $this->fetchFromGoogleBooks($variant);
                if ($data) {
                    break;
                }
            }
        }

        // 3. Se ainda não encontrar, tenta Open Library (variantes ISBN-10/13)
        if (!$data) {
            foreach (IsbnHelper::variants($cleanIsbn) as $variant) {
                $data = $this->fetchFromOpenLibrary($variant);
                if ($data) {
                    break;
                }
            }
        }

        // 4. Enriquecer capa ausente usando cascata dedicada de capas
        if (is_array($data) && empty($data['cover_url'])) {
            $data['cover_url'] = $this->findCoverUrl(
                $cleanIsbn,
                $data['title'] ?? null,
                $data['author'] ?? null
            );
        }

        if (is_array($data)) {
            $data['cover_url'] = $this->normalizeCoverUrl($data['cover_url'] ?? null);
            $data['isbn'] = $cleanIsbn;

            // Don't freeze missing covers for 24h so transient errors/quotas retry soon
            $ttl = !empty($data['cover_url']) ? now()->addHours(24) : now()->addMinutes(15);
            Cache::put($cacheKey, $data, $ttl);
        }

        return $data;
    }

    /**
     * Find the best available cover URL using multiple sources and ISBN-10/13 variants.
     */
    public function findCoverUrl(?string $isbn, ?string $title = null, ?string $author = null): ?string
    {
        $cleanIsbn = $isbn ? IsbnHelper::normalize($isbn) : '';
        $variants = $cleanIsbn !== '' ? IsbnHelper::variants($cleanIsbn) : [];

        // 1. Google Books by ISBN (skipped if circuit breaker is open for current API key)
        if (!empty($variants) && !$this->isGoogleBooksRateLimited()) {
            foreach ($variants as $variant) {
                $googleData = $this->fetchFromGoogleBooks($variant);
                if (!empty($googleData['cover_url'])) {
                    return $this->normalizeCoverUrl($googleData['cover_url']);
                }
                if ($this->isGoogleBooksRateLimited()) {
                    break;
                }
            }
        }

        // 2. Open Library /api/books by ISBN variants
        foreach ($variants as $variant) {
            $openLibData = $this->fetchFromOpenLibrary($variant);
            if (!empty($openLibData['cover_url'])) {
                return $this->normalizeCoverUrl($openLibData['cover_url']);
            }
        }

        // 3. Open Library direct Covers API (often has a cover even when /api/books lacks it)
        foreach ($variants as $variant) {
            $directUrl = $this->checkOpenLibraryDirectCover($variant);
            if ($directUrl !== null) {
                return $directUrl;
            }
        }

        // 4. Open Library Search by title (+ author) with strict title/author verification
        $cleanTitle = trim((string) ($title ?? ''));
        $cleanAuthor = trim((string) ($author ?? ''));
        if (mb_strlen($cleanTitle) >= 3) {
            $olSearchCover = $this->searchCoverOnOpenLibrary($cleanTitle, $cleanAuthor);
            if ($olSearchCover !== null) {
                return $olSearchCover;
            }

            // 5. Google Books Search by intitle (+ inauthor), if not rate-limited
            if (!$this->isGoogleBooksRateLimited()) {
                $googleSearchCover = $this->searchCoverOnGoogleBooks($cleanTitle, $cleanAuthor);
                if ($googleSearchCover !== null) {
                    return $googleSearchCover;
                }
            }
        }

        return null;
    }

    /**
     * Upgrade external cover URLs from http:// to https:// and strip Google Books page-curl edge.
     */
    private function normalizeCoverUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $trimmed = trim($url);
        if (str_starts_with($trimmed, 'http://')) {
            $trimmed = 'https://' . substr($trimmed, 7);
        }

        if (str_contains($trimmed, 'books.google.')) {
            $trimmed = str_replace(['&edge=curl', 'edge=curl&'], '', $trimmed);
            $trimmed = str_replace('?edge=curl', '?', $trimmed);
            $trimmed = rtrim($trimmed, '?&');
        }

        return $trimmed;
    }

    private function googleBooksApiKey(): string
    {
        return trim((string) config('services.google_books.key', ''));
    }

    private function googleBooksRateLimitKey(): string
    {
        return 'google_books:rate_limited:' . md5($this->googleBooksApiKey());
    }

    private function isGoogleBooksRateLimited(): bool
    {
        return (bool) Cache::get($this->googleBooksRateLimitKey(), false);
    }

    private function markGoogleBooksRateLimited(): void
    {
        Cache::put($this->googleBooksRateLimitKey(), true, now()->addMinutes(15));
    }

    private function extractGoogleCoverUrl(array $volumeInfo): ?string
    {
        $imageLinks = $volumeInfo['imageLinks'] ?? null;
        if (!is_array($imageLinks)) {
            return null;
        }

        foreach (['extraLarge', 'large', 'medium', 'small', 'thumbnail', 'smallThumbnail'] as $key) {
            if (!empty($imageLinks[$key]) && is_string($imageLinks[$key])) {
                return $this->normalizeCoverUrl($imageLinks[$key]);
            }
        }

        return null;
    }

    private function checkOpenLibraryDirectCover(string $isbn): ?string
    {
        $url = "https://covers.openlibrary.org/b/isbn/{$isbn}-L.jpg?default=false";

        try {
            $response = Http::timeout(8)->head($url);
            if ($response->successful()) {
                $contentType = strtolower((string) $response->header('Content-Type'));
                if (str_starts_with($contentType, 'image/')) {
                    return "https://covers.openlibrary.org/b/isbn/{$isbn}-L.jpg";
                }
            }
        } catch (\Exception $e) {
            Log::warning("Erro ao verificar capa direta no Open Library para ISBN {$isbn}: " . $e->getMessage());
        }

        return null;
    }

    private function searchCoverOnOpenLibrary(string $title, string $author = ''): ?string
    {
        try {
            $params = [
                'title' => $title,
                'limit' => 5,
                'fields' => 'title,author_name,cover_i,language',
            ];
            if ($author !== '') {
                $params['author'] = $this->primaryAuthor($author);
            }

            $response = Http::timeout(10)->get('https://openlibrary.org/search.json', $params);
            if (!$response->successful()) {
                return null;
            }

            $docs = $response->json('docs');
            if (!is_array($docs) || empty($docs)) {
                return null;
            }

            $bestCoverId = null;
            $bestScore = -1;

            foreach ($docs as $doc) {
                if (!is_array($doc) || empty($doc['cover_i'])) {
                    continue;
                }

                $docTitle = (string) ($doc['title'] ?? '');
                if (!$this->titlesMatch($title, $docTitle)) {
                    continue;
                }

                $docAuthors = is_array($doc['author_name'] ?? null) ? $doc['author_name'] : [];
                if ($author !== '' && !empty($docAuthors) && !$this->authorsMatch($author, $docAuthors)) {
                    continue;
                }

                $score = 1;
                $languages = is_array($doc['language'] ?? null) ? $doc['language'] : [];
                if (in_array('por', $languages, true)) {
                    $score += 10;
                }
                if ($this->normalizeMatchText($title) === $this->normalizeMatchText($docTitle)) {
                    $score += 5;
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestCoverId = (int) $doc['cover_i'];
                }
            }

            return $bestCoverId ? "https://covers.openlibrary.org/b/id/{$bestCoverId}-L.jpg" : null;
        } catch (\Exception $e) {
            Log::warning("Erro ao buscar capa por título no Open Library ({$title}): " . $e->getMessage());
        }

        return null;
    }

    private function searchCoverOnGoogleBooks(string $title, string $author = ''): ?string
    {
        if ($this->isGoogleBooksRateLimited()) {
            return null;
        }

        try {
            $query = 'intitle:' . $title;
            if ($author !== '') {
                $query .= ' inauthor:' . $this->primaryAuthor($author);
            }

            $params = [
                'q' => $query,
                'maxResults' => 5,
            ];
            $apiKey = $this->googleBooksApiKey();
            if ($apiKey !== '') {
                $params['key'] = $apiKey;
            }

            $response = Http::timeout(6)->get('https://www.googleapis.com/books/v1/volumes', $params);
            if ($response->status() === 429) {
                $this->markGoogleBooksRateLimited();
                Log::warning('Google Books API retornou 429 (quota excedida). Circuit breaker ativado por 15 minutos.');
                return null;
            }

            if (!$response->successful()) {
                return null;
            }

            $items = $response->json('items');
            if (!is_array($items)) {
                return null;
            }

            foreach ($items as $item) {
                $info = $item['volumeInfo'] ?? null;
                if (!is_array($info)) {
                    continue;
                }

                $itemTitle = (string) ($info['title'] ?? '');
                if (!$this->titlesMatch($title, $itemTitle)) {
                    continue;
                }

                $itemAuthors = is_array($info['authors'] ?? null) ? $info['authors'] : [];
                if ($author !== '' && !empty($itemAuthors) && !$this->authorsMatch($author, $itemAuthors)) {
                    continue;
                }

                $coverUrl = $this->extractGoogleCoverUrl($info);
                if ($coverUrl !== null) {
                    return $coverUrl;
                }
            }
        } catch (\Exception $e) {
            Log::warning("Erro ao buscar capa por título no Google Books ({$title}): " . $e->getMessage());
        }

        return null;
    }

    private function primaryAuthor(string $author): string
    {
        $parts = preg_split('/[,;&]/', $author);
        return trim((string) ($parts[0] ?? $author));
    }

    private function normalizeMatchText(string $value): string
    {
        $ascii = Str::ascii(mb_strtolower($value));
        $clean = preg_replace('/[^a-z0-9\s]+/', ' ', $ascii) ?? $ascii;
        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }

    private function significantTokens(string $normalized): array
    {
        $stopWords = ['a', 'o', 'as', 'os', 'de', 'do', 'da', 'dos', 'das', 'e', 'em', 'na', 'no', 'um', 'uma', 'the', 'of', 'and', 'in', 'to', 'la', 'el', 'los', 'las', 'y'];
        $tokens = array_filter(
            explode(' ', $normalized),
            fn ($t) => $t !== '' && !in_array($t, $stopWords, true)
        );
        return array_values(array_unique($tokens));
    }

    private function titlesMatch(string $expected, string $candidate): bool
    {
        $normA = $this->normalizeMatchText($expected);
        $normB = $this->normalizeMatchText($candidate);

        if ($normA === '' || $normB === '') {
            return false;
        }

        if ($normA === $normB) {
            return true;
        }

        if (strlen($normA) >= 4 && strlen($normB) >= 4 && (str_contains($normB, $normA) || str_contains($normA, $normB))) {
            return true;
        }

        $tokensA = $this->significantTokens($normA);
        $tokensB = $this->significantTokens($normB);
        if (empty($tokensA) || empty($tokensB)) {
            return false;
        }

        $overlap = count(array_intersect($tokensA, $tokensB));
        $ratio = $overlap / min(count($tokensA), count($tokensB));

        return $ratio >= 0.7;
    }

    private function authorsMatch(string $expected, array $candidateAuthors): bool
    {
        $expectedNorm = $this->normalizeMatchText($this->primaryAuthor($expected));
        if ($expectedNorm === '') {
            return true;
        }

        $expectedParts = explode(' ', $expectedNorm);
        $surname = end($expectedParts) ?: $expectedNorm;

        foreach ($candidateAuthors as $cand) {
            $candNorm = $this->normalizeMatchText((string) $cand);
            if ($candNorm !== '' && (str_contains($candNorm, $surname) || str_contains($expectedNorm, $candNorm))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Fetch metadata from BrasilAPI.
     */
    private function fetchFromBrasilApi(string $isbn): ?array
    {
        try {
            $response = Http::timeout(6)->get("https://brasilapi.com.br/api/isbn/v1/{$isbn}");

            if ($response->successful()) {
                $info = $response->json();
                if (!is_array($info)) {
                    return null;
                }

                $authors = isset($info['authors']) && is_array($info['authors'])
                    ? implode(', ', $info['authors'])
                    : '';

                $subjects = isset($info['subjects']) && is_array($info['subjects'])
                    ? $info['subjects']
                    : [];

                return [
                    '@context' => [
                        'bf' => 'http://id.loc.gov/ontologies/bibframe/',
                        'schema' => 'http://schema.org/',
                    ],
                    '@type' => 'bf:Instance',
                    'title' => $info['title'] ?? '',
                    'subtitle' => $info['subtitle'] ?? '',
                    'author' => $authors,
                    'publisher' => $info['publisher'] ?? '',
                    'publication_year' => isset($info['year']) ? (string) $info['year'] : '',
                    'pages' => $info['page_count'] ?? null,
                    'isbn' => $isbn,
                    'cover_url' => $this->normalizeCoverUrl($info['cover_url'] ?? null),
                    'subjects' => $subjects,
                    'description' => is_string($info['synopsis'] ?? null) ? $info['synopsis'] : '',
                    'bf:hasWork' => [
                        '@type' => 'bf:Work',
                        'bf:title' => [
                            '@type' => 'bf:Title',
                            'bf:mainTitle' => $info['title'] ?? '',
                        ],
                        'bf:contribution' => [
                            '@type' => 'bf:Contribution',
                            'bf:agent' => [
                                '@type' => 'bf:Agent',
                                'schema:name' => $authors,
                            ],
                        ],
                        'bf:language' => 'http://id.loc.gov/vocabulary/languages/por',
                        'bf:subject' => array_map(function ($subject) {
                            return ['@type' => 'bf:Topic', 'schema:name' => $subject];
                        }, $subjects),
                    ],
                    'bf:provisionActivity' => [
                        '@type' => 'bf:ProvisionActivity',
                        'bf:agent' => ['@type' => 'bf:Agent', 'schema:name' => $info['publisher'] ?? ''],
                        'bf:date' => isset($info['year']) ? (string) $info['year'] : '',
                        'bf:place' => $info['location'] ?? '',
                    ],
                    'bf:identifiedBy' => [
                        ['@type' => 'bf:Isbn', 'rdf:value' => $isbn],
                    ],
                    'bf:extent' => [
                        '@type' => 'bf:Extent',
                        'rdf:value' => isset($info['page_count']) ? $info['page_count'] . ' p.' : '',
                    ],
                ];
            }
        } catch (\Exception $e) {
            Log::error("Erro ao consultar BrasilAPI para ISBN {$isbn}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Fetch metadata from Google Books API.
     */
    private function fetchFromGoogleBooks(string $isbn): ?array
    {
        if ($this->isGoogleBooksRateLimited()) {
            return null;
        }

        try {
            $params = ['q' => "isbn:{$isbn}"];
            $apiKey = $this->googleBooksApiKey();
            if ($apiKey !== '') {
                $params['key'] = $apiKey;
            }

            $response = Http::timeout(6)->get('https://www.googleapis.com/books/v1/volumes', $params);

            if ($response->status() === 429) {
                $this->markGoogleBooksRateLimited();
                Log::warning('Google Books API retornou 429 (quota excedida). Circuit breaker ativado por 15 minutos.');
                return null;
            }

            if ($response->successful() && isset($response['items'][0]['volumeInfo'])) {
                $info = $response['items'][0]['volumeInfo'];
                $coverUrl = $this->extractGoogleCoverUrl($info);

                return [
                    '@context' => [
                        'bf' => 'http://id.loc.gov/ontologies/bibframe/',
                        'schema' => 'http://schema.org/',
                    ],
                    '@type' => 'bf:Instance',
                    'title' => $info['title'] ?? '',
                    'subtitle' => $info['subtitle'] ?? '',
                    'author' => implode(', ', $info['authors'] ?? []),
                    'publisher' => $info['publisher'] ?? '',
                    'publication_year' => isset($info['publishedDate']) ? substr($info['publishedDate'], 0, 4) : '',
                    'pages' => $info['pageCount'] ?? null,
                    'isbn' => $isbn,
                    'cover_url' => $coverUrl,
                    'subjects' => $info['categories'] ?? [],
                    'description' => is_string($info['description'] ?? null) ? $info['description'] : '',
                    'bf:hasWork' => [
                        '@type' => 'bf:Work',
                        'bf:title' => [
                            '@type' => 'bf:Title',
                            'bf:mainTitle' => $info['title'] ?? '',
                        ],
                        'bf:contribution' => [
                            '@type' => 'bf:Contribution',
                            'bf:agent' => [
                                '@type' => 'bf:Agent',
                                'schema:name' => implode(', ', $info['authors'] ?? []),
                            ],
                        ],
                        'bf:language' => 'http://id.loc.gov/vocabulary/languages/' . ($info['language'] ?? 'por'),
                        'bf:subject' => array_map(function ($subject) {
                            return ['@type' => 'bf:Topic', 'schema:name' => $subject];
                        }, $info['categories'] ?? []),
                    ],
                    'bf:provisionActivity' => [
                        '@type' => 'bf:ProvisionActivity',
                        'bf:agent' => ['@type' => 'bf:Agent', 'schema:name' => $info['publisher'] ?? ''],
                        'bf:date' => isset($info['publishedDate']) ? substr($info['publishedDate'], 0, 4) : '',
                        'bf:place' => '',
                    ],
                    'bf:identifiedBy' => [
                        ['@type' => 'bf:Isbn', 'rdf:value' => $isbn],
                    ],
                    'bf:extent' => [
                        '@type' => 'bf:Extent',
                        'rdf:value' => isset($info['pageCount']) ? $info['pageCount'] . ' p.' : '',
                    ],
                ];
            }
        } catch (\Exception $e) {
            Log::error("Erro ao consultar Google Books para ISBN {$isbn}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Fetch metadata from Open Library API.
     */
    private function fetchFromOpenLibrary(string $isbn): ?array
    {
        try {
            $key = "ISBN:{$isbn}";
            $response = Http::timeout(10)->get('https://openlibrary.org/api/books', [
                'bibkeys' => $key,
                'format' => 'json',
                'jscmd' => 'data',
            ]);

            if ($response->successful() && isset($response[$key])) {
                $info = $response[$key];

                $authorsList = array_map(function ($author) {
                    return $author['name'];
                }, $info['authors'] ?? []);

                $subjectsList = array_map(function ($subject) {
                    return $subject['name'];
                }, $info['subjects'] ?? []);

                $pubDate = isset($info['publish_date']) ? preg_replace('/[^0-9]/', '', $info['publish_date']) : '';
                $pubYear = strlen($pubDate) >= 4 ? substr($pubDate, -4) : $pubDate;

                $rawNotes = $info['notes'] ?? '';
                if (is_array($rawNotes)) {
                    $description = is_string($rawNotes['value'] ?? null) ? $rawNotes['value'] : '';
                } elseif (is_string($rawNotes)) {
                    $description = $rawNotes;
                } else {
                    $description = '';
                }

                $coverUrl = $this->normalizeCoverUrl(
                    $info['cover']['large'] ?? ($info['cover']['medium'] ?? ($info['cover']['small'] ?? null))
                );

                return [
                    '@context' => [
                        'bf' => 'http://id.loc.gov/ontologies/bibframe/',
                        'schema' => 'http://schema.org/',
                    ],
                    '@type' => 'bf:Instance',
                    'title' => $info['title'] ?? '',
                    'subtitle' => $info['subtitle'] ?? '',
                    'author' => implode(', ', $authorsList),
                    'publisher' => implode(', ', array_map(function ($p) {
                        return $p['name'];
                    }, $info['publishers'] ?? [])),
                    'publication_year' => $pubYear,
                    'pages' => $info['number_of_pages'] ?? null,
                    'isbn' => $isbn,
                    'cover_url' => $coverUrl,
                    'subjects' => $subjectsList,
                    'description' => $description,
                    'bf:hasWork' => [
                        '@type' => 'bf:Work',
                        'bf:title' => [
                            '@type' => 'bf:Title',
                            'bf:mainTitle' => $info['title'] ?? '',
                        ],
                        'bf:contribution' => [
                            '@type' => 'bf:Contribution',
                            'bf:agent' => [
                                '@type' => 'bf:Agent',
                                'schema:name' => implode(', ', $authorsList),
                            ],
                        ],
                        'bf:language' => 'http://id.loc.gov/vocabulary/languages/por',
                        'bf:subject' => array_map(function ($subject) {
                            return ['@type' => 'bf:Topic', 'schema:name' => $subject];
                        }, $subjectsList),
                    ],
                    'bf:provisionActivity' => [
                        '@type' => 'bf:ProvisionActivity',
                        'bf:agent' => [
                            '@type' => 'bf:Agent',
                            'schema:name' => implode(', ', array_map(function ($p) {
                                return $p['name'];
                            }, $info['publishers'] ?? [])),
                        ],
                        'bf:date' => $pubYear,
                        'bf:place' => implode(', ', array_map(function ($pl) {
                            return $pl['name'];
                        }, $info['publish_places'] ?? [])),
                    ],
                    'bf:identifiedBy' => [
                        ['@type' => 'bf:Isbn', 'rdf:value' => $isbn],
                    ],
                    'bf:extent' => [
                        '@type' => 'bf:Extent',
                        'rdf:value' => isset($info['number_of_pages']) ? $info['number_of_pages'] . ' p.' : '',
                    ],
                ];
            }
        } catch (\Exception $e) {
            Log::error("Erro ao consultar Open Library para ISBN {$isbn}: " . $e->getMessage());
        }

        return null;
    }
}
