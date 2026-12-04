<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Services\AdminReportService;

class Reports extends AdminComponent
{
    public function render(AdminReportService $reports)
    {
        return view('livewire.admin.reports', [
            'revenueByWeek' => $reports->revenueByWeek(),
            'bookingsByCategory' => $reports->bookingsByCategory(),
            'signupsOverTime' => $reports->signupsOverTime(),
        ]);
    }
}
