<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Borrow extends Model
{
    protected $fillable = [
        "id",
        "book_id",
        "user_id",
        "qty",
        "start_borrow",
        "end_borrow",
        "return_borrow",
        "fine"
    ];
}
