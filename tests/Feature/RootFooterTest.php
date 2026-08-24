<?php

namespace Tests\Feature;

use Tests\TestCase;

class RootFooterTest extends TestCase
{
    public function test_root_footer_keeps_institution_and_uses_safe_developer_link(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Perpustakaan UIN Ar-Raniry')
            ->assertSee('Developed by')
            ->assertSee('href="https://syukur.dev"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('referrerpolicy="no-referrer"', false);
    }
}
