<?php

namespace App\Models\Traits;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

trait SoftDeletesWithUser
{
    public static function bootSoftDeletesWithUser()
    {
        static::deleting(function ($model) {
            if (! $model->isForceDeleting()) {
                $user = Auth::guard('web')->user();

                if ($user instanceof User) {
                    $model->deleted_by = $user->getKey();
                    $model->save();
                }

                // Soft delete children if relation method exists
                foreach ($model->getSoftDeleteRelations() as $relation) {
                    if (method_exists($model, $relation)) {
                        $model->{$relation}()->get()->each->delete();
                    }
                }
            }
        });

        static::restoring(function ($model) {
            $model->deleted_by = null;
            $model->timestamps = false;
            $model->saveQuietly();

            // Restore soft-deleted children if relation method exists
            foreach ($model->getSoftDeleteRelations() as $relation) {
                if (method_exists($model, $relation)) {
                    $model->{$relation}()->withTrashed()->get()->each->restore();
                }
            }
        });
    }

    // Child models with SoftDeletes to handle manually
    protected function getSoftDeleteRelations(): array
    {
        return [];
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
