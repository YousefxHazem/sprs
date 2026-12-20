import {
    Chart, BarController, BarElement, LineController, LineElement, PointElement,
    CategoryScale, LinearScale, Legend, Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, LineController, LineElement, PointElement,
    CategoryScale, LinearScale, Legend, Tooltip);

Chart.defaults.font.family = "'Bricolage Grotesque', system-ui, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = '#67625a';
Chart.defaults.animation = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 300 };

// Charts are described in the page as JSON: <canvas data-chart='{"type": ..., "data": ..., "options": ...}'>
document.querySelectorAll('canvas[data-chart]').forEach((el) => {
    const cfg = JSON.parse(el.dataset.chart);
    cfg.options = Object.assign({
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8 } } },
    }, cfg.options || {});
    (cfg.data.datasets || []).forEach((d) => { if (cfg.type === 'bar' && d.borderRadius === undefined) d.borderRadius = 8; });
    if (cfg.options.scales) Object.values(cfg.options.scales).forEach((ax) => { ax.grid = Object.assign({ color: '#ece7dd' }, ax.grid || {}); ax.border = { display: false }; });
    new Chart(el, cfg);
});

// Small-screen menu.
const toggle = document.querySelector('.menu-toggle');
if (toggle) {
    toggle.addEventListener('click', () => {
        const side = document.querySelector('.sidebar');
        const open = side.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
}

// Confirm before actions that cannot be undone.
document.querySelectorAll('form[data-confirm]').forEach((f) => {
    f.addEventListener('submit', (e) => {
        if (!window.confirm(f.dataset.confirm)) e.preventDefault();
    });
});
