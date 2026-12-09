<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use LogicException;

trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope('workspace', function (Builder $builder) {
            $user = Auth::user();
            $workspaceId = $user?->workspace_id;

            if ($workspaceId) {
                $builder->where(
                    $builder->getModel()->qualifyColumn('workspace_id'),
                    $workspaceId
                );
            } else {
                $builder->whereRaw('1 = 0');
            }
        });

        static::saving(function (Model $model) {
            $user = Auth::user();
            $workspaceId = $user?->workspace_id;

            if (! $workspaceId) {
                throw new LogicException('A workspace is required to save this record.');
            }

            if ($model->exists && (int) $model->workspace_id !== (int) $workspaceId) {
                throw new LogicException('Records cannot be moved between workspaces.');
            }

            $model->workspace_id = $workspaceId;

            foreach ($model->workspaceParentKeys() as $key => $parentModel) {
                if ($model->getAttribute($key) === null) {
                    continue;
                }

                if (! $parentModel::query()->whereKey($model->getAttribute($key))->exists()) {
                    throw ValidationException::withMessages([
                        $key => 'السجل المحدد غير موجود في هذا المكتب.',
                    ]);
                }
            }
        });
    }

    protected function workspaceParentKeys(): array
    {
        return [];
    }
}
