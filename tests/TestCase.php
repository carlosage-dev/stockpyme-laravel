<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Seguro: los tests con RefreshDatabase borran y crean todas las tablas.
    // Si por error apuntan a la base de datos de verdad (MariaDB), paramos antes de tocar nada.
    public function createApplication()
    {
        $app = parent::createApplication();

        $conexion = $app['config']['database.default'];
        $baseDeDatos = $app['config']["database.connections.$conexion.database"];

        if ($conexion !== 'sqlite' || $baseDeDatos !== ':memory:') {
            $this->fail("Los tests deben usar SQLite en memoria y están usando $conexion ($baseDeDatos). Revisa phpunit.xml.");
        }

        return $app;
    }
}
