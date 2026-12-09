<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToWorkspace;

class CasePayment extends Model
{
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'case_id',
        'amount',
        'payment_date',
        'notes'
    ];

    protected $casts = [
        'payment_date' => 'date',
    ];

    public function case()
    {
        return $this->belongsTo(Cases::class , 'case_id') ;
    }

    protected function workspaceParentKeys(): array
    {
        return ['case_id' => Cases::class];
    }
}
