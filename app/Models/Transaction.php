<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'kode', 'product_id', 'buyer_id', 'seller_id',
        'harga', 'status', 'catatan_admin',
    ];

    protected $casts = ['harga' => 'integer'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function isSelesai(): bool
    {
        return in_array($this->status, ['Selesai', 'Refund', 'Batal'], true);
    }
}
