<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * Display the product catalog.
     */
    public function index(): Response
    {
        return Inertia::render('Products', [
            'products' => Product::orderBy('id')->get(),
        ]);
    }
}
