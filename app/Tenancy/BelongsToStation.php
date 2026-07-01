<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\App;

trait BelongsToStation
{
    public static function bootBelongsToStation()
    {
        static::creating(function ($model) {
            $tenantManager = App::make(TenantManager::class);
            if ($tenantManager->hasTenant() && !$model->station_id) {
                $model->station_id = $tenantManager->getTenantId();
            }
        });

        static::addGlobalScope('station', function (Builder $builder) {
            $tenantManager = App::make(TenantManager::class);
            if ($tenantManager->hasTenant()) {
                $builder->where($builder->getModel()->getTable() . '.station_id', $tenantManager->getTenantId());
            }
        });
    }

    public function station()
    {
        return $this->belongsTo(\App\Models\Station::class);
    }
}
