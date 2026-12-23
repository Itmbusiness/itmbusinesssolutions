<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppFloatTest extends TestCase
{
    use RefreshDatabase;

    public function test_floating_whatsapp_button_renders_on_public_pages_when_whatsapp_is_configured(): void
    {
        Setting::put('contact.whatsapp', '+263 775 423 197', 'contact');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('wa-float-wrap')
            ->assertSee('wa-float-ring-1')
            ->assertSee('wa-float-ring-2')
            ->assertSee('data-analytics-label="floating-button"', false)
            ->assertSee('https://wa.me/263775423197', false);
    }

    public function test_floating_whatsapp_button_is_omitted_when_whatsapp_setting_is_empty(): void
    {
        Setting::put('contact.whatsapp', '', 'contact');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('wa-float-wrap');
    }
}
