<?php

namespace App\Models;

class BookIssue extends TenantModel
{
    protected $table = 'book_issues';

    public function book() { return $this->belongsTo(Book::class, 'book_id'); }
    public function student() { return $this->belongsTo(Student::class, 'student_id'); }
    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
}
