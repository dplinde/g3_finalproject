<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_id', 'category_id', 'name', 'slug', 'description',
        'price', 'stock', 'images', 'status', 'views', 'rating_avg'
    ];

    protected $casts = [
        'images' => 'array',
        'price' => 'decimal:2',
    ];

    // Relationships
    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    // Scopes for filtering
    public function scopeActive($query)
    {
        return $query->where('status', 'active')->where('stock', '>', 0);
    }

    // Helper methods
    public function isInStock()
    {
        return $this->stock > 0;
    }

    public function updateRating()
    {
        $avg = $this->reviews()->avg('rating') ?? 0;
        $this->update(['rating_avg' => round($avg, 2)]);
    }
}
