<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;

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

    public function adminIndex(Request $request)
    {
        $products = Product::when($request->category, fn ($q) => $q->where('category', $request->category))
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json($products);
    }

    public function store(StoreProductRequest $request)
    {
        $product = Product::create([
            'name'            => $request->name,
            'category'        => $request->category,
            'description'     => $request->description,
            'price'           => $request->price,
            'stock_quantity'  => $request->stock_quantity,
            'image_url'       => $request->image_url,
            'external_link'   => $request->external_link,
            'is_active'       => $request->boolean('is_active', true),
            'added_by'        => $request->user()->id,
        ]);

        return response()->json($product, 201);
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        $product->update($request->only([
            'name', 'category', 'description', 'price', 'stock_quantity',
            'image_url', 'external_link', 'is_active',
        ]));

        return response()->json($product->fresh());
    }

    public function destroy(Product $product)
    {
        // Soft-disable rather than hard-delete — a hard delete would break the
        // product_id foreign key on any existing order_items referencing it.
        $product->update(['is_active' => false]);

        return response()->json(['message' => 'Product deactivated.']);
    }
}
