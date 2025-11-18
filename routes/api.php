<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\RatingController;

// Ruta de bienvenida
Route::get('/', function () {
    return response()->json([
        'message' => 'API de Gestión de Productos',
        'version' => '1.0.0',
        'endpoints' => [
            'Autenticación' => [
                'POST /api/register' => 'Registrar usuario',
                'POST /api/login' => 'Iniciar sesión',
                'POST /api/logout' => 'Cerrar sesión (auth)',
                'POST /api/refresh' => 'Refrescar token (auth)',
                'GET /api/me' => 'Usuario actual (auth)',
            ],
            'Productos' => [
                'GET /api/products' => 'Listar productos (auth)',
                'POST /api/products' => 'Crear producto (auth)',
                'GET /api/products/{id}' => 'Ver producto (auth)',
                'PUT /api/products/{id}' => 'Actualizar producto (auth)',
                'DELETE /api/products/{id}' => 'Eliminar producto (auth)',
                'GET /api/products/top/rated' => 'Producto mejor valorado (auth)',
            ],
            'Valoraciones' => [
                'GET /api/products/{id}/ratings' => 'Ver valoraciones de un producto (auth)',
                'POST /api/products/{id}/ratings' => 'Agregar valoración (auth)',
                'PUT /api/products/{id}/ratings/{ratingId}' => 'Actualizar valoración (auth)',
                'DELETE /api/products/{id}/ratings/{ratingId}' => 'Eliminar valoración (auth)',
            ]
        ]
    ]);
});

// Rutas públicas (sin autenticación)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas (requieren autenticación)
Route::middleware('auth:sanctum')->group(function () {
    
    // Autenticación
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::get('/me', [AuthController::class, 'me']);
    
    // Productos
    Route::get('/products/top/rated', [ProductController::class, 'topRated']);
    Route::apiResource('products', ProductController::class);
    
    // Valoraciones
    Route::get('/products/{product}/ratings', [RatingController::class, 'index']);
    Route::post('/products/{product}/ratings', [RatingController::class, 'store']);
    Route::put('/products/{product}/ratings/{rating}', [RatingController::class, 'update']);
    Route::delete('/products/{product}/ratings/{rating}', [RatingController::class, 'destroy']);
});