// Gráficos do painel da equipe (Chart.js do npm, só os módulos usados).
// Cores de status vêm das variáveis CSS --status-* (app.css), a mesma fonte das etiquetas e das tabelas.
import {
    Chart, DoughnutController, PieController, LineController, ArcElement, LineElement, PointElement,
    CategoryScale, LinearScale, Tooltip, Legend, Filler,
} from 'chart.js';

Chart.register(DoughnutController, PieController, LineController, ArcElement, LineElement, PointElement,
    CategoryScale, LinearScale, Tooltip, Legend, Filler);

Chart.defaults.font.family = 'Figtree, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.font.size = 13;
Chart.defaults.color = '#3D5A4E'; // musgo
if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    Chart.defaults.animation = false;
}

const GRID = 'rgba(61, 90, 78, 0.15)';
const pct = (valor, total) => (total ? (valor / total) * 100 : 0).toLocaleString('pt-BR', { maximumFractionDigits: 1 });

// Fatias com valor real mas minúsculo (ex.: 2 de 1.022) sumiriam no desenho. Elas ganham uma largura mínima visual;
// tooltip e tabela de legenda continuam com o valor real.
const FATIA_MINIMA = 0.02;
const desenhar = (valores) => {
    const total = valores.reduce((a, b) => a + b, 0);
    return valores.map((v) => (v > 0 ? Math.max(v, total * FATIA_MINIMA) : 0));
};

export const statusColor = (key) => getComputedStyle(document.documentElement).getPropertyValue(`--status-${key}`).trim() || '#3D5A4E';

// Cor literal ou var(--...) do app.css.
const cor = (c) => (c.startsWith('var(') ? getComputedStyle(document.documentElement).getPropertyValue(c.slice(4, -1)).trim() : c);

const builders = {
    // Rosca: a legenda é a tabela ao lado (acessível), por isso sem legenda do gráfico.
    doughnut: (cfg) => {
        const total = cfg.values.reduce((a, b) => a + b, 0);
        return {
            type: 'doughnut',
            data: { labels: cfg.labels, datasets: [{ data: desenhar(cfg.values), backgroundColor: cfg.statuses.map(statusColor), borderColor: '#fff', borderWidth: 2 }] },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '66%',
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => ` ${c.label}: ${cfg.values[c.dataIndex].toLocaleString('pt-BR')} (${pct(cfg.values[c.dataIndex], total)}%)` } } },
            },
        };
    },

    // Pizza: a legenda é a lista abaixo (componente x-pizza), com quantidade e percentual.
    pie: (cfg) => {
        const total = cfg.values.reduce((a, b) => a + b, 0);
        return {
            type: 'pie',
            data: { labels: cfg.labels, datasets: [{ data: desenhar(cfg.values), backgroundColor: cfg.colors.map(cor), borderColor: '#fff', borderWidth: 2 }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => ` ${cfg.values[c.dataIndex].toLocaleString('pt-BR')} (${pct(cfg.values[c.dataIndex], total)}%)` } } },
            },
        };
    },

    // Linhas: uma por categoria, com a soma dos menores tracejada. Clicar na legenda esconde a linha.
    line: (cfg) => ({
        type: 'line',
        data: {
            labels: cfg.labels,
            datasets: cfg.series.map((s) => ({
                label: s.nome, data: s.dados, borderColor: cor(s.cor), borderDash: s.resto ? [6, 4] : [], borderWidth: 2.5,
                backgroundColor: cfg.series.length === 1 ? 'rgba(16, 165, 87, 0.12)' : cor(s.cor), fill: cfg.series.length === 1,
                cubicInterpolationMode: 'monotone', pointRadius: cfg.labels.length > 14 ? 2 : 4, pointBackgroundColor: cor(s.cor),
            })),
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: GRID }, ticks: { precision: 0 } } },
            plugins: { legend: { display: cfg.series.length > 1, position: 'bottom', labels: { usePointStyle: true, pointStyle: 'line', padding: 16 } } },
        },
    }),
};

function init() {
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        let cfg;
        try {
            cfg = JSON.parse(canvas.dataset.chart);
        } catch {
            return; // configuração inválida: a tabela ao lado continua com os dados
        }
        if (builders[cfg.type]) new Chart(canvas, builders[cfg.type](cfg));
    });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
