<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportError extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'source_file',
        'line_number',
        'raw_line',
        'error_message',
    ];
}