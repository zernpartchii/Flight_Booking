<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Airline extends Model
{
    use HasFactory;
    protected $table = 'airline';
    protected $primarykey = 'airline_id';
    protected $fillable = ['name','seats'];
}
