<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Rating;
use App\Models\Product;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    /**
     * Agregar una valoración a un producto
     */
    public function store(Request $request, $productId)
    {
        $product = Product::find($productId);

        if (!$product) {
            return response()->json([
                'message' => 'Producto no encontrado'
            ], 404);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        // Verificar si el usuario ya valoró este producto
        $existingRating = Rating::where('product_id', $productId)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($existingRating) {
            return response()->json([
                'message' => 'Ya has valorado este producto. Usa PUT para actualizar tu valoración.'
            ], 409);
        }

        $rating = Rating::create([
            'product_id' => $productId,
            'user_id' => $request->user()->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return response()->json([
            'message' => 'Valoración agregada exitosamente',
            'rating' => [
                'id' => $rating->id,
                'product_id' => $rating->product_id,
                'user' => $request->user()->name,
                'rating' => $rating->rating,
                'comment' => $rating->comment,
                'created_at' => $rating->created_at,
            ],
            'product_average_rating' => round($product->averageRating(), 2)
        ], 201);
    }

    /**
     * Listar valoraciones de un producto
     */
    public function index($productId)
    {
        $product = Product::find($productId);

        if (!$product) {
            return response()->json([
                'message' => 'Producto no encontrado'
            ], 404);
        }

        $ratings = Rating::where('product_id', $productId)
            ->with('user')
            ->latest()
            ->get()
            ->map(function ($rating) {
                return [
                    'id' => $rating->id,
                    'user' => $rating->user->name,
                    'rating' => $rating->rating,
                    'comment' => $rating->comment,
                    'created_at' => $rating->created_at,
                ];
            });

        return response()->json([
            'message' => 'Valoraciones del producto',
            'product_name' => $product->name,
            'average_rating' => round($product->averageRating(), 2),
            'total_ratings' => $ratings->count(),
            'ratings' => $ratings
        ]);
    }

    /**
     * Actualizar una valoración
     */
    public function update(Request $request, $productId, $ratingId)
    {
        $rating = Rating::where('id', $ratingId)
            ->where('product_id', $productId)
            ->first();

        if (!$rating) {
            return response()->json([
                'message' => 'Valoración no encontrada'
            ], 404);
        }

        // Verificar que el usuario sea el dueño de la valoración
        if ($rating->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para actualizar esta valoración'
            ], 403);
        }

        $validated = $request->validate([
            'rating' => 'sometimes|integer|min:1|max:5',
            'comment' => 'sometimes|nullable|string|max:1000',
        ]);

        $rating->update($validated);

        $product = Product::find($productId);

        return response()->json([
            'message' => 'Valoración actualizada exitosamente',
            'rating' => [
                'id' => $rating->id,
                'user' => $request->user()->name,
                'rating' => $rating->rating,
                'comment' => $rating->comment,
                'updated_at' => $rating->updated_at,
            ],
            'product_average_rating' => round($product->averageRating(), 2)
        ]);
    }

    /**
     * Eliminar una valoración
     */
    public function destroy(Request $request, $productId, $ratingId)
    {
        $rating = Rating::where('id', $ratingId)
            ->where('product_id', $productId)
            ->first();

        if (!$rating) {
            return response()->json([
                'message' => 'Valoración no encontrada'
            ], 404);
        }

        // Verificar que el usuario sea el dueño de la valoración
        if ($rating->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para eliminar esta valoración'
            ], 403);
        }

        $rating->delete();

        return response()->json([
            'message' => 'Valoración eliminada exitosamente'
        ]);
    }
}