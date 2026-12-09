<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use \App\Models\Concerns\BelongsToWorkspace;

    use HasFactory;

    protected $fillable = [
        'office_name',
        'office_phone',
        'mobile',
        'address',
        'working_hours',
        'tax_number',
        'office_email',
        'website',
        'bar_number',
        'bar_date',
        'bar_degree',
        'bar_status',
    ];
}
