<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToWorkspace;

class CaseSession extends Model
{
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'case_id',
        'session_date',
        'session_result',
        'next_session'
    ];

    protected $casts = [
        'session_date' => 'date',
        'next_session' => 'date',
    ];

    public function case()
    {
        return $this->belongsTo(Cases::class, 'case_id');
    }

    protected function workspaceParentKeys(): array
    {
        return ['case_id' => Cases::class];
    }
}



