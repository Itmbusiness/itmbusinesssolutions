<?php

namespace Tests\Feature;

use Tests\TestCase;

class BrandingTest extends TestCase
{
    public function test_sign_in_page_uses_full_company_name(): void
    {
        $this->withoutVite();
        $this->assertSame('ITM Business Solutions', config('app.name'));
        $this->get(route('login'))->assertOk()->assertSee('ITM Business Solutions')->assertDontSee('Laravel');
    }
}
