<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Soporte\VerificadorDeAislamiento;

abstract class TestCase extends BaseTestCase
{
    /**
     * Fase 6.7.5.1 (R-77): antes de que RefreshDatabase o cualquier otro rasgo
     * toque la base, se comprueba a qué base apunta de verdad este proceso.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        VerificadorDeAislamiento::verificar($app);

        return $app;
    }
}
