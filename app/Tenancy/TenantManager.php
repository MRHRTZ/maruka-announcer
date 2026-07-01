<?php

namespace App\Tenancy;

use App\Models\Station;
use Illuminate\Support\Facades\Session;

class TenantManager
{
    protected ?Station $currentTenant = null;

    /**
     * Get the current active tenant.
     */
    public function getTenant(): ?Station
    {
        return $this->currentTenant;
    }

    /**
     * Get the current active tenant ID.
     */
    public function getTenantId(): ?int
    {
        return $this->currentTenant ? $this->currentTenant->id : null;
    }

    /**
     * Set the current active tenant.
     */
    public function setTenant(?Station $tenant): void
    {
        $this->currentTenant = $tenant;
    }

    /**
     * Check if a tenant is set.
     */
    public function hasTenant(): bool
    {
        return $this->currentTenant !== null;
    }
}
