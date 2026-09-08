<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::where('is_active', true)
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->orderBy('name')
            ->paginate(20);

        return response()->json($products);
    }

    public function show(Product $product)
    {
        abort_if(!$product->is_active, 404);

        return response()->json($product);
    }
}
