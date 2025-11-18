<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Listar todos los productos con sus promedios de valoración
     */
    public function index()
    {
        $products = Product::with(['user', 'ratings'])
            ->withCount('ratings')
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'price' => $product->price,
                    'stock' => $product->stock,
                    'category' => $product->category,
                    'created_by' => $product->user->name,
                    'average_rating' => round($product->averageRating(), 2),
                    'total_ratings' => $product->ratings_count,
                    'created_at' => $product->created_at,
                ];
            });

        return response()->json([
            'message' => 'Lista de productos',
            'products' => $products,
            'total' => $products->count()
        ]);
    }

    /**
     * Crear un nuevo producto
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'category' => 'nullable|string|max:255',
        ]);

        $product = Product::create([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'category' => $validated['category'] ?? null,
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Producto creado exitosamente',
            'product' => $product
        ], 201);
    }

    /**
     * Mostrar un producto específico con sus valoraciones
     */
    public function show($id)
    {
        $product = Product::with(['user', 'ratings.user'])->find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Producto no encontrado'
            ], 404);
        }

        return response()->json([
            'message' => 'Detalle del producto',
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'stock' => $product->stock,
                'category' => $product->category,
                'created_by' => $product->user->name,
                'average_rating' => round($product->averageRating(), 2),
                'total_ratings' => $product->totalRatings(),
                'ratings' => $product->ratings->map(function ($rating) {
                    return [
                        'id' => $rating->id,
                        'user' => $rating->user->name,
                        'rating' => $rating->rating,
                        'comment' => $rating->comment,
                        'created_at' => $rating->created_at,
                    ];
                }),
                'created_at' => $product->created_at,
            ]
        ]);
    }

    /**
     * Actualizar un producto
     */
    public function update(Request $request, $id)
    {
        try {
            $product = Product::find($id);

            if (!$product) {
                return response()->json([
                    'message' => 'Producto no encontrado'
                ], 404);
            }

            // Verificar que el usuario sea el creador del producto
            if ($product->user_id !== $request->user()->id) {
                return response()->json([
                    'message' => 'No tienes permiso para actualizar este producto'
                ], 403);
            }

            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'description' => 'sometimes|string',
                'price' => 'sometimes|numeric|min:0',
                'stock' => 'sometimes|integer|min:0',
                'category' => 'sometimes|nullable|string|max:255',
            ]);

            $product->update($validated);

            return response()->json([
                'message' => 'Producto actualizado exitosamente',
                'product' => $product
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al actualizar producto',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar un producto
     */
    public function destroy(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Producto no encontrado'
            ], 404);
        }

        // Verificar que el usuario sea el creador del producto
        if ($product->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para eliminar este producto'
            ], 403);
        }

        $product->delete();

        return response()->json([
            'message' => 'Producto eliminado exitosamente'
        ]);
    }

    /**
     * Obtener el producto con mejor valoración
     */
    public function topRated()
    {
        $products = Product::with(['user', 'ratings'])
            ->withCount('ratings')
            ->get()
            ->filter(function ($product) {
                return $product->ratings_count > 0;
            })
            ->sortByDesc(function ($product) {
                return $product->averageRating();
            })
            ->first();

        if (!$products) {
            return response()->json([
                'message' => 'No hay productos con valoraciones aún'
            ], 404);
        }

        return response()->json([
            'message' => 'Producto con mejor valoración',
            'product' => [
                'id' => $products->id,
                'name' => $products->name,
                'description' => $products->description,
                'price' => $products->price,
                'stock' => $products->stock,
                'category' => $products->category,
                'average_rating' => round($products->averageRating(), 2),
                'total_ratings' => $products->ratings_count,
            ]
        ]);
    }
}