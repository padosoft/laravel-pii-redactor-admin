<?php

declare(strict_types=1);

namespace Padosoft\PiiRedactorAdmin\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CoreCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('pii-redactor-admin.enabled', true);
    }

    public function test_status_reports_installed_core_package_version(): void
    {
        $this->getJson('/pii-redactor-admin/api/status')
            ->assertOk()
            ->assertJsonPath('core.name', 'padosoft/laravel-pii-redactor')
            ->assertJsonPath('core.version', $this->corePackageVersion());
    }

    public function test_status_strategies_follow_the_installed_core_factory(): void
    {
        $strategies = $this->getJson('/pii-redactor-admin/api/status')
            ->assertOk()
            ->json('strategies');

        $this->assertSame($this->advertisedStrategies(), $strategies);
        $this->assertContains('mask', $strategies);
        $this->assertContains('hash', $strategies);
        $this->assertContains('tokenise', $strategies);
        $this->assertContains('drop', $strategies);

        if ($this->coreIsAtLeast('2.0.0')) {
            $this->assertContains('numbered', $strategies);
        } else {
            $this->assertNotContains('numbered', $strategies);
        }
    }

    public function test_numbered_strategy_redacts_without_echoing_raw_pii(): void
    {
        if (! in_array('numbered', $this->advertisedStrategies(), true)) {
            $this->markTestSkipped('The numbered strategy is available from core 2.0.');
        }

        $email = 'mario.rossi@example.test';

        $this->postJson('/pii-redactor-admin/api/redact', [
            'text' => 'Contact '.$email,
            'strategy' => 'numbered',
        ])->assertOk()
            ->assertJsonPath('strategy', 'numbered')
            ->assertJsonMissing([$email])
            ->assertSee('[email-1]', false);
    }

    public function test_scan_follows_core_italian_address_and_phone_rules(): void
    {
        $addressWithoutCivic = $this->postJson('/pii-redactor-admin/api/scan', [
            'text' => 'Piazza della Signoria',
        ])->assertOk();

        $addressWithCivic = $this->postJson('/pii-redactor-admin/api/scan', [
            'text' => 'Via Roma 12',
        ])->assertOk();

        $groupedMobile = $this->postJson('/pii-redactor-admin/api/scan', [
            'text' => 'Call 333 123 4567 now',
        ])->assertOk();

        $dateLikeDigits = $this->postJson('/pii-redactor-admin/api/scan', [
            'text' => 'Meeting 12/03/2026',
        ])->assertOk();

        $this->assertSame(1, (int) $addressWithCivic->json('report.counts.address_it'));

        if ($this->coreIsAtLeast('2.0.0')) {
            $this->assertNull($addressWithoutCivic->json('report.counts.address_it'));
            $this->assertSame(1, (int) $groupedMobile->json('report.counts.phone_it'));
            $this->assertNull($dateLikeDigits->json('report.counts.phone_it'));
        } else {
            $this->assertSame(1, (int) $addressWithoutCivic->json('report.counts.address_it'));
        }

        $this->assertStringNotContainsString('Via Roma 12', $addressWithCivic->getContent());
        $this->assertStringNotContainsString('Piazza della Signoria', $addressWithoutCivic->getContent());
    }

    public function test_settings_expose_core_two_tuning_without_secrets(): void
    {
        $response = $this->getJson('/pii-redactor-admin/api/settings')->assertOk();

        if ($this->coreIsAtLeast('2.0.0')) {
            $response->assertJsonPath('redactor.address_it.min_confidence', 0.5)
                ->assertJsonPath('redactor.placeholders.include_originals', false)
                ->assertJsonMissingPath('redactor.salt')
                ->assertJsonMissingPath('redactor.placeholders.secret');
        } else {
            $response->assertJsonMissingPath('redactor.address_it')
                ->assertJsonMissingPath('redactor.placeholders');
        }
    }

    public function test_token_maps_are_scoped_to_the_active_tenant_when_supported(): void
    {
        $this->app['config']->set('pii-redactor.token_store.driver', 'database');

        if (! Schema::hasColumn('pii_token_maps', 'tenant_id')) {
            $this->markTestSkipped('Tenant-scoped token maps require core 1.4 or later.');
        }

        DB::table('pii_token_maps')->insert([
            [
                'tenant_id' => 'default',
                'token' => '[tok:email:aaaaaaaaaaaa]',
                'original' => 'default-tenant@example.test',
                'detector' => 'email',
            ],
            [
                'tenant_id' => 'other-tenant',
                'token' => '[tok:email:bbbbbbbbbbbb]',
                'original' => 'other-tenant@example.test',
                'detector' => 'email',
            ],
        ]);

        $this->getJson('/pii-redactor-admin/api/token-maps')
            ->assertOk()
            ->assertJsonPath('maps.total', 1)
            ->assertJsonPath('maps.data.0.token', '[tok:email:aaaaaaaaaaaa]')
            ->assertJsonMissingPath('maps.data.0.original')
            ->assertJsonMissingPath('maps.data.0.tenant_id')
            ->assertJsonMissing(['[tok:email:bbbbbbbbbbbb]'])
            ->assertJsonMissing(['default-tenant@example.test'])
            ->assertJsonMissing(['other-tenant@example.test']);
    }
}
