<?php

namespace Tests\Feature;

use App\Models\CentralItem;
use App\Models\Library;
use App\Models\LocalCopy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogIndexSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_index_supports_search_filters_availability_and_sorting_on_sqlite(): void
    {
        $library = Library::create(['name' => 'Biblioteca Busca', 'is_active' => true]);
        $reader = User::factory()->create(['role' => 'user']);
        $reader->libraries()->attach($library->id, ['role' => 'user']);

        $machado = CentralItem::create([
            'title' => 'Dom Casmurro',
            'isbn' => '9788535902778',
            'item_type' => 'book',
            'metadata' => [
                'title' => 'Dom Casmurro',
                'author' => 'Machado de Assis',
                'publisher' => 'Companhia',
                'publication_year' => '1899',
                'subjects' => ['Romance', 'Literatura Brasileira'],
            ],
        ]);
        LocalCopy::create([
            'central_item_id' => $machado->id,
            'library_id' => $library->id,
            'quantity' => 2,
            'status' => 'available',
        ]);

        $clarice = CentralItem::create([
            'title' => 'A Hora da Estrela',
            'isbn' => '9788532511010',
            'item_type' => 'book',
            'metadata' => [
                'title' => 'A Hora da Estrela',
                'author' => 'Clarice Lispector',
                'publisher' => 'Rocco',
                'publication_year' => '1977',
                'subjects' => ['Ficção'],
            ],
        ]);
        LocalCopy::create([
            'central_item_id' => $clarice->id,
            'library_id' => $library->id,
            'quantity' => 1,
            'status' => 'unavailable',
        ]);

        // Search by title
        $this->actingAs($reader)->get(route('catalog.index', ['search' => 'casmurro']))
            ->assertStatus(200)
            ->assertSee('Dom Casmurro')
            ->assertDontSee('A Hora da Estrela');

        // Filter by author
        $this->actingAs($reader)->get(route('catalog.index', ['author' => 'lispector']))
            ->assertStatus(200)
            ->assertSee('A Hora da Estrela')
            ->assertDontSee('Dom Casmurro');

        // Filter by availability
        $this->actingAs($reader)->get(route('catalog.index', ['available' => 1]))
            ->assertStatus(200)
            ->assertSee('Dom Casmurro')
            ->assertDontSee('A Hora da Estrela');

        // Sort by year desc
        $res = $this->actingAs($reader)->get(route('catalog.index', ['sort' => 'year', 'direction' => 'desc']));
        $res->assertStatus(200);
        $res->assertViewHas('items', function ($items) use ($clarice, $machado) {
            $ids = $items->pluck('id')->all();
            return $ids === [$clarice->id, $machado->id];
        });
    }
}
