<?php
if (!defined('ABSPATH')) { exit; }

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ULP_Importer {
    private ULP_Repository $repo;

    public function __construct(ULP_Repository $repo) {
        $this->repo = $repo;
    }

    public function export_all(string $format = 'xlsx') {
        $rows = $this->collect_rows();
        if ($format === 'csv') {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="used-laptop-pricer.csv"');
            $out = fopen('php://output', 'w');
            foreach ($rows as $sheet => $data) {
                fputcsv($out, [$sheet]);
                fputcsv($out, array_keys($data['headers']));
                foreach ($data['rows'] as $r) {
                    fputcsv($out, array_values($r));
                }
            }
            fclose($out);
            exit;
        }
        $spreadsheet = new Spreadsheet();
        $sheetNames = ['CPU','GPU','RAM','STORAGE'];
        foreach ($sheetNames as $idx => $name) {
            $sheet = $idx === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->setTitle($name);
            $data = $rows[$name];
            $col = 1; $row = 1;
            foreach ($data['headers'] as $header) {
                $sheet->setCellValueByColumnAndRow($col++, $row, $header);
            }
            foreach ($data['rows'] as $r) {
                $row++; $col = 1;
                foreach ($data['headers'] as $key) {
                    $sheet->setCellValueByColumnAndRow($col++, $row, $r[$key] ?? '');
                }
            }
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Template.xlsx"');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    private function collect_rows(): array {
        $rows = [
            'CPU' => ['headers' => ['name','base_price','group'], 'rows' => []],
            'GPU' => ['headers' => ['name','base_price','group'], 'rows' => []],
            'RAM' => ['headers' => ['size_gb','base_price','group'], 'rows' => []],
            'STORAGE' => ['headers' => ['type','size_gb','base_price','group'], 'rows' => []],
        ];
        foreach (['cpu','gpu'] as $type) {
            $posts = get_posts(['post_type' => 'ulp_' . $type, 'numberposts' => -1, 'post_status' => 'publish']);
            foreach ($posts as $p) {
                $rows[strtoupper($type)]['rows'][] = [
                    'name' => $p->post_title,
                    'base_price' => (float)get_post_meta($p->ID, ULP_Repository::META_BASE_PRICE, true),
                    'group' => implode(',', wp_get_post_terms($p->ID, 'ulp_group', ['fields' => 'names']))
                ];
            }
        }
        $rams = get_posts(['post_type' => 'ulp_ram', 'numberposts' => -1, 'post_status' => 'publish']);
        foreach ($rams as $p) {
            $rows['RAM']['rows'][] = [
                'size_gb' => (int)get_post_meta($p->ID, ULP_Repository::META_SIZE_GB, true),
                'base_price' => (float)get_post_meta($p->ID, ULP_Repository::META_BASE_PRICE, true),
                'group' => implode(',', wp_get_post_terms($p->ID, 'ulp_group', ['fields' => 'names']))
            ];
        }
        $storages = get_posts(['post_type' => 'ulp_storage', 'numberposts' => -1, 'post_status' => 'publish']);
        foreach ($storages as $p) {
            $rows['STORAGE']['rows'][] = [
                'type' => (string)get_post_meta($p->ID, ULP_Repository::META_TYPE, true),
                'size_gb' => (int)get_post_meta($p->ID, ULP_Repository::META_SIZE_GB, true),
                'base_price' => (float)get_post_meta($p->ID, ULP_Repository::META_BASE_PRICE, true),
                'group' => implode(',', wp_get_post_terms($p->ID, 'ulp_group', ['fields' => 'names']))
            ];
        }
        return $rows;
    }

    public function import_from_uploaded_file(array $file, bool $dryRun = true, bool $archiveMissing = false): array {
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(__('Upload failed', 'used-laptop-pricer'));
        }
        $tmp = $file['tmp_name'];
        $spreadsheet = IOFactory::load($tmp);
        $changes = [ 'CPU' => [], 'GPU' => [], 'RAM' => [], 'STORAGE' => [] ];

        $applyChange = function(string $entity, callable $upsert, callable $find, array $row) use (&$changes, $dryRun) {
            $old = $find($row);
            $oldPrice = $old['base_price'] ?? null;
            $newPrice = (float)$row['base_price'];
            $diff = null;
            if ($oldPrice === null) { $diff = 'create'; }
            elseif ($oldPrice != $newPrice) { $diff = 'update'; }
            else { $diff = 'noop'; }
            $changes[$entity][] = [ 'old_price' => $oldPrice, 'new_price' => $newPrice, 'diff' => $diff, 'row' => $row ];
            if (!$dryRun && $diff !== 'noop') {
                $upsert($row);
            }
        };

        foreach (['CPU','GPU','RAM','STORAGE'] as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
            if (!$sheet) { continue; }
            $rows = $sheet->toArray(null, true, true, true);
            $headers = array_map('strtolower', array_values(array_shift($rows)));
            foreach ($rows as $r) {
                $row = [];
                $i = 0;
                foreach ($r as $val) { $row[$headers[$i++]] = $val; }
                switch ($sheetName) {
                    case 'CPU':
                        $applyChange('CPU', function($row){ $this->repo->upsert_cpu($row['name'], (float)$row['base_price']); }, function($row){ return $this->repo->find_exact_cpu($row['name']); }, $row);
                        break;
                    case 'GPU':
                        $applyChange('GPU', function($row){ $this->repo->upsert_gpu($row['name'], (float)$row['base_price']); }, function($row){ return $this->repo->find_exact_gpu($row['name']); }, $row);
                        break;
                    case 'RAM':
                        $applyChange('RAM', function($row){ $this->repo->upsert_ram((int)$row['size_gb'], (float)$row['base_price']); }, function($row){ return $this->repo->find_ram_by_size((int)$row['size_gb']); }, $row);
                        break;
                    case 'STORAGE':
                        $applyChange('STORAGE', function($row){ $this->repo->upsert_storage($row['type'], (int)$row['size_gb'], (float)$row['base_price']); }, function($row){ return $this->repo->find_storage($row['type'], (int)$row['size_gb']); }, $row);
                        break;
                }
            }
        }

        if (!$dryRun && $archiveMissing) {
            // Archive items missing from the file by setting post status to draft
            $this->archive_missing($spreadsheet);
        }

        return $changes;
    }

    private function archive_missing(Spreadsheet $spreadsheet): void {
        $present = [ 'ulp_cpu' => [], 'ulp_gpu' => [], 'ulp_ram' => [], 'ulp_storage' => [] ];
        $sheetCpu = $spreadsheet->getSheetByName('CPU');
        if ($sheetCpu) {
            foreach ($sheetCpu->toArray(null, true, true, true) as $idx => $row) {
                if ($idx === 1) continue; // header
                $present['ulp_cpu'][] = $row['A'];
            }
        }
        $sheetGpu = $spreadsheet->getSheetByName('GPU');
        if ($sheetGpu) {
            foreach ($sheetGpu->toArray(null, true, true, true) as $idx => $row) {
                if ($idx === 1) continue;
                $present['ulp_gpu'][] = $row['A'];
            }
        }
        $sheetRam = $spreadsheet->getSheetByName('RAM');
        if ($sheetRam) {
            foreach ($sheetRam->toArray(null, true, true, true) as $idx => $row) {
                if ($idx === 1) continue;
                $present['ulp_ram'][] = (string)$row['A'];
            }
        }
        $sheetSt = $spreadsheet->getSheetByName('STORAGE');
        if ($sheetSt) {
            foreach ($sheetSt->toArray(null, true, true, true) as $idx => $row) {
                if ($idx === 1) continue;
                $present['ulp_storage'][] = ($row['A'] . ' ' . $row['B'] . ' GB');
            }
        }
        foreach ($present as $pt => $titles) {
            $posts = get_posts(['post_type' => $pt, 'numberposts' => -1, 'post_status' => ['publish','draft']]);
            foreach ($posts as $p) {
                if (!in_array($p->post_title, $titles, true)) {
                    wp_update_post(['ID' => $p->ID, 'post_status' => 'draft']);
                }
            }
        }
    }
}