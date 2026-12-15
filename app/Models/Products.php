<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Products extends Model
{
    protected $fillable = [
        'category_id',
        'product_name',
        'price',
        'stock',
        'image'
    ];

    public function getImageAttribute($value): ?string
    {
        return $value === null
            ? null
            : asset('storage/'.ltrim($value, '/'));
    }

    public function category()
    {
        return $this->belongsTo(Categories::class, 'category_id');
    }

    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetails::class, 'product_id');
    }

    public function sizes()
    {
        return $this->hasMany(
            ProductSize::class,
            'product_id'
        );
    }
}
