<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Edc\EdcSite;
use App\Models\Edc\EdcStudy;
use App\Models\Edc\EdcSubject;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait ResolvesIwrsAccess
{
    protected function accessibleStudyIdsQuery(User $user): Builder
    {
        $query = EdcStudy::query()->select('studies.id');

        if ($user->isSuperAdmin() || $user->isGlobalOperationsRole()) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($user): void {
            $builder->whereHas('users', fn (Builder $relation) => $relation->where('users.id', $user->id));

            if ($user->isPiLikeRole()) {
                $builder->orWhereHas('sites', fn (Builder $relation) => $relation->where('pi_user_id', $user->id));
            }
        });
    }

    protected function accessibleStudiesQuery(User $user): Builder
    {
        $query = EdcStudy::query()->orderBy('protocol_number');

        if ($user->isSuperAdmin() || $user->isGlobalOperationsRole()) {
            return $query;
        }

        return $query->whereIn('studies.id', $this->accessibleStudyIdsQuery($user));
    }

    protected function accessibleSitesQuery(User $user): Builder
    {
        $query = EdcSite::query()->orderBy('site_code');

        if ($user->isSuperAdmin() || $user->isGlobalOperationsRole()) {
            return $query;
        }

        $query->whereIn('study_id', $this->accessibleStudyIdsQuery($user));

        if ($user->isPiLikeRole()) {
            $query->where('pi_user_id', $user->id);
        }

        return $query;
    }

    protected function accessibleSubjectsQuery(User $user): Builder
    {
        $query = EdcSubject::query()->orderByDesc('id');

        if ($user->isSuperAdmin() || $user->isGlobalOperationsRole()) {
            return $query;
        }

        $query->whereIn('study_id', $this->accessibleStudyIdsQuery($user));

        if ($user->isPiLikeRole()) {
            $query->whereIn('site_id', $this->accessibleSitesQuery($user)->select('sites.id'));
        }

        return $query;
    }

    protected function scopeIwrsQueryForUser(User $user, Builder $query, string $studyColumn = 'study_id', ?string $siteColumn = 'site_id'): Builder
    {
        if ($user->isSuperAdmin() || $user->isGlobalOperationsRole()) {
            return $query;
        }

        $query->whereIn($studyColumn, $this->accessibleStudyIdsQuery($user));

        if ($user->isPiLikeRole() && $siteColumn) {
            $query->whereIn($siteColumn, $this->accessibleSitesQuery($user)->select('sites.id'));
        }

        return $query;
    }
}
