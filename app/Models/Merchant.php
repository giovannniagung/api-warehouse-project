<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Merchant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'address',
        'photo',
        'phone',
        'keeper_id'
    ];

    /**
     * Relasi ke User (Keeper).
     */
    public function keeper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'keeper_id');
    }

    /**
     * Relasi ke Products melalui jadual pivot merchant_products.
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'merchant_products')
            ->withPivot('stock')
            ->withPivot('warehouse_id')
            ->withTimestamps();
    }

    /**
     * Relasi ke Transactions.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Accessor untuk mendapatkan URL penuh bagi foto pedagang.
     */
    public function getPhotoAttribute($value)
    {
        if (!$value) {
            return null; // No image available
        }

        return url(Storage::url($value));
    }
}
