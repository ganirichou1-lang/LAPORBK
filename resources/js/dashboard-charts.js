// Grafik statistik di dashboard Guru BK (Chart.js dimuat terpisah hanya di halaman tersebut).
// Setiap <canvas data-chart="line|bar" data-chart-source="id-json"> membaca datanya dari
// <script type="application/json" id="id-json">{"labels": [...], "values": [...]}</script>.
window.addEventListener('load', () => {
    const canvases = document.querySelectorAll('canvas[data-chart]');

    if (!canvases.length || typeof window.Chart === 'undefined') return;

    const brand = '#335ac2';      // --color-brand-600
    const brandSoft = 'rgba(51, 90, 194, 0.10)';
    const ink = '#5b6478';        // teks sumbu
    const grid = '#eef1f6';       // garis bantu tipis

    window.Chart.defaults.font.family = '"Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif';
    window.Chart.defaults.color = ink;

    // Gaya tooltip bersama untuk semua grafik.
    const tooltip = {
        backgroundColor: '#172033',
        padding: 10,
        cornerRadius: 8,
        displayColors: false,
        callbacks: { label: (context) => `${context.parsed[context.chart.options.indexAxis === 'y' ? 'x' : 'y']} laporan` },
    };

    // Membuat satu grafik untuk setiap <canvas> (bar = horizontal, line = garis berarsir).
    canvases.forEach((canvas) => {
        const source = document.getElementById(canvas.dataset.chartSource);
        if (!source) return;

        let data;
        try {
            data = JSON.parse(source.textContent);
        } catch {
            return;
        }

        const isBar = canvas.dataset.chart === 'bar';
        const valueAxis = {
            beginAtZero: true,
            ticks: { precision: 0 },
            grid: { color: grid },
            border: { display: false },
        };
        const labelAxis = { grid: { display: false }, border: { color: grid } };

        new window.Chart(canvas, {
            type: isBar ? 'bar' : 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Laporan',
                    data: data.values,
                    borderColor: brand,
                    backgroundColor: isBar ? brand : brandSoft,
                    borderWidth: isBar ? 0 : 2,
                    borderRadius: isBar ? 4 : 0,
                    borderSkipped: 'start',
                    maxBarThickness: 22,
                    fill: !isBar,
                    tension: 0.3,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#fff',
                    pointBorderWidth: 2,
                }],
            },
            options: {
                indexAxis: isBar ? 'y' : 'x',
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip },
                scales: isBar ? { x: valueAxis, y: labelAxis } : { x: labelAxis, y: valueAxis },
            },
        });
    });
});
