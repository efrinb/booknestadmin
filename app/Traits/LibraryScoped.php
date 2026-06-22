<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait LibraryScoped
{
    /**
     * Apply library scope globally in API context.
     * Usage: $query->forLibrary($libraryId)
     */
    public function scopeForLibrary(Builder $query, int $libraryId): Builder
    {
        return $query->where($this->getTable() . '.library_id', $libraryId);
    }
}
