<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WinnerLog extends Model
{
    protected $fillable = ['user_id', 'game_id', 'amount'];
}
