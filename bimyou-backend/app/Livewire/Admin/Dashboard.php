<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\ServiceCategory;
use App\Services\AdminDashboardService;
use App\Support\Csv;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Dashboard extends AdminComponent
{
    #[Url(as: 'period')]
    public string $period = '30d';

    /** Custom range (Y-m-d); when both are valid they replace the period. */
    #[Url(as: 'from')]
    public string $from = '';

    #[Url(as: 'to')]
    public string $to = '';

    /** Category id or '' for all categories. */
    #[Url(as: 'category')]
    public string $category = '';

    /** @var array<string, int> */
    public array $kpis = [];

    public function mount(AdminDashboardService $dashboard): void
    {
        $this->normalise();
        $this->kpis = $dashboard->kpis();
    }

    public function setPeriod(string $period): void
    {
        $this->period = $period;
        // Picking a preset drops the custom range.
        $this->from = '';
        $this->to = '';
        $this->normalise();
    }

    public function resetFilters(): void
    {
        $this->period = '30d';
        $this->from = '';
        $this->to = '';
        $this->category = '';
    }

    public function exportCsv(AdminDashboardService $dashboard): StreamedResponse
    {
        $this->normalise();
        $data = $dashboard->overview($this->period, $this->from, $this->to, $this->categoryId());
        $rows = [];

        foreach ($data['labels'] as $i => $label) {
            $rows[] = [
                $label,
                number_format($data['revenue'][$i] / 100, 2, '.', ''),
                $data['clients'][$i],
                $data['pros'][$i],
                $data['bookings'][$i],
            ];
        }

        $name = $this->period === 'custom' ? $this->from.'_'.$this->to : $this->period;

        return Csv::download(
            'dashboard-'.$name.'-'.now()->format('Y-m-d').'.csv',
            ['period', 'revenue_dh', 'new_clients', 'new_professionals', 'bookings'],
            $rows,
        );
    }

    public function render(AdminDashboardService $dashboard)
    {
        $this->normalise();
        $data = $dashboard->overview($this->period, $this->from, $this->to, $this->categoryId());

        return view('livewire.admin.dashboard', [
            'data' => $data,
            'recent' => $dashboard->recent(),
            'kpis' => $dashboard->kpis(),
            'canPayouts' => $this->canAccessPayouts(),
            'categories' => ServiceCategory::query()->whereNull('parent_id')->orderBy('name')->get(['id', 'name']),
            'activeFilters' => ($this->period !== '30d' ? 1 : 0) + ($this->category !== '' ? 1 : 0),
            'today' => Carbon::now()->format('Y-m-d'),
        ]);
    }

    private function categoryId(): ?int
    {
        return $this->category !== '' ? (int) $this->category : null;
    }

    private function normalise(): void
    {
        if (! ctype_digit($this->category) || ! ServiceCategory::query()->whereKey((int) $this->category)->exists()) {
            $this->category = '';
        }

        $service = app(AdminDashboardService::class);

        if ($this->from !== '' && $this->to !== '') {
            if ($this->from > $this->to) {
                [$this->from, $this->to] = [$this->to, $this->from];
            }

            if ($service->resolveRange('custom', $this->from, $this->to)[0] === 'custom') {
                $this->period = 'custom';

                return;
            }

            // Unreadable dates: forget them.
            $this->from = '';
            $this->to = '';
        }

        if ($this->period === 'custom') {
            $this->period = '30d';
        }

        if (! in_array($this->period, AdminDashboardService::PERIODS, true)) {
            $this->period = '30d';
        }
    }
}
