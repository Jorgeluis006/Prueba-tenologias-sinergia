<?php
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../helpers/Validator.php';

class PatientTest extends TestCase
{
    public function testCorreoValido()
    {
        $this->assertTrue(Validator::email('correo@demo.com'));
        $this->assertFalse(Validator::email('correo-malo'));
    }
}
