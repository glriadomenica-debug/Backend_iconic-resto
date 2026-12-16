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
        'image',
    ];

    public function getImageAttribute($value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $value) === 1) {
            return $value;
        }

        $path = 'storage/'.ltrim($value, '/');
        $url = asset($path);

        if (config('app.env') === 'production' && str_starts_with(strtolower($url), 'http://')) {
            return 'https://'.substr($url, 7);
        }

        return $url;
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
