<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ProductController extends Controller
{
    // where we keep the json file
    private string $dataFile = 'data/products.json';

    /**
     * Load products from JSON storage.
     * Returns an empty array if file doesn't exist yet.
     */
    private function loadProducts(): array
    {
        if (!Storage::exists($this->dataFile)) {
            return [];
        }

        $raw = Storage::get($this->dataFile);
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Persist the products array back to JSON.
     */
    private function saveProducts(array $products): void
    {
        Storage::put($this->dataFile, json_encode($products, JSON_PRETTY_PRINT));
    }

    /**
     * Show the main page.
     */
    public function index()
    {
        $products = $this->loadProducts();
        return view('products.index', compact('products'));
    }

    /**
     * Return all products as JSON (used by the AJAX table refresh).
     */
    public function fetchAll()
    {
        $products = $this->loadProducts();

        // sort by datetime descending so newest is on top
        usort($products, fn($a, $b) => strtotime($b['datetime']) - strtotime($a['datetime']));

        return response()->json([
            'success' => true,
            'products' => $products,
        ]);
    }

    /**
     * Store a new product submitted via AJAX.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_name'  => 'required|string|max:255',
            'quantity'      => 'required|integer|min:0',
            'price'         => 'required|numeric|min:0',
        ]);

        $products = $this->loadProducts();

        $newProduct = [
            'id'           => uniqid('prod_', true),
            'product_name' => trim($validated['product_name']),
            'quantity'     => (int) $validated['quantity'],
            'price'        => (float) $validated['price'],
            'datetime'     => Carbon::now()->toDateTimeString(),
            'total_value'  => (int) $validated['quantity'] * (float) $validated['price'],
        ];

        $products[] = $newProduct;
        $this->saveProducts($products);

        return response()->json([
            'success' => true,
            'message' => 'Product saved.',
            'product' => $newProduct,
        ]);
    }

    /**
     * Return a single product for the edit form (AJAX).
     */
    public function edit(string $id)
    {
        $products = $this->loadProducts();
        $product  = collect($products)->firstWhere('id', $id);

        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Product not found.'], 404);
        }

        return response()->json(['success' => true, 'product' => $product]);
    }

    /**
     * Update an existing product (AJAX).
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'product_name' => 'required|string|max:255',
            'quantity'     => 'required|integer|min:0',
            'price'        => 'required|numeric|min:0',
        ]);

        $products = $this->loadProducts();
        $found    = false;

        foreach ($products as &$product) {
            if ($product['id'] === $id) {
                $product['product_name'] = trim($validated['product_name']);
                $product['quantity']     = (int) $validated['quantity'];
                $product['price']        = (float) $validated['price'];
                $product['total_value']  = (int) $validated['quantity'] * (float) $validated['price'];
                $found = true;
                break;
            }
        }
        unset($product);

        if (!$found) {
            return response()->json(['success' => false, 'message' => 'Product not found.'], 404);
        }

        $this->saveProducts($products);

        return response()->json(['success' => true, 'message' => 'Product updated.']);
    }
}
