<?php

namespace Tests\Feature\Ads;

use Tests\TestCase;

class AdSwitchTest extends TestCase
{
    public function test_both_ads_are_off_by_default(): void
    {
        $this->getJson('/api/v1/ads')
            ->assertOk()
            ->assertExactJson(['data' => ['wall' => false, 'opening' => false]]);
    }

    public function test_each_ad_has_its_own_switch(): void
    {
        config(['ads.wall' => true]);

        $this->getJson('/api/v1/ads')
            ->assertOk()
            ->assertExactJson(['data' => ['wall' => true, 'opening' => false]]);
    }
}
