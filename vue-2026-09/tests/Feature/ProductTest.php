<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_products(): void
    {
        $response = $this->get('/products');

        $response->assertRedirect('/login');
    }

    public function test_products_page_lists_products(): void
    {
        $user = User::factory()->create();
        $products = Product::factory(2)->create();

        $response = $this->actingAs($user)->get('/products');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products')
            ->has('products', 2)
            ->where('products.0.name', $products[0]->name)
            ->where('products.0.price', $products[0]->price));
    }

    public function test_products_can_be_filtered_by_name(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['name' => 'Ноутбук Aurora 15']);
        Product::factory()->create(['name' => 'Мышь GlideLight']);

        $response = $this->actingAs($user)->get('/products?search=Ноут');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products')
            ->has('products', 1)
            ->where('products.0.name', 'Ноутбук Aurora 15')
            ->where('filters.search', 'Ноут'));
    }

    public function test_search_without_matches_returns_empty_list(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['name' => 'Ноутбук Aurora 15']);

        $response = $this->actingAs($user)->get('/products?search=Кофемашина');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products')
            ->has('products', 0)
            ->where('filters.search', 'Кофемашина'));
    }

    public function test_products_can_be_filtered_by_category(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['name' => 'Ноутбук', 'category' => 'Электроника']);
        Product::factory()->create(['name' => 'Рюкзак', 'category' => 'Аксессуары']);

        $response = $this->actingAs($user)->get('/products?category=Аксессуары');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products')
            ->has('products', 1)
            ->where('products.0.name', 'Рюкзак')
            ->where('filters.category', 'Аксессуары'));
    }

    public function test_products_can_be_filtered_by_price_range(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['name' => 'Дешёвый', 'price' => 1000]);
        Product::factory()->create(['name' => 'Дорогой', 'price' => 50000]);

        $response = $this->actingAs($user)->get('/products?price_from=10000&price_to=60000');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products')
            ->has('products', 1)
            ->where('products.0.name', 'Дорогой')
            ->where('filters.price_from', '10000')
            ->where('filters.price_to', '60000'));
    }

    public function test_non_numeric_price_filters_are_ignored(): void
    {
        $user = User::factory()->create();
        Product::factory(2)->create();

        $response = $this->actingAs($user)->get('/products?price_from=abc');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products')
            ->has('products', 2)
            ->where('filters.price_from', ''));
    }

    public function test_categories_are_passed_to_the_page(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['category' => 'Электроника']);
        Product::factory()->create(['category' => 'Аксессуары']);
        Product::factory()->create(['category' => 'Электроника']);

        $response = $this->actingAs($user)->get('/products');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products')
            ->where('categories', ['Аксессуары', 'Электроника']));
    }
}
