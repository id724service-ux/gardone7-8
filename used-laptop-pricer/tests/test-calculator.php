<?php
use PHPUnit\Framework\TestCase;

final class CalculatorTest extends TestCase {
    public function test_calculates_with_weights_and_range(): void {
        $settings = [
            'weights' => [ 'cpu'=>0.4,'ram'=>0.2,'gpu'=>0.3,'storage'=>0.1 ],
            'range_min' => 0.9,
            'range_max' => 1.0,
            'price_floor' => 0,
            'price_ceiling' => 0,
            'both_policy' => 'sum',
            'thousand_separator' => ',',
            'decimal_separator' => '.',
            'currency_symbol' => 'تومان',
            'rounding' => 0
        ];
        $calc = new ULP_Calculator($settings);
        $items = [
            'cpu' => ['base_price'=>1000],
            'ram' => ['base_price'=>200],
            'gpu' => ['base_price'=>600],
            'storage' => ['type'=>'SSD','base_price'=>100]
        ];
        $res = $calc->calculate($items);
        $this->assertArrayHasKey('price', $res);
        $this->assertGreaterThan(0, $res['price']);
    }

    public function test_both_policy_weighted(): void {
        $settings = [
            'weights' => [ 'cpu'=>0,'ram'=>0,'gpu'=>0,'storage'=>1 ],
            'range_min' => 1,
            'range_max' => 1,
            'price_floor' => 0,
            'price_ceiling' => 0,
            'both_policy' => 'weighted',
            'both_weight_ssd' => 0.7,
            'both_weight_hdd' => 0.3,
            'thousand_separator' => ',',
            'decimal_separator' => '.',
            'currency_symbol' => 'تومان',
            'rounding' => 0
        ];
        $calc = new ULP_Calculator($settings);
        $items = [ 'storage' => [ 'type'=>'BOTH', 'ssd'=>['base_price'=>100], 'hdd'=>['base_price'=>50] ] ];
        $res = $calc->calculate($items);
        $this->assertEquals(85, $res['price']);
    }
}