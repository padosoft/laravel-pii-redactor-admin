<?php

declare(strict_types=1);

namespace Padosoft\PiiRedactorAdmin\Http\Controllers\Concerns;

use Symfony\Component\HttpKernel\Exception\HttpException;

trait ResolvesAdminTenant
{
    /**
     * Resolve the active tenant for admin listings that honour the core vault.
     *
     * An empty resolver result is a host misconfiguration. Falling back to the
     * default tenant would leak another tenant's metadata, so the request fails.
     */
    protected function currentTenantId(): string
    {
        $resolverClass = 'Padosoft\\PiiRedactor\\Contracts\\TenantResolver';
        if (interface_exists($resolverClass) && app()->bound($resolverClass)) {
            $tenantId = app($resolverClass)->currentTenantId();
            if (! is_string($tenantId) || trim($tenantId) === '') {
                throw new HttpException(500, 'The PII redactor tenant resolver returned an empty tenant id.');
            }

            return $tenantId;
        }

        $configured = config('pii-redactor.tenant.default_id', 'default');

        return is_string($configured) && $configured !== '' ? $configured : 'default';
    }
}
