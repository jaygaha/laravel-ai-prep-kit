<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Macros;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EloquentBuilderMacros
{
    public static function register(): void
    {
        Builder::macro('whereActive', function (): Builder {
            /** @var Builder<Model> $this */
            return $this->where('is_active', true);
        });

        Builder::macro('whereInactive', function (): Builder {
            /** @var Builder<Model> $this */
            return $this->where('is_active', false);
        });

        Builder::macro('whereBelongsToAuth', function (string $foreignKey = 'user_id'): Builder {
            /** @var Builder<Model> $this */
            $userId = auth()->id();

            return $this->where($foreignKey, $userId);
        });

        Builder::macro('paginateForApi', function (int $defaultPerPage = 15): mixed {
            /** @var Builder<Model> $this */
            $perPage = (int) request()->input('per_page', $defaultPerPage);
            $perPage = min(max($perPage, 1), 100);

            return $this->paginate($perPage);
        });
    }
}
