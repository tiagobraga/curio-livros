<?php

namespace App\Support;

use App\Models\Library;
use Illuminate\Support\Str;

class ShareHelper
{
    public const RESERVED_CODES = [
        'login',
        'logout',
        'register',
        'dashboard',
        'catalog',
        'loans',
        'profile',
        'users',
        'libraries',
        'transactions',
        'reviews',
        'language',
        'admin',
        'api',
        'build',
        'covers',
        'logos',
        'images',
        'storage',
        'up',
        'forgot-password',
        'reset-password',
        'register-library',
        'leituras',
        'readings',
        'explorar',
        'explore',
        'feed',
        'rede',
        'clubes',
        'clubs',
        'notificacoes',
        'notifications',
        'pedidos',
        'borrow-requests',
        'perfil',
        'seguir',
        'follow',
        'review-comments',
        'review-likes',
    ];

    public static function isReservedCode(string $code): bool
    {
        return in_array(strtolower(trim($code)), self::RESERVED_CODES, true);
    }

    /**
     * Resolve an absolute OG image URL and optional local dimensions/MIME type.
     *
     * @return array{url: string, secure_url: ?string, width: ?int, height: ?int, type: ?string}
     */
    public static function resolveOgImage(?string $imageUrl, string $fallbackPath = '/images/bibliologo.jpg'): array
    {
        $imageUrl = trim((string) $imageUrl);
        $appUrl = (string) config('app.url', '');
        $appHost = parse_url($appUrl, PHP_URL_HOST) ?: '';
        $isLocalHost = in_array($appHost, ['', 'localhost', '127.0.0.1'], true);

        if ($imageUrl !== '' && (str_starts_with($imageUrl, 'http://') || str_starts_with($imageUrl, 'https://'))) {
            $url = $imageUrl;
            if (!$isLocalHost && str_starts_with($url, 'http://')) {
                $url = 'https://' . substr($url, 7);
            }

            return [
                'url' => $url,
                'secure_url' => str_starts_with($url, 'https://') ? $url : null,
                'width' => null,
                'height' => null,
                'type' => null,
            ];
        }

        $selectedPath = $fallbackPath;
        if ($imageUrl !== '' && !str_starts_with($imageUrl, 'data:')) {
            $parsedPath = parse_url($imageUrl, PHP_URL_PATH) ?: $imageUrl;
            $candidate = '/' . ltrim($parsedPath, '/');
            if (is_file(public_path(ltrim($candidate, '/')))) {
                $selectedPath = $candidate;
            }
        }

        $localFile = public_path(ltrim($selectedPath, '/'));
        $url = url($selectedPath);
        if (!$isLocalHost && str_starts_with($url, 'http://')) {
            $url = 'https://' . substr($url, 7);
        }

        $width = null;
        $height = null;
        $type = null;
        if (is_file($localFile)) {
            $info = @getimagesize($localFile);
            if (is_array($info)) {
                $width = isset($info[0]) ? (int) $info[0] : null;
                $height = isset($info[1]) ? (int) $info[1] : null;
                $type = $info['mime'] ?? null;
            }
        }

        return [
            'url' => $url,
            'secure_url' => str_starts_with($url, 'https://') ? $url : null,
            'width' => $width,
            'height' => $height,
            'type' => $type,
        ];
    }

    public static function buildBookShareText(string $title, ?string $author = null, ?string $libraryName = null): string
    {
        $title = trim($title);
        $author = trim((string) $author);
        $libraryName = trim((string) $libraryName);

        $text = "\"{$title}\"";
        if ($author !== '' && $author !== 'Autor desconhecido') {
            $text .= " — {$author}";
        }
        if ($libraryName !== '') {
            $text .= " • {$libraryName}";
        }

        return $text;
    }

    public static function buildBookOgDescription(array $dublinCore, ?string $ownerComment = null, ?string $libraryName = null): string
    {
        $parts = [];

        $creator = trim((string) ($dublinCore['creator'] ?? ''));
        if ($creator !== '' && $creator !== 'Autor desconhecido') {
            $parts[] = "Obra por {$creator}.";
        }

        $synopsis = self::cleanText($dublinCore['description'] ?? '');
        if ($synopsis === 'Sem sinopse.') {
            $synopsis = '';
        }

        $cleanOwnerComment = self::cleanText($ownerComment ?? '');
        $publisher = trim((string) ($dublinCore['publisher'] ?? ''));
        $year = trim((string) ($dublinCore['date'] ?? ''));
        $hasPublisher = $publisher !== '' && $publisher !== 'Editora não catalogada' && $publisher !== 'N/A';
        $hasYear = $year !== '' && $year !== 'Ano desconhecido' && $year !== 'N/A';
        $libraryName = trim((string) $libraryName);

        if ($synopsis !== '') {
            $parts[] = Str::limit($synopsis, 160);
        } elseif ($cleanOwnerComment !== '') {
            $parts[] = 'Nota da biblioteca: ' . Str::limit($cleanOwnerComment, 140);
        } elseif ($hasPublisher && $hasYear) {
            $parts[] = "{$publisher} ({$year}).";
        } elseif ($hasPublisher) {
            $parts[] = "{$publisher}.";
        } elseif ($hasYear) {
            $parts[] = "Publicado em {$year}.";
        } elseif ($libraryName !== '') {
            $parts[] = "Disponível no catálogo de {$libraryName}.";
        } else {
            $parts[] = 'Confira esta obra no catálogo Biblió.';
        }

        return trim(implode(' ', $parts));
    }

    public static function buildLibraryOgDescription(Library $library, int $copiesCount): string
    {
        $description = self::cleanText($library->description ?? '');
        if ($description !== '') {
            return Str::limit($description, 180);
        }

        $subtitle = self::cleanText($library->subtitle ?? '');
        $worksLabel = $copiesCount === 1 ? 'obra disponível' : 'obras disponíveis';
        $summary = "Explore {$copiesCount} {$worksLabel} no catálogo público de {$library->name} no Biblió.";

        if ($subtitle !== '') {
            return trim("{$subtitle}. {$summary}");
        }

        return $summary;
    }

    /**
     * @return array<string, string>
     */
    public static function buildShareUrls(string $url, string $text, string $title): array
    {
        $text = trim($text);
        $url = trim($url);
        $title = trim($title);

        return [
            'whatsapp' => 'https://wa.me/?text=' . rawurlencode(trim($text . "\n" . $url)),
            'x' => 'https://x.com/intent/tweet?text=' . rawurlencode($text) . '&url=' . rawurlencode($url),
            'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($url),
            'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($url),
            'telegram' => 'https://t.me/share/url?url=' . rawurlencode($url) . '&text=' . rawurlencode($text),
            'threads' => 'https://www.threads.net/intent/post?text=' . rawurlencode(trim($text . ' ' . $url)),
            'bluesky' => 'https://bsky.app/intent/compose?text=' . rawurlencode(trim($text . ' ' . $url)),
            'email' => 'mailto:?subject=' . rawurlencode($title . ' — Biblió') . '&body=' . rawurlencode(trim($text . "\n\n" . $url)),
        ];
    }

    private static function cleanText(?string $value): string
    {
        $clean = trim(strip_tags((string) $value));
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? '';

        return trim($clean);
    }
}
