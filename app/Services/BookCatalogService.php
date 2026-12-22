<?php

namespace App\Services;

use App\Models\BookReview;
use App\Models\CentralItem;
use App\Models\SuggestedEdit;
use App\Models\User;
use App\Support\IsbnHelper;
use Illuminate\Http\Request;

class BookCatalogService
{
    /**
     * Build a consistent BIBFRAME JSON-LD metadata payload.
     */
    public function buildBibframeMetadata(array $data): array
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
    public function safeCoverUrlRule(): \Closure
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
     * Optimize (resize + EXIF orientation + re-encode when supported by GD) and save an uploaded image.
     * Falls back safely to moving the original file when GD lacks support for the image MIME type.
     */
    public function optimizeAndSaveImage(
        \Illuminate\Http\UploadedFile $file,
        string $targetDir,
        string $filePrefix = '',
        int $maxDimension = 1200,
        int $quality = 82,
        bool $preserveTransparency = false
    ): string {
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $extension = $file->extension() ?: 'jpg';
        $baseName = $filePrefix . time() . '_' . uniqid();
        $fallbackFileName = $baseName . '.' . $extension;
        $realPath = $file->getRealPath();

        if (!$realPath || !function_exists('getimagesize') || !function_exists('imagecreatetruecolor')) {
            $file->move($targetDir, $fallbackFileName);
            return $fallbackFileName;
        }

        $imageInfo = @getimagesize($realPath);
        if (!$imageInfo || empty($imageInfo[0]) || empty($imageInfo[1]) || empty($imageInfo['mime'])) {
            $file->move($targetDir, $fallbackFileName);
            return $fallbackFileName;
        }

        $mime = strtolower((string) $imageInfo['mime']);
        $srcImage = match ($mime) {
            'image/jpeg', 'image/jpg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($realPath) : false,
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($realPath) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
            default => false,
        };

        if (!$srcImage) {
            $file->move($targetDir, $fallbackFileName);
            return $fallbackFileName;
        }

        // Apply EXIF orientation for JPEG photos when available
        if (in_array($mime, ['image/jpeg', 'image/jpg'], true) && function_exists('exif_read_data') && function_exists('imagerotate')) {
            $exif = @exif_read_data($realPath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $rotated = match ($orientation) {
                3 => @imagerotate($srcImage, 180, 0),
                6 => @imagerotate($srcImage, -90, 0),
                8 => @imagerotate($srcImage, 90, 0),
                default => false,
            };
            if ($rotated) {
                @imagedestroy($srcImage);
                $srcImage = $rotated;
            }
        }

        $srcWidth = imagesx($srcImage);
        $srcHeight = imagesy($srcImage);
        $maxSide = max($srcWidth, $srcHeight);

        if ($maxSide > $maxDimension) {
            $scale = $maxDimension / $maxSide;
            $dstWidth = max(1, (int) round($srcWidth * $scale));
            $dstHeight = max(1, (int) round($srcHeight * $scale));
        } else {
            $dstWidth = $srcWidth;
            $dstHeight = $srcHeight;
        }

        $saveAsPng = $preserveTransparency && $mime === 'image/png' && function_exists('imagepng');
        $saveAsJpeg = !$saveAsPng && function_exists('imagejpeg');
        if (!$saveAsPng && !$saveAsJpeg) {
            if ($mime === 'image/png' && function_exists('imagepng')) {
                $saveAsPng = true;
            } else {
                @imagedestroy($srcImage);
                $file->move($targetDir, $fallbackFileName);
                return $fallbackFileName;
            }
        }

        $dstImage = imagecreatetruecolor($dstWidth, $dstHeight);
        if (!$dstImage) {
            @imagedestroy($srcImage);
            $file->move($targetDir, $fallbackFileName);
            return $fallbackFileName;
        }

        if ($saveAsPng) {
            imagealphablending($dstImage, false);
            imagesavealpha($dstImage, true);
            $transparent = imagecolorallocatealpha($dstImage, 0, 0, 0, 127);
            imagefilledrectangle($dstImage, 0, 0, $dstWidth, $dstHeight, $transparent);
        } else {
            $white = imagecolorallocate($dstImage, 255, 255, 255);
            imagefilledrectangle($dstImage, 0, 0, $dstWidth, $dstHeight, $white);
        }

        imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $dstWidth, $dstHeight, $srcWidth, $srcHeight);

        $saved = false;
        $outputFileName = $saveAsPng ? ($baseName . '.png') : ($baseName . '.jpg');
        $outputPath = rtrim($targetDir, '/') . '/' . $outputFileName;

        if ($saveAsPng) {
            $saved = @imagepng($dstImage, $outputPath, 7);
        } else {
            $saved = @imagejpeg($dstImage, $outputPath, max(40, min(95, $quality)));
        }

        @imagedestroy($srcImage);
        @imagedestroy($dstImage);

        if (!$saved || !file_exists($outputPath)) {
            $file->move($targetDir, $fallbackFileName);
            return $fallbackFileName;
        }

        return $outputFileName;
    }

    /**
     * Handle optional cover file upload using validated MIME extension and optimization.
     */
    public function handleCoverUpload(Request $request, ?string $fallbackUrl): ?string
    {
        if (!$request->hasFile('cover_file')) {
            return $fallbackUrl ?: null;
        }

        $file = $request->file('cover_file');
        $fileName = $this->optimizeAndSaveImage($file, public_path('covers'), '', 1200, 82, false);

        return '/covers/' . $fileName;
    }

    /**
     * Parse comma-separated subjects string into a clean array.
     *
     * @return array<int, string>
     */
    public function parseSubjects(?string $raw): array
    {
        if (empty($raw)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    /**
     * Find an existing CentralItem (by explicit id or ISBN-10/13 variants) or create a new one.
     *
     * @return array{item: CentralItem, created: bool, suggested_edit: bool}
     */
    public function findOrCreateCentralItem(
        array $validated,
        ?string $coverUrl,
        User $user,
        ?int $selectedCentralItemId = null,
        bool $trackSuggestedEdits = true
    ): array {
        $subjectsArray = $this->parseSubjects($validated['subjects'] ?? null);
        $cleanIsbn = IsbnHelper::normalize($validated['isbn'] ?? '');
        $isbnVariants = IsbnHelper::variants($cleanIsbn);

        $centralItem = null;
        if ($selectedCentralItemId) {
            $centralItem = CentralItem::find($selectedCentralItemId);
        }
        if (!$centralItem && !empty($isbnVariants)) {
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

        if (!$centralItem) {
            $centralItem = CentralItem::create([
                'title' => $validated['title'],
                'isbn' => $cleanIsbn ?: null,
                'item_type' => 'book',
                'metadata' => $metadata,
            ]);

            return [
                'item' => $centralItem,
                'created' => true,
                'suggested_edit' => false,
            ];
        }

        $suggestedEditCreated = false;
        if ($trackSuggestedEdits) {
            $existingMeta = $centralItem->metadata ?? [];
            $existingSubjects = is_array($existingMeta['subjects'] ?? null) ? implode(', ', $existingMeta['subjects']) : '';
            $submittedSubjects = implode(', ', $subjectsArray);

            $hasChanges = (
                trim((string) $validated['title']) !== trim((string) $centralItem->title) ||
                trim((string) ($validated['author'] ?? '')) !== trim((string) ($existingMeta['author'] ?? '')) ||
                trim((string) ($validated['publisher'] ?? '')) !== trim((string) ($existingMeta['publisher'] ?? '')) ||
                trim((string) ($validated['publication_year'] ?? '')) !== trim((string) ($existingMeta['publication_year'] ?? '')) ||
                trim((string) ($validated['pages'] ?? '')) !== trim((string) ($existingMeta['pages'] ?? '')) ||
                trim((string) ($validated['description'] ?? '')) !== trim((string) ($existingMeta['description'] ?? '')) ||
                trim((string) ($coverUrl ?? '')) !== trim((string) ($existingMeta['cover_url'] ?? '')) ||
                trim($submittedSubjects) !== trim($existingSubjects)
            );

            if ($hasChanges) {
                if ($user->isCurator()) {
                    $centralItem->update([
                        'title' => $validated['title'],
                        'isbn' => $cleanIsbn ?: $centralItem->isbn,
                        'metadata' => $metadata,
                    ]);
                } else {
                    SuggestedEdit::create([
                        'central_item_id' => $centralItem->id,
                        'user_id' => $user->id,
                        'metadata' => $metadata,
                        'status' => 'pending',
                    ]);
                    $suggestedEditCreated = true;
                }
            }
        }

        return [
            'item' => $centralItem,
            'created' => false,
            'suggested_edit' => $suggestedEditCreated,
        ];
    }

    /**
     * Filter offensive terms from review comments and normalize empty strings to null.
     */
    public function sanitizeReviewComment(?string $comment): ?string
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
    public function upsertBookReview(User $user, int $centralItemId, int $rating, ?string $comment): BookReview
    {
        $existing = BookReview::withTrashed()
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

        return BookReview::create([
            'user_id' => $user->id,
            'central_item_id' => $centralItemId,
            'rating' => $rating,
            'comment' => $comment,
        ]);
    }
}
