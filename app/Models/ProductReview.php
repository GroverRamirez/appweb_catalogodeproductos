<?php

namespace App\Models;

use App\Models\Concerns\HasSpanishAliases;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductReview extends Model
{
    use HasSpanishAliases;

    protected $table = 'resenas_productos';

    protected $fillable = [
        'product_id',
        'producto_id',
        'user_id',
        'usuario_id',
        'rating',
        'calificacion',
        'comment',
        'comentario',
        'is_approved',
        'es_aprobado',
    ];

    protected function casts(): array
    {
        return [
            'calificacion' => 'integer',
            'es_aprobado' => 'boolean',
        ];
    }

    protected function aliases(): array
    {
        return [
            'product_id' => 'producto_id',
            'user_id' => 'usuario_id',
            'rating' => 'calificacion',
            'comment' => 'comentario',
            'is_approved' => 'es_aprobado',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'producto_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('es_aprobado', true);
    }
}
