<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Lo básico del enrutado. La portada tiene su propia prueba. */
class ExampleTest extends TestCase
{
    public function test_el_panel_pide_iniciar_sesion(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }
}
