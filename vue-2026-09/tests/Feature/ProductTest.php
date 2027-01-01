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
}
