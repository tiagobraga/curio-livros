<?php

namespace App\Services;

use App\Support\IsbnHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IsbnLookupService
{
    /**
     * Look up book metadata by ISBN (with caching and cover enrichment).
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

        // 2. Se não encontrar, tenta Google Books
        if (!$data) {
            $data = $this->fetchFromGoogleBooks($cleanIsbn);
        } elseif (empty($data['cover_url'])) {
            // Enriquecer capa ausente da BrasilAPI usando fontes secundárias
            $googleData = $this->fetchFromGoogleBooks($cleanIsbn);
            if (!empty($googleData['cover_url'])) {
                $data['cover_url'] = $googleData['cover_url'];
            } else {
                $openLibData = $this->fetchFromOpenLibrary($cleanIsbn);
                if (!empty($openLibData['cover_url'])) {
                    $data['cover_url'] = $openLibData['cover_url'];
                }
            }
        }

        // 3. Se ainda não encontrar, tenta Open Library
        if (!$data) {
            $data = $this->fetchFromOpenLibrary($cleanIsbn);
        }

        if (is_array($data)) {
            $data['cover_url'] = $this->normalizeCoverUrl($data['cover_url'] ?? null);
            $data['isbn'] = $cleanIsbn;
            Cache::put($cacheKey, $data, now()->addHours(24));
        }

        return $data;
    }

    /**
     * Upgrade external cover URLs from http:// to https:// to avoid mixed content.
     */
    private function normalizeCoverUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $trimmed = trim($url);
        if (str_starts_with($trimmed, 'http://')) {
            return 'https://' . substr($trimmed, 7);
        }

        return $trimmed;
    }

    /**
     * Fetch metadata from BrasilAPI.
     */
    private function fetchFromBrasilApi(string $isbn): ?array
    {
        try {
            $response = Http::timeout(5)->get("https://brasilapi.com.br/api/isbn/v1/{$isbn}");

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
        try {
            $response = Http::timeout(5)->get('https://www.googleapis.com/books/v1/volumes', [
                'q' => "isbn:{$isbn}",
            ]);

            if ($response->successful() && isset($response['items'][0]['volumeInfo'])) {
                $info = $response['items'][0]['volumeInfo'];
                $coverUrl = $this->normalizeCoverUrl(
                    $info['imageLinks']['thumbnail'] ?? ($info['imageLinks']['smallThumbnail'] ?? null)
                );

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
            $response = Http::timeout(5)->get('https://openlibrary.org/api/books', [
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
