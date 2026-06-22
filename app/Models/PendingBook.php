<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PendingBook extends Model
{
    use HasFactory;

    protected $fillable = [
        'library_id', 'title', 'author', 'isbn', 'publisher', 
        'published_year', 'genre', 'description', 'cover_url', 
        'barcode', 'status'
    ];

    public function library()
    {
        return $this->belongsTo(Library::class);
    }
}
