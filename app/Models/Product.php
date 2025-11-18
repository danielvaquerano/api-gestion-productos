<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'stock',
        'category',
        'user_id',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
    ];

    // Relación con el usuario que creó el producto
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relación con las valoraciones
    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    // Calcular promedio de valoraciones
    public function averageRating()
    {
        return $this->ratings()->avg('rating');
    }

    // Contar total de valoraciones
    public function totalRatings()
    {
        return $this->ratings()->count();
    }
}