<?php

namespace App\Models;

class Book extends TenantModel
{
    public function bookCategory() { return $this->belongsTo(BookCategory::class, 'book_category_id'); }
}
