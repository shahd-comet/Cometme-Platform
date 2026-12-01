<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ComponentsExport implements WithMultipleSheets
{
    protected $services;

    public function __construct($services)
    {
        $this->services = $services;
    }

    public function sheets(): array
    {
        $sheets = [];

        foreach ($this->services as $service => $components) {
            $sheets[] = new ServiceComponentsSheet(
                $service,
                $components
            );
        }

        return $sheets;
    }
}