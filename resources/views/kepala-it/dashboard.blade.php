<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Dashboard Kepala IT - Ringkasan') }}
        </h2>
    </x-slot>

    <div class="space-y-6">

        {{-- Navbar singkat untuk tindakan Kepala IT --}}
        <div class="flex items-center gap-4 px-2">
            <a href="{{ route('kepala.dashboard') }}"
               class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-600 pb-2">
                Dashboard Kepala IT
            </a>
        </div>

        {{-- Bagian Kartu Statistik --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            {{-- Total Laporan --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden transition-shadow hover:shadow-md">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Laporan</p>
                            <p class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ $totalReports }}</p>
                        </div>
                        <div class="p-3 bg-indigo-100 dark:bg-indigo-900/20 rounded-lg">
                            <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Laporan Pending --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden transition-shadow hover:shadow-md">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Laporan Pending</p>
                            <p class="mt-2 text-3xl font-bold text-red-600 dark:text-red-400">{{ $pendingReports }}</p>
                        </div>
                        <div class="p-3 bg-red-100 dark:bg-red-900/20 rounded-lg">
                            <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Rata-rata Waktu Selesai --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden transition-shadow hover:shadow-md">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Rata-rata Waktu Selesai</p>
                            <p class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                                {{ $averageCompletionTime ?? 'N/A' }}
                            </p>
                        </div>
                        <div class="p-3 bg-green-100 dark:bg-green-900/20 rounded-lg">
                            <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bagian Visualisasi Statistik (Status & Kategori) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- CARD 1: Doughnut Status --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                            Distribusi Laporan per Status
                        </h3>

                        {{-- Dropdown legend custom --}}
                        <select id="statusLegendDropdown"
                                class="text-xs px-2 py-1 rounded-md border border-gray-600 bg-gray-800 text-white
                                       focus:outline-none focus:ring-1 focus:ring-indigo-500">
                            <option value="">Semua Status</option>
                            @foreach($statusCounts->keys() as $status)
                                <option value="{{ $status }}">
                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-2 h-64">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>

            {{-- CARD 2: Bar Kategori --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-4">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-3">
                        Distribusi Laporan per Kategori
                    </h3>

                    <div class="mt-2 h-64">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Chart Laporan Selesai (line chart + chip bulan + dropdown range) --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-6">
            <div class="p-4">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-3 mb-3">
                    <div class="space-y-2">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                            Laporan Selesai
                            @if($lineMode === 'daily' && $selectedMonth)
                                (Per Tanggal –
                                {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->translatedFormat('F Y') }})
                            @else
                                (Rekap Per Bulan
                                @if($range === 'year' && $year)
                                    – Tahun {{ $year }}
                                @else
                                    – 12 Bulan Terakhir
                                @endif
                                )
                            @endif
                        </h3>

                        {{-- Ringkasan kumulatif per bulan + chip filter --}}
                        @if($monthlySummary && $monthlySummary->count())
                            @php
                                $baseQuery = request()->query();
                            @endphp

                            <div class="flex flex-wrap gap-2 text-xs">
                                {{-- Chip "Semua Bulan" (reset ke mode bulanan) --}}
                                @php
                                    $allParams = $baseQuery;
                                    unset($allParams['month']);
                                    $allActive = !$selectedMonth;
                                @endphp

                                <a href="{{ route('kepala.dashboard', $allParams) }}"
                                   class="inline-flex items-center px-2.5 py-1 rounded-full border
                                          {{ $allActive
                                                ? 'bg-indigo-600 text-white border-indigo-500'
                                                : 'bg-indigo-600/10 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-200 border-indigo-500/30' }}">
                                    Semua Bulan
                                </a>

                                {{-- Chip per bulan --}}
                                @foreach($monthlySummary as $month => $total)
                                    @php
                                        $params   = $baseQuery;
                                        $params['month'] = $month;
                                        $isActive = $selectedMonth === $month;
                                    @endphp

                                    <a href="{{ route('kepala.dashboard', $params) }}"
                                       class="inline-flex items-center px-2.5 py-1 rounded-full border
                                              {{ $isActive
                                                    ? 'bg-indigo-600 text-white border-indigo-500'
                                                    : 'bg-indigo-600/10 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-200 border-indigo-500/30' }}">
                                        {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->translatedFormat('M Y') }}:
                                        <span class="ml-1 font-semibold">{{ $total }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Filter range timeline (12 bulan / per tahun) --}}
                    <div class="md:pt-1">
                        <form method="GET" action="{{ route('kepala.dashboard') }}"
                              class="flex flex-wrap items-center gap-2 text-xs">
                            {{-- Pertahankan filter lain --}}
                            <input type="hidden" name="filter_status" value="{{ request('filter_status') }}">
                            <input type="hidden" name="filter_category" value="{{ request('filter_category') }}">
                            <input type="hidden" name="search" value="{{ request('search') }}">
                            <input type="hidden" name="date_from" value="{{ request('date_from') }}">
                            {{-- Reset chip bulan saat ganti range --}}
                            <input type="hidden" name="month" value="">

                            <select name="range"
                                    class="px-2 py-1 rounded-md bg-gray-800 text-white border border-gray-600 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                                    onchange="this.form.submit()">
                                <option value="12_months" {{ $range === '12_months' ? 'selected' : '' }}>
                                    12 Bulan Terakhir
                                </option>
                                <option value="year" {{ $range === 'year' ? 'selected' : '' }}>
                                    Per Tahun
                                </option>
                            </select>

                            @if($range === 'year')
                                @php $currentYear = now()->year; @endphp
                                <select name="year"
                                        class="px-2 py-1 rounded-md bg-gray-800 text-white border border-gray-600 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                                        onchange="this.form.submit()">
                                    @for($y = $currentYear; $y >= $currentYear - 5; $y--)
                                        <option value="{{ $y }}" {{ (int)($year ?? $currentYear) === $y ? 'selected' : '' }}>
                                            {{ $y }}
                                        </option>
                                    @endfor
                                </select>
                            @endif
                        </form>
                    </div>
                </div>

                <div class="mt-2 h-64">
                    <canvas id="completedChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Bagian Utama: Filter dan Tabel Laporan --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="p-6 md:p-8">
                <div class="flex flex-col sm:flex-row items-start sm:items-center sm:justify-between mb-6 gap-4">
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Semua Laporan Masuk</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Kelola dan monitor semua laporan yang masuk.
                        </p>
                    </div>

                    {{-- Tombol Cetak Semua Laporan Selesai --}}
                    <div class="flex-shrink-0">
                        <a href="{{ route('kepala.reports.printAllCompleted') }}" target="_blank"
                           class="inline-flex items-center justify-center px-4 py-2 bg-green-600 border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition ease-in-out duration-150">
                            <svg class="w-5 h-5 mr-2 -ml-1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                 fill="currentColor">
                                <path fill-rule="evenodd"
                                      d="M5 4V3a2 2 0 012-2h6a2 2 0 012 2v1h2a2 2 0 012 2v10a2 2 0 01-2 2H3a2 2 0 01-2-2V6a2 2 0 012-2h2zm2-1a1 1 0 00-1 1v1h8V4a1 1 0 00-1-1H7zM3 16a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"
                                      clip-rule="evenodd"/>
                                <path d="M9 11a1 1 0 10-2 0v2a1 1 0 102 0v-2z"/>
                            </svg>
                            Cetak Semua Laporan Selesai
                        </a>
                    </div>
                </div>

                @if (session('success'))
                    <x-flash-message type="success">{{ session('success') }}</x-flash-message>
                @endif

                @if (session('error'))
                    <x-flash-message type="error">{{ session('error') }}</x-flash-message>
                @endif

                {{-- Formulir Filter & Pencarian --}}
                <form method="GET" action="{{ route('kepala.dashboard') }}">
                    <div
                        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 p-4 bg-gray-50 dark:bg-gray-900/50 rounded-lg mb-4">
                        {{-- Filter Status --}}
                        <select name="filter_status"
                                class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">Filter Status</option>
                            @foreach(['pending', 'accepted', 'on_process', 'completed', 'rated', 'rejected', 'hold', 'complain'] as $status)
                                <option value="{{ $status }}" {{ request('filter_status') == $status ? 'selected' : '' }}>
                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Filter Kategori --}}
                        <select name="filter_category"
                                class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">Filter Kategori</option>
                            @foreach(['kerusakan', 'peminjaman', 'instalasi'] as $kategori)
                                <option value="{{ $kategori }}" {{ request('filter_category') == $kategori ? 'selected' : '' }}>
                                    {{ ucfirst($kategori) }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Input Pencarian --}}
                        <x-text-input type="text" name="search" placeholder="Cari pelapor, deskripsi..."
                                      class="rounded-lg text-sm" :value="$searchTerm ?? ''"/>

                        {{-- Tombol Aksi --}}
                        <div class="flex items-center gap-3">
                            <x-primary-button type="submit" class="flex-1">Filter/Cari</x-primary-button>
                            <a href="{{ route('kepala.dashboard') }}"
                               class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg font-medium text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 transition">
                                Reset
                            </a>
                        </div>
                    </div>

                    {{-- Filter Tanggal (Dipisah) --}}
                    <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-900/50 rounded-lg mb-6">
                        <label for="filter_date"
                               class="text-sm font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">
                            Filter Tanggal Pengajuan:
                        </label>
                        <input type="date" id="filter_date" name="date_from"
                               value="{{ request('date_from') ?? ($dateFrom ?? '') }}"
                               class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"/>
                    </div>
                </form>

                {{-- Tabel Laporan --}}
                <div class="overflow-x-auto -mx-6 md:mx-0">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                        <tr>
                            <th
                                class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Pelapor
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Kategori
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Tanggal
                            </th>
                            <th
                                class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Status
                            </th>
                            <th
                                class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Aksi
                            </th>
                        </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($reports as $report)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-medium text-gray-900 dark:text-white">
                                        {{ $report->nama_pelapor }}
                                    </div>
                                    @if($report->reporter)
                                        <div class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $report->reporter->email }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300">
                                        {{ ucfirst($report->kategori) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    {{ \Carbon\Carbon::parse($report->tanggal_pengajuan)->format('d M Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <x-status-badge :status="$report->status"/>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="{{ route('kepala.report.manage', $report) }}"
                                       class="inline-flex items-center px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                                        Manage
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5"
                                    class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                                    Tidak ada laporan yang sesuai dengan filter atau pencarian Anda.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination Links --}}
                @if($reports->hasPages())
                    <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                        {{ $reports->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // ====== DATA DARI CONTROLLER ======
            const statusLabels   = @json($statusCounts->keys());
            const statusData     = @json($statusCounts->values());

            // data line chart (bisa bulanan / harian, tergantung mode di controller)
            const lineLabels     = @json($lineLabels);
            const lineData       = @json($lineData);
            const lineMax        = Number(@json($lineMax)); // buat skala Y dinamis

            const categoryLabels = @json($categoryCounts->keys());
            const categoryData   = @json($categoryCounts->values());

            const isDarkMode       = document.documentElement.classList.contains('dark');
            const chartBorderColor = isDarkMode ? '#0f172a' : '#ffffff';

            // ====== MAPPING WARNA STATUS ======
            const statusColorMap = {
                pending:    '#f97316',
                accepted:   '#22c55e',
                rejected:   '#ef4444',
                hold:       '#eab308',
                completed:  '#1d4ed8',
                rated:      '#38bdf8',
                on_process: '#0ea5e9',
                complain:   '#fb923c',
            };

            const statusBackgroundColors = statusLabels.map(
                label => statusColorMap[label] || '#64748b'
            );

            // ====== CHART 1: Distribusi laporan per status (doughnut) ======
            const statusCtx   = document.getElementById('statusChart').getContext('2d');
            const statusChart = new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusData,
                        backgroundColor: statusBackgroundColors,
                        borderColor: chartBorderColor,
                        borderWidth: 2,
                        hoverOffset: 8,
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            display: true,
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                padding: 16,
                                font: {size: 12},
                                color: '#ffffff',
                            },
                            onClick: (e, legendItem, legend) => {
                                // nonaktifkan toggle legend
                            },
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    return `${label}: ${value} laporan`;
                                }
                            }
                        }
                    }
                }
            });

            // === Dropdown filter status (chart 1) ===
            const statusDropdown = document.getElementById('statusLegendDropdown');
            if (statusDropdown) {
                statusDropdown.addEventListener('change', function () {
                    const selected = this.value;
                    const meta     = statusChart.getDatasetMeta(0);

                    meta.data.forEach((element, index) => {
                        const label = statusChart.data.labels[index];
                        element.hidden = selected && label !== selected;
                    });

                    statusChart.update();
                });
            }

            // ====== PLUGIN: garis vertikal hijau di titik aktif ======
            const activePointLinePlugin = {
                id: 'activePointLinePlugin',
                afterDatasetsDraw(chart, args, pluginOptions) {
                    const activeElements = chart.getActiveElements();
                    if (!activeElements || activeElements.length === 0) return;

                    const {ctx, chartArea: {top, bottom}} = chart;
                    const activePoint = activeElements[0];
                    const x = activePoint.element.x;

                    ctx.save();
                    ctx.beginPath();
                    ctx.moveTo(x, top);
                    ctx.lineTo(x, bottom);
                    ctx.lineWidth   = 1;
                    ctx.strokeStyle = '#22c55e';   // hijau
                    ctx.setLineDash([]);
                    ctx.stroke();
                    ctx.restore();
                }
            };

            // ====== CHART 2: Laporan selesai (line – harian/bulanan) ======
            const completedCtx = document.getElementById('completedChart').getContext('2d');

            const pointCount    = lineLabels.length;
            const showPoints    = pointCount <= 45; // <= 45 titik masih aman
            const suggestedMax  = lineMax > 0 ? lineMax + Math.ceil(lineMax * 0.1) : 5;

            const completedChart = new Chart(completedCtx, {
                type: 'line',
                data: {
                    labels: lineLabels,
                    datasets: [{
                        data: lineData,
                        fill: true,
                        borderWidth: 2,
                        borderColor: 'rgba(56,189,248,1)',          // sky-400
                        backgroundColor: 'rgba(56,189,248,0.15)',
                        pointRadius: showPoints ? 3 : 0,            // kalau banyak data, titiknya hilang
                        pointHoverRadius: showPoints ? 4 : 0,
                        pointHitRadius: 8,
                        tension: 0.3,
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    layout: {
                        padding: {top: 10, right: 10, bottom: 10, left: 0}
                    },
                    scales: {
                        x: {
                            ticks: {
                                maxRotation: 0,
                                minRotation: 0,
                                color: '#ffffff',
                                autoSkip: true,
                                maxTicksLimit: pointCount <= 31 ? 10 : 8,
                            },
                            grid: {display: false},
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: suggestedMax,
                            ticks: {
                                precision: 0,
                                color: '#ffffff',
                            },
                            grid: {
                                color: isDarkMode
                                    ? 'rgba(148,163,184,0.2)'
                                    : 'rgba(148,163,184,0.3)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false,
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    const value = context.raw || 0;
                                    return `${value} laporan selesai`;
                                }
                            }
                        },
                        decimation: {
                            enabled: pointCount > 120,
                            algorithm: 'lttb',
                            samples: 120,
                        }
                    }
                },
                plugins: [activePointLinePlugin]
            });

            // ====== CHART 3: Laporan per kategori (horizontal bar) ======
            const categoryCtx = document.getElementById('categoryChart').getContext('2d');

            const categoryColorMap = {
                kerusakan:  '#f97316',
                peminjaman: '#22c55e',
                instalasi:  '#38bdf8',
            };

            const categoryBackgroundColors = categoryLabels.map(
                label => categoryColorMap[label] || '#64748b'
            );

            // plugin menulis nama kategori di dalam bar
            const categoryBarLabelPlugin = {
                id: 'categoryBarLabelPlugin',
                afterDatasetsDraw(chart, args, options) {
                    const {ctx} = chart;
                    const dataset = chart.data.datasets[0];
                    const meta    = chart.getDatasetMeta(0);

                    ctx.save();
                    meta.data.forEach((bar, index) => {
                        const categoryName = chart.data.labels[index];
                        const value        = dataset.data[index];
                        if (value === 0 || value == null) return;

                        const props   = bar.getProps(['x', 'y', 'base', 'height'], true);
                        const barLeft = Math.min(props.x, props.base);
                        const textX   = barLeft + 8;
                        const textY   = props.y;

                        ctx.fillStyle   = '#ffffff';
                        ctx.font        = 'bold 12px system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
                        ctx.textAlign   = 'left';
                        ctx.textBaseline= 'middle';
                        ctx.fillText(categoryName, textX, textY);
                    });
                    ctx.restore();
                }
            };

            new Chart(categoryCtx, {
                type: 'bar',
                data: {
                    labels: categoryLabels,
                    datasets: [{
                        label: 'Jumlah laporan per kategori',
                        data: categoryData,
                        backgroundColor: categoryBackgroundColors,
                        borderWidth: 0,
                        borderRadius: 6,
                        maxBarThickness: 50,
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                display: false,
                                precision: 0,
                                color: '#ffffff',
                                font: {weight: 'bold'},
                            },
                            grid: {display: false},
                            border: {display: false},
                        },
                        y: {
                            grid: {display: false},
                            ticks: {
                                callback: function (value, index, ticks) {
                                    const label = this.getLabelForValue(value);
                                    const idx   = categoryLabels.indexOf(label);
                                    if (idx !== -1) {
                                        return categoryData[idx];
                                    }
                                    return label;
                                },
                                color: '#ffffff',
                                font: {weight: 'bold'},
                            },
                        },
                    },
                    plugins: {
                        legend: {
                            display: false,
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    return `${label}: ${value} laporan`;
                                }
                            }
                        }
                    }
                },
                plugins: [categoryBarLabelPlugin]
            });
        </script>
    @endpush
</x-app-layout>
