<?php
if (!defined('ABSPATH')) { exit; }

class ULP_Calculator {
    private array $settings;

    public function __construct(array $settings) {
        $this->settings = $settings;
    }

    public function calculate(array $items): array {
        // items: ['cpu'=>[], 'ram'=>[], 'gpu'=>[], 'storage'=>['type'=>'SSD|HDD|BOTH', 'ssd'=>[], 'hdd'=>[]]]
        $weights = $this->settings['weights'];

        $cpu_price = (float)($items['cpu']['base_price'] ?? 0);
        $ram_price = (float)($items['ram']['base_price'] ?? 0);
        $gpu_price = (float)($items['gpu']['base_price'] ?? 0);
        $storage_price = $this->calculate_storage_price($items['storage'] ?? []);

        $weighted_sum =
            $cpu_price * $weights['cpu'] +
            $ram_price * $weights['ram'] +
            $gpu_price * $weights['gpu'] +
            $storage_price * $weights['storage'];

        $range_min = (float)$this->settings['range_min'];
        $range_max = (float)$this->settings['range_max'];

        $min_price = $weighted_sum * $range_min;
        $max_price = $weighted_sum * $range_max;
        $final_price = $max_price; // choose top of range by default

        // Apply floor/ceiling if configured (non-zero)
        $floor = (float)($this->settings['price_floor'] ?? 0);
        $ceiling = (float)($this->settings['price_ceiling'] ?? 0);
        if ($floor > 0) { $final_price = max($final_price, $floor); }
        if ($ceiling > 0) { $final_price = min($final_price, $ceiling); }

        $formatted = $this->format_price($final_price);

        return [
            'price' => $final_price,
            'formatted' => $formatted,
            'range' => [ 'min' => $min_price, 'max' => $max_price ],
            'breakdown' => [
                'cpu' => $cpu_price,
                'ram' => $ram_price,
                'gpu' => $gpu_price,
                'storage' => $storage_price,
                'weights' => $weights
            ]
        ];
    }

    private function calculate_storage_price(array $storage): float {
        if (empty($storage)) return 0.0;
        $policy = $this->settings['both_policy'] ?? 'sum';
        if (($storage['type'] ?? '') !== 'BOTH') {
            return (float)($storage['base_price'] ?? 0);
        }
        $ssd = (float)($storage['ssd']['base_price'] ?? 0);
        $hdd = (float)($storage['hdd']['base_price'] ?? 0);
        switch ($policy) {
            case 'max':
                return max($ssd, $hdd);
            case 'weighted':
                $wSsd = (float)($this->settings['both_weight_ssd'] ?? 0.7);
                $wHdd = (float)($this->settings['both_weight_hdd'] ?? 0.3);
                return $ssd * $wSsd + $hdd * $wHdd;
            case 'sum':
            default:
                return $ssd + $hdd;
        }
    }

    private function format_price(float $price): string {
        $rounding = (int)($this->settings['rounding'] ?? 0);
        if ($rounding > 0) {
            $price = round($price / $rounding) * $rounding;
        }
        $th = $this->settings['thousand_separator'] ?? ',';
        $dec = $this->settings['decimal_separator'] ?? '.';
        $formatted = number_format($price, 0, $dec, $th);
        $symbol = $this->settings['currency_symbol'] ?? '';
        return $formatted . ' ' . $symbol;
    }
}