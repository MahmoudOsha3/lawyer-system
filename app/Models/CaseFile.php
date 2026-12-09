<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Models\Concerns\BelongsToWorkspace;

class CaseFile extends Model
{
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'case_id',
        'file',
        'title'
    ];

    protected $appends = ['file_type' , 'file_size' , 'download_url'];

    public function getFileTypeAttribute()
    {
        return pathinfo($this->file, PATHINFO_EXTENSION);
    }

        public function getFileSizeAttribute()
    {
            $disk = Storage::disk('private_files')->exists($this->file)
                ? 'private_files'
                : 'files';

            if (Storage::disk($disk)->exists($this->file)) {
                $size = Storage::disk($disk)->size($this->file);
            if ($size >= 1024 * 1024) {
                return round($size / (1024 * 1024), 2) . ' MB';
            } elseif ($size >= 1024) {
                return round($size / 1024, 2) . ' KB';
            } else {
                return $size . ' B';
            }
        }
        return 'غير معروف';
    }

    public function getDownloadUrlAttribute()
    {
        return route('case-files.download', $this);
    }

    protected function workspaceParentKeys(): array
    {
        return ['case_id' => Cases::class];
    }
}
