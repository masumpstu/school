<?php

namespace App\Models;

class Book extends TenantModel
{
    protected $table = 'books';

    public function bookCategory() { return $this->belongsTo(BookCategory::class, 'book_category_id'); }
}
