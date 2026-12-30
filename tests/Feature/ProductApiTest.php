<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_are_paginated_filtered_sorted_and_include_their_category(): void
    {
        $category = Category::factory()->create(['name' => 'Books']);
        $otherCategory = Category::factory()->create(['name' => 'Other']);

        Product::create(['name' => 'Alpha', 'price' => 10, 'stock' => 2, 'category_id' => $category->id]);
        Product::create(['name' => 'Beta', 'price' => 10, 'stock' => 3, 'category_id' => $category->id]);
        Product::create(['name' => 'Zulu', 'price' => 15, 'stock' => 4, 'category_id' => $category->id]);
        Product::create(['name' => 'Excluded', 'price' => 1, 'stock' => 1, 'category_id' => $otherCategory->id]);
        $this->assertCount(3, $category->products);

        $response = $this->getJson(
            "/api/products?filter[category_id]={$category->id}&filter[min_price]=10&filter[max_price]=15&sort=-price,-name&per_page=2"
        );

        $response->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('data.0.name', 'Zulu')
            ->assertJsonPath('data.1.name', 'Beta')
            ->assertJsonPath('data.0.category.id', $category->id);

        $this->getJson(
            "/api/products?filter[category_id]={$category->id}&filter[min_price]=10&filter[max_price]=15&sort=-price,-name&per_page=2&page=2"
        )->assertOk()
            ->assertJsonPath('data.0.name', 'Alpha');
    }

    public function test_product_crud_uses_resource_responses_and_persists_category_relationship(): void
    {
        $category = Category::factory()->create(['name' => 'Books']);
        $updatedCategory = Category::factory()->create(['name' => 'Music']);

        $created = $this->postJson('/api/products', [
            'name' => 'Novel',
            'description' => 'A sample book',
            'price' => 12.50,
            'stock' => 5,
            'category_id' => $category->id,
        ]);

        $created->assertStatus(201)
            ->assertJsonPath('data.name', 'Novel')
            ->assertJsonPath('data.category.name', 'Books');

        $productId = $created->json('data.id');
        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'category_id' => $category->id,
        ]);

        $this->getJson("/api/products/{$productId}")
            ->assertOk()
            ->assertJsonPath('data.category.id', $category->id);

        $this->patchJson("/api/products/{$productId}", [
            'name' => 'Updated Novel',
            'category_id' => $updatedCategory->id,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Novel')
            ->assertJsonPath('data.category.name', 'Music');

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'name' => 'Updated Novel',
            'category_id' => $updatedCategory->id,
        ]);

        $this->deleteJson("/api/products/{$productId}")->assertNoContent();

        $this->assertDatabaseMissing('products', ['id' => $productId]);
    }

    public function test_product_creation_rejects_an_unknown_category(): void
    {
        $this->postJson('/api/products', [
            'name' => 'Novel',
            'price' => 12.50,
            'stock' => 5,
            'category_id' => 999,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_list_rejects_unsupported_sort_columns(): void
    {
        $this->getJson('/api/products?sort=password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort');
    }
}
