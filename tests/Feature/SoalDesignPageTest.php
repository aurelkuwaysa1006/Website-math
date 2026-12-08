<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoalDesignPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_guides_students_to_real_learning_sections(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Belajar matematika')
            ->assertSee('Materi')
            ->assertSee('LKPD')
            ->assertSee('Kokurikuler')
            ->assertDontSee('Latihan 01 — Konsep Dasar Aritmetika');
    }
}
