@php use App\Support\Money; @endphp
<div>
    <h1 class="text-2xl font-bold text-imperial-blue mb-6">Reports</h1>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white rounded-lg border border-gray-200 p-5">
            <h2 class="font-semibold mb-4">Revenue by week</h2>
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="pb-2">Week</th>
                        <th class="pb-2">Revenue</th>
                        <th class="pb-2">Payments</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($revenueByWeek as $row)
                        <tr>
                            <td class="py-2">{{ $row['week'] }}</td>
                            <td class="py-2">{{ Money::format($row['revenue']) }}</td>
                            <td class="py-2">{{ $row['payments'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-2 text-gray-500">No data yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="bg-white rounded-lg border border-gray-200 p-5">
            <h2 class="font-semibold mb-4">Bookings by category</h2>
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="pb-2">Category</th>
                        <th class="pb-2">Bookings</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($bookingsByCategory as $row)
                        <tr>
                            <td class="py-2">{{ $row->category }}</td>
                            <td class="py-2">{{ $row->bookings }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-2 text-gray-500">No data yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="bg-white rounded-lg border border-gray-200 p-5 lg:col-span-2">
            <h2 class="font-semibold mb-4">Signups over time (last 30 days)</h2>
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="pb-2">Date</th>
                        <th class="pb-2">Signups</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($signupsOverTime as $row)
                        <tr>
                            <td class="py-2">{{ $row['date'] }}</td>
                            <td class="py-2">{{ $row['signups'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-2 text-gray-500">No data yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</div>
