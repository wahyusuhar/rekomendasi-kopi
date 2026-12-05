import '@fontsource-variable/plus-jakarta-sans';
import '@fontsource-variable/fraunces';
import Chart from 'chart.js/auto';

window.Chart = Chart;

// Pengganti dialog bawaan Livewire (berbahasa Inggris) saat sesi halaman kedaluwarsa.
document.addEventListener('livewire:init', () => {
    let asked = false;

    window.Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            if (status !== 419) {
                return;
            }

            preventDefault();

            if (!asked) {
                asked = true;
                if (window.confirm('Halaman ini sudah terlalu lama terbuka. Muat ulang halaman sekarang?')) {
                    window.location.reload();
                }
            }
        });
    });
});

const rootStyle = () => getComputedStyle(document.documentElement);

const tokenColor =(name, alpha = 1) => {
    const hex = rootStyle().getPropertyValue(`--color-${name}`).trim().replace('#', '');
    const [r, g, b] = [0, 2, 4].map((start) => parseInt(hex.slice(start, start + 2), 16));

    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
};

/**
 * Radar chart skala 1–5. Setiap dataset memakai nama token warna, misalnya "leaf" atau "coffee".
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('radarChart', ({ labels, datasets }) => ({
        chart: null,

        init() {
            const fontFamily = getComputedStyle(document.body).fontFamily;

            this.chart = new Chart(this.$refs.canvas, {
                type: 'radar',
                data: {
                    labels,
                    datasets: datasets.map(({ label, data, color }) => ({
                        label,
                        data,
                        borderColor: tokenColor(color),
                        backgroundColor: tokenColor(color, 0.15),
                        pointBackgroundColor: tokenColor(color),
                        borderWidth: 2,
                    })),
                },
                options: {
                    maintainAspectRatio: false,
                    animation: false,
                    scales: {
                        r: {
                            min: 0,
                            max: 5,
                            ticks: { stepSize: 1, color: tokenColor('muted'), backdropColor: 'transparent', font: { family: fontFamily } },
                            grid: { color: tokenColor('line') },
                            angleLines: { color: tokenColor('line') },
                            pointLabels: { color: tokenColor('espresso'), font: { family: fontFamily, size: 12 } },
                        },
                    },
                    plugins: {
                        legend: {
                            display: datasets.length > 1,
                            labels: { color: tokenColor('espresso'), font: { family: fontFamily } },
                        },
                    },
                },
            });
        },

        destroy() {
            this.chart?.destroy();
        },
    }));

    /**
     * Grafik batang satu seri. "max" opsional (misalnya 100 untuk indeks %), "suffix" ditambahkan ke label sumbu dan tooltip.
     */
    window.Alpine.data('barChart', ({ labels, data, label, color, max = null, suffix = '', decimals = 0 }) => ({
        chart: null,

        init() {
            const fontFamily = getComputedStyle(document.body).fontFamily;
            const format = (value) => value.toLocaleString('id-ID', { maximumFractionDigits: decimals }) + suffix;

            this.chart = new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label,
                        data,
                        backgroundColor: tokenColor(color, 0.85),
                        borderRadius: 4,
                        maxBarThickness: 48,
                    }],
                },
                options: {
                    maintainAspectRatio: false,
                    animation: false,
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: tokenColor('espresso'), font: { family: fontFamily } },
                        },
                        y: {
                            beginAtZero: true,
                            max: max ?? undefined,
                            ticks: { precision: 0, color: tokenColor('muted'), font: { family: fontFamily }, callback: format },
                            grid: { color: tokenColor('line') },
                        },
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: (context) => format(context.parsed.y) } },
                    },
                },
            });
        },

        destroy() {
            this.chart?.destroy();
        },
    }));
});
