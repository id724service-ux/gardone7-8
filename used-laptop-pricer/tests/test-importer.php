<?php
use PHPUnit\Framework\TestCase;

final class ImporterTest extends TestCase {
    public function test_class_exists(): void {
        $this->assertTrue(class_exists('ULP_Importer'));
    }
}