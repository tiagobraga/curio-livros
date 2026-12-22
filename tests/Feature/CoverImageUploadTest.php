<?php

namespace Tests\Feature;

use App\Models\CentralItem;
use App\Models\Library;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoverImageUploadTest extends TestCase
{
    use RefreshDatabase;

    private function makeManagerWithLibrary(): array
    {
        $user = User::create([
            'name' => 'Gestora Teste',
            'email' => 'gestora.' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'manager',
        ]);

        $library = Library::create([
            'name' => 'Biblioteca Teste Capa',
            'owner_id' => $user->id,
            'is_active' => true,
            'is_public_page' => true,
            'share_code' => Library::generateUniqueShareCode(),
        ]);

        $user->libraries()->attach($library->id, ['role' => 'manager']);

        return [$user, $library];
    }

    public function test_large_png_cover_upload_in_catalog_is_resized(): void
    {
        [$user, $library] = $this->makeManagerWithLibrary();
        $savedPath = null;

        try {
            $coverFile = UploadedFile::fake()->image('cover.png', 2400, 1800);

            $response = $this->actingAs($user)->post(route('catalog.store'), [
                'title' => 'Livro com Capa Grande',
                'author' => 'Autor Teste',
                'library_id' => $library->id,
                'quantity' => 1,
                'cover_file' => $coverFile,
            ]);

            $response->assertRedirect();

            $item = CentralItem::where('title', 'Livro com Capa Grande')->firstOrFail();
            $coverUrl = $item->metadata['cover_url'] ?? '';
            $this->assertStringStartsWith('/covers/', $coverUrl);

            $savedPath = public_path(ltrim($coverUrl, '/'));
            $this->assertFileExists($savedPath);

            $dimensions = getimagesize($savedPath);
            $this->assertNotFalse($dimensions);
            $this->assertLessThanOrEqual(1200, max($dimensions[0], $dimensions[1]));
            $this->assertSame(1200, $dimensions[0]);
            $this->assertSame(900, $dimensions[1]);
        } finally {
            if ($savedPath && file_exists($savedPath)) {
                @unlink($savedPath);
            }
        }
    }

    public function test_large_png_cover_upload_in_readings_is_resized(): void
    {
        [$user] = $this->makeManagerWithLibrary();
        $savedPath = null;

        try {
            $coverFile = UploadedFile::fake()->image('reading_cover.png', 1600, 2400);

            $response = $this->actingAs($user)->post(route('readings.store'), [
                'title' => 'Leitura com Capa Grande',
                'author' => 'Autora Teste',
                'status' => 'read',
                'source' => 'borrowed',
                'cover_file' => $coverFile,
            ]);

            $response->assertRedirect(route('readings.index'));

            $item = CentralItem::where('title', 'Leitura com Capa Grande')->firstOrFail();
            $coverUrl = $item->metadata['cover_url'] ?? '';
            $this->assertStringStartsWith('/covers/', $coverUrl);

            $savedPath = public_path(ltrim($coverUrl, '/'));
            $this->assertFileExists($savedPath);

            $dimensions = getimagesize($savedPath);
            $this->assertNotFalse($dimensions);
            $this->assertLessThanOrEqual(1200, max($dimensions[0], $dimensions[1]));
            $this->assertSame(800, $dimensions[0]);
            $this->assertSame(1200, $dimensions[1]);
        } finally {
            if ($savedPath && file_exists($savedPath)) {
                @unlink($savedPath);
            }
        }
    }

    public function test_upload_pages_render_image_compression_attributes(): void
    {
        [$user] = $this->makeManagerWithLibrary();

        $this->actingAs($user)
            ->get(route('catalog.create'))
            ->assertOk()
            ->assertSee('data-image-compress', false);

        $this->actingAs($user)
            ->get(route('readings.create'))
            ->assertOk()
            ->assertSee('data-image-compress', false);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('data-image-compress', false);

        $this->actingAs($user)
            ->get(route('libraries.create'))
            ->assertOk()
            ->assertSee('data-image-compress', false);
    }
}
