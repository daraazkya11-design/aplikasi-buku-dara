<?php
/**
 * Tampilan Dashboard Bersama (Admin & Kasir)
 * Menampilkan 6 kartu statistik dari database + 3 grafik Chart.js + filter periode dinamis.
 */

$totalBuku = (int) $pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn();
$totalKategori = (int) $pdo->query("SELECT COUNT(*) FROM kategori")->fetchColumn();
$totalPelanggan = (int) $pdo->query("SELECT COUNT(*) FROM pelanggan")->fetchColumn();
$totalTransaksi = (int) $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status = 'selesai'")->fetchColumn();
$totalPendapatan = (float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM transaksi WHERE status = 'selesai'")->fetchColumn();
$totalBukuTerjual = (int) $pdo->query("
    SELECT COALESCE(SUM(dt.jumlah), 0)
    FROM detail_transaksi dt
    INNER JOIN transaksi t ON t.id_transaksi = dt.id_transaksi
    WHERE t.status = 'selesai'
")->fetchColumn();

$recentTransactions = $pdo->query("
    SELECT t.id_transaksi, t.nomor_transaksi, t.tanggal, t.total, t.status,
           p.nama_pelanggan, u.nama AS nama_kasir
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN users u ON u.id_user = t.id_user
    ORDER BY t.tanggal DESC, t.id_transaksi DESC
    LIMIT 5
")->fetchAll();

$lowStockBooks = $pdo->query("
    SELECT b.id_buku, b.kode_buku, b.judul_buku, b.stok, k.nama_kategori
    FROM buku b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE b.stok <= 10
    ORDER BY b.stok ASC, b.judul_buku ASC
    LIMIT 5
")->fetchAll();

$isAdmin = (current_user()['role'] ?? '') === 'admin';
$trxUrl = $isAdmin ? base_url('admin/transaksi/tambah.php') : base_url('kasir/transaksi.php');
$detailBaseUrl = $isAdmin ? base_url('admin/transaksi/detail.php?id=') : base_url('kasir/detail_transaksi.php?id=');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Selamat Datang, <?= e(current_user()['nama']) ?>!</h4>
        <p class="text-muted small mb-0">Ringkasan performa penjualan buku PinkBook Store secara real-time.</p>
    </div>
    <a href="<?= e($trxUrl) ?>" class="btn btn-pink">
        <i class="bi bi-cart-plus me-1"></i> Transaksi Baru
    </a>
</div>

<!-- 6 Kartu Statistik -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Total Buku</span>
                <div class="stat-icon" style="width: 38px; height: 38px; font-size: 1rem;">
                    <i class="bi bi-book"></i>
                </div>
            </div>
            <div class="fs-4 fw-bold text-pink"><?= number_format($totalBuku) ?></div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Total Kategori</span>
                <div class="stat-icon" style="width: 38px; height: 38px; font-size: 1rem;">
                    <i class="bi bi-tags"></i>
                </div>
            </div>
            <div class="fs-4 fw-bold text-pink"><?= number_format($totalKategori) ?></div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Total Pelanggan</span>
                <div class="stat-icon" style="width: 38px; height: 38px; font-size: 1rem;">
                    <i class="bi bi-people"></i>
                </div>
            </div>
            <div class="fs-4 fw-bold text-pink"><?= number_format($totalPelanggan) ?></div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Total Transaksi</span>
                <div class="stat-icon" style="width: 38px; height: 38px; font-size: 1rem;">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
            <div class="fs-4 fw-bold text-pink"><?= number_format($totalTransaksi) ?></div>
        </div>
    </div>

    <div class="col-12 col-md-4 col-xl-2">
        <div class="stat-card d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Total Pendapatan</span>
                <div class="stat-icon" style="width: 38px; height: 38px; font-size: 1rem;">
                    <i class="bi bi-cash-coin"></i>
                </div>
            </div>
            <div class="fs-6 fw-bold text-pink"><?= e(format_rupiah($totalPendapatan)) ?></div>
        </div>
    </div>

    <div class="col-12 col-md-4 col-xl-2">
        <div class="stat-card d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small text-muted fw-medium">Buku Terjual</span>
                <div class="stat-icon" style="width: 38px; height: 38px; font-size: 1rem;">
                    <i class="bi bi-bag-check"></i>
                </div>
            </div>
            <div class="fs-4 fw-bold text-pink"><?= number_format($totalBukuTerjual) ?></div>
        </div>
    </div>
</div>

<!-- Filter Periode Grafik -->
<div class="card-pink p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-lg-5">
            <div class="fw-semibold text-pink mb-1">
                <i class="bi bi-funnel-fill me-1"></i> Filter Periode Grafik Penjualan
            </div>
            <div class="d-flex flex-wrap gap-2" id="chartPeriodButtons">
                <button type="button" class="btn btn-sm btn-outline-pink period-btn" data-period="today">Hari ini</button>
                <button type="button" class="btn btn-sm btn-outline-pink period-btn" data-period="week">Minggu ini</button>
                <button type="button" class="btn btn-sm btn-outline-pink period-btn" data-period="month">Bulan ini</button>
                <button type="button" class="btn btn-sm btn-pink period-btn active" data-period="year">Tahun ini</button>
                <button type="button" class="btn btn-sm btn-outline-pink period-btn" data-period="custom">Custom Tanggal</button>
            </div>
        </div>
        <div class="col-lg-5" id="customDateInputs" style="display: none;">
            <div class="row g-2">
                <div class="col-6">
                    <label class="form-label small mb-1">Tanggal Awal</label>
                    <input type="date" id="filterStartDate" class="form-control form-control-sm" value="<?= e(date('Y-m-01')) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label small mb-1">Tanggal Akhir</label>
                    <input type="date" id="filterEndDate" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>">
                </div>
            </div>
        </div>
        <div class="col-lg-2 d-grid" id="customDateApplyWrap" style="display: none;">
            <button type="button" id="applyCustomDateBtn" class="btn btn-pink btn-sm">
                <i class="bi bi-search me-1"></i> Terapkan
            </button>
        </div>
        <div class="col-lg-7 text-lg-end" id="periodInfoBadge">
            <span class="badge bg-pink-subtle px-3 py-2" id="activePeriodText">Memuat data periode...</span>
            <div class="small text-muted mt-1" id="periodSummaryText"></div>
        </div>
    </div>
</div>

<!-- 3 Grafik Penjualan (Chart.js) -->
<div class="row g-4 mb-4">
    <!-- Grafik 1: Line Chart -->
    <div class="col-lg-8">
        <div class="card-pink h-100">
            <div class="card-header-pink d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold mb-0 text-pink">
                        <i class="bi bi-graph-up-arrow me-1"></i> Tren Penjualan Bulanan
                    </h6>
                    <small class="text-muted">Memantau kenaikan, penurunan, dan puncak penjualan dalam Rupiah</small>
                </div>
                <span class="badge bg-pink-subtle" id="peakBadge">Tertinggi: -</span>
            </div>
            <div class="p-3" style="height: 320px;">
                <canvas id="lineSalesChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Grafik 3: Pie Chart -->
    <div class="col-lg-4">
        <div class="card-pink h-100">
            <div class="card-header-pink">
                <h6 class="fw-bold mb-0 text-pink">
                    <i class="bi bi-pie-chart-fill me-1"></i> Penjualan Berdasarkan Kategori Buku
                </h6>
                <small class="text-muted">Persentase omzet berdasarkan kategori</small>
            </div>
            <div class="p-3 d-flex align-items-center justify-content-center" style="height: 320px;">
                <canvas id="pieCategoryChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Grafik 2: Bar Chart -->
    <div class="col-12">
        <div class="card-pink">
            <div class="card-header-pink">
                <h6 class="fw-bold mb-0 text-pink">
                    <i class="bi bi-bar-chart-fill me-1"></i> Perbandingan Penjualan Bulanan
                </h6>
                <small class="text-muted">Perbandingan total transaksi penjualan antar periode</small>
            </div>
            <div class="p-3" style="height: 300px;">
                <canvas id="barSalesChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Transaksi Terbaru & Peringatan Stok -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card-pink h-100">
            <div class="card-header-pink d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-pink"><i class="bi bi-clock-history me-1"></i> Transaksi Terbaru</h6>
                <a href="<?= e($isAdmin ? base_url('admin/transaksi/index.php') : base_url('kasir/transaksi.php')) ?>" class="btn btn-sm btn-outline-pink">
                    Lihat Semua
                </a>
            </div>
            <div class="table-responsive p-3">
                <table class="table table-pink align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No. Transaksi</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentTransactions)): ?>
                            <?php foreach ($recentTransactions as $t): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($t['nomor_transaksi']) ?></td>
                                    <td class="small"><?= e(format_tanggal($t['tanggal'], true)) ?></td>
                                    <td><?= e($t['nama_pelanggan']) ?></td>
                                    <td class="fw-semibold text-pink"><?= e(format_rupiah($t['total'])) ?></td>
                                    <td>
                                        <span class="badge <?= $t['status'] === 'selesai' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                            <?= e(ucfirst($t['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?= e($detailBaseUrl . $t['id_transaksi']) ?>" class="btn btn-sm btn-outline-pink">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-pink h-100">
            <div class="card-header-pink">
                <h6 class="fw-bold mb-0 text-pink"><i class="bi bi-exclamation-circle me-1"></i> Stok Menipis (&le; 10)</h6>
            </div>
            <div class="p-3">
                <?php if (!empty($lowStockBooks)): ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($lowStockBooks as $lb): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <div class="fw-semibold small"><?= e($lb['judul_buku']) ?></div>
                                    <small class="text-muted"><?= e($lb['kode_buku']) ?> &bull; <?= e($lb['nama_kategori']) ?></small>
                                </div>
                                <span class="badge bg-danger rounded-pill"><?= (int) $lb['stok'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="text-center text-muted py-4 small">
                        <i class="bi bi-check-circle-fill text-success fs-3 d-block mb-2"></i>
                        Semua stok buku dalam kondisi aman.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$apiUrl = json_encode(base_url('api/dashboard_charts.php'));
$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    const apiUrl = {$apiUrl};
    let lineChart = null;
    let barChart = null;
    let pieChart = null;

    const periodBtns = document.querySelectorAll('.period-btn');
    const customDateInputs = document.getElementById('customDateInputs');
    const customDateApplyWrap = document.getElementById('customDateApplyWrap');
    const periodInfoBadge = document.getElementById('periodInfoBadge');
    const startInput = document.getElementById('filterStartDate');
    const endInput = document.getElementById('filterEndDate');

    function setCustomVisibility(show) {
        customDateInputs.style.display = show ? 'block' : 'none';
        customDateApplyWrap.style.display = show ? 'grid' : 'none';
        periodInfoBadge.className = show ? 'col-12 text-lg-end mt-2' : 'col-lg-7 text-lg-end';
    }

    function renderCharts(data) {
        document.getElementById('activePeriodText').textContent = data.periodLabel;
        document.getElementById('periodSummaryText').textContent =
            data.summary.total_transaksi + ' transaksi selesai • ' +
            data.summary.total_terjual + ' buku terjual • Total ' +
            formatRupiahJS(data.summary.total_pendapatan);

        document.getElementById('peakBadge').textContent =
            data.summary.peak_value > 0
                ? 'Tertinggi: ' + data.summary.peak_label + ' (' + formatRupiahJS(data.summary.peak_value) + ')'
                : 'Belum ada penjualan';

        const lineCtx = document.getElementById('lineSalesChart').getContext('2d');
        const gradient = lineCtx.createLinearGradient(0, 0, 0, 280);
        gradient.addColorStop(0, 'rgba(255, 105, 180, 0.38)');
        gradient.addColorStop(1, 'rgba(255, 245, 250, 0.04)');

        if (lineChart) lineChart.destroy();
        lineChart = new Chart(lineCtx, {
            type: 'line',
            data: {
                labels: data.lineChart.labels,
                datasets: [{
                    label: 'Total Penjualan (Rp)',
                    data: data.lineChart.values,
                    borderColor: '#FF69B4',
                    backgroundColor: gradient,
                    borderWidth: 3,
                    pointBackgroundColor: '#FFFFFF',
                    pointBorderColor: '#E04393',
                    pointBorderWidth: 2.5,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return 'Penjualan: ' + formatRupiahJS(ctx.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        title: { display: true, text: 'Bulan / Periode', color: '#6E5A6C' },
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: 'Total Penjualan (Rupiah)', color: '#6E5A6C' },
                        ticks: {
                            callback: function (value) { return formatRupiahJS(value); }
                        }
                    }
                }
            }
        });

        const barCtx = document.getElementById('barSalesChart').getContext('2d');
        if (barChart) barChart.destroy();
        barChart = new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: data.barChart.labels,
                datasets: [{
                    label: 'Total Penjualan (Rp)',
                    data: data.barChart.values,
                    backgroundColor: 'rgba(255, 105, 180, 0.82)',
                    hoverBackgroundColor: '#E04393',
                    borderRadius: 10,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return 'Total: ' + formatRupiahJS(ctx.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) { return formatRupiahJS(value); }
                        }
                    }
                }
            }
        });

        const pieCtx = document.getElementById('pieCategoryChart').getContext('2d');
        if (pieChart) pieChart.destroy();
        const pieLabels = data.pieChart.labels.length ? data.pieChart.labels : ['Belum Ada Penjualan'];
        const pieValues = data.pieChart.values.length ? data.pieChart.values : [1];
        const hasRealPie = data.pieChart.values.length > 0;
        const pinkPalette = ['#FF69B4', '#FF1493', '#FFB6C1', '#E04393', '#F48FB1', '#AD1457', '#CE93D8', '#FFC0CB'];

        pieChart = new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: pieLabels,
                datasets: [{
                    data: pieValues,
                    backgroundColor: hasRealPie ? pinkPalette : ['#F3DCE7'],
                    borderColor: '#FFFFFF',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                if (!hasRealPie) return 'Belum ada data transaksi pada periode ini';
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                const pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                                return ctx.label + ': ' + formatRupiahJS(ctx.parsed) + ' (' + pct + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    function loadCharts(period) {
        let url = apiUrl + '?period=' + encodeURIComponent(period);
        if (period === 'custom') {
            url += '&start_date=' + encodeURIComponent(startInput.value) + '&end_date=' + encodeURIComponent(endInput.value);
        }
        fetch(url)
            .then(res => res.json())
            .then(renderCharts)
            .catch(err => console.error('Gagal memuat data grafik:', err));
    }

    periodBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            periodBtns.forEach(b => {
                b.classList.remove('btn-pink', 'active');
                b.classList.add('btn-outline-pink');
            });
            this.classList.remove('btn-outline-pink');
            this.classList.add('btn-pink', 'active');

            const period = this.dataset.period;
            setCustomVisibility(period === 'custom');
            if (period !== 'custom') {
                loadCharts(period);
            }
        });
    });

    document.getElementById('applyCustomDateBtn').addEventListener('click', function () {
        loadCharts('custom');
    });

    loadCharts('year');
});
</script>
HTML;
?>

