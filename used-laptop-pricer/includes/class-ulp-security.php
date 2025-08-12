<?php
if (!defined('ABSPATH')) { exit; }

class ULP_Security {
    public function init(): void {
        add_filter('upload_mimes', [$this, 'allow_mimes']);
    }

    public function allow_mimes($mimes) {
        $mimes['xlsx'] = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        $mimes['csv'] = 'text/csv';
        return $mimes;
    }
}