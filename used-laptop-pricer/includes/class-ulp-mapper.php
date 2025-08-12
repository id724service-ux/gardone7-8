<?php
if (!defined('ABSPATH')) { exit; }

class ULP_Mapper {
    private ULP_Repository $repo;

    public function __construct(ULP_Repository $repo) {
        $this->repo = $repo;
    }

    public function map_payload_to_items(array $payload): array {
        $result = [ 'cpu' => null, 'ram' => null, 'gpu' => null, 'storage' => null ];

        if (!empty($payload['cpu'])) {
            $cpu = $this->repo->find_exact_cpu(sanitize_text_field($payload['cpu']));
            if (!$cpu) throw new InvalidArgumentException(__('CPU not found', 'used-laptop-pricer'));
            $result['cpu'] = $cpu;
        }
        if (!empty($payload['ram'])) {
            $gb = (int)$payload['ram'];
            $ram = $this->repo->find_ram_by_size($gb);
            if (!$ram) throw new InvalidArgumentException(__('RAM not found', 'used-laptop-pricer'));
            $result['ram'] = $ram;
        }
        if (!empty($payload['gpu'])) {
            $gpu = $this->repo->find_exact_gpu(sanitize_text_field($payload['gpu']));
            if (!$gpu) throw new InvalidArgumentException(__('GPU not found', 'used-laptop-pricer'));
            $result['gpu'] = $gpu;
        }

        $storageType = sanitize_text_field($payload['storage_type'] ?? '');
        if ($storageType === 'BOTH') {
            $ssd_gb = (int)($payload['ssd_size'] ?? 0);
            $hdd_gb = (int)($payload['hdd_size'] ?? 0);
            $ssd = $ssd_gb ? $this->repo->find_storage('SSD', $ssd_gb) : null;
            $hdd = $hdd_gb ? $this->repo->find_storage('HDD', $hdd_gb) : null;
            if (!$ssd && !$hdd) throw new InvalidArgumentException(__('Storage not found', 'used-laptop-pricer'));
            $result['storage'] = [ 'type' => 'BOTH', 'ssd' => $ssd, 'hdd' => $hdd ];
        } elseif ($storageType === 'SSD' || $storageType === 'HDD') {
            $gb = (int)($payload['storage_size'] ?? 0);
            $st = $gb ? $this->repo->find_storage($storageType, $gb) : null;
            if (!$st) throw new InvalidArgumentException(__('Storage not found', 'used-laptop-pricer'));
            $st['type'] = $storageType;
            $result['storage'] = $st;
        }

        return $result;
    }
}