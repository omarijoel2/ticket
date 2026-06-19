<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class setting extends Model
{
    use HasFactory;
    protected $fillable = [
        'box',
        'min_bet',
        'max_bet',
        'out_of',
        'winners_out_of',
        'min_winings',
        'max_winings'
    ];
}
