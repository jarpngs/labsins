<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_homepage_shows_the_inspection_landing_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Pemeriksaan alat lab, tercatat setiap hari.')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('peminjaman.permohonan.create').'"', false)
            ->assertSee('Ajukan pinjaman')
            ->assertSee('href="#alur"', false)
            ->assertSee('href="#pencatatan"', false);
    }
}
