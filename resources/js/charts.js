import Chart from 'chart.js/auto';

const charts = new Map();

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

const formatMoney = (value, symbol) => `${symbol}${number(value).toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
})}`.trim();

const prepare = (canvas, config) => {
    const symbol = canvas.dataset.currencySymbol || '$';
    const options = config.options ?? {};

    return {
        ...config,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            ...options,
            plugins: {
                legend: { position: 'bottom' },
                ...(options.plugins ?? {}),
                tooltip: {
                    ...(options.plugins?.tooltip ?? {}),
                    callbacks: {
                        ...(options.plugins?.tooltip?.callbacks ?? {}),
                        label(context) {
                            const value = context.parsed?.y ?? context.parsed?.x ?? context.raw;
                            const label = context.dataset?.label || context.label || '';
                            const text = formatMoney(value, symbol);

                            return label ? `${label}: ${text}` : text;
                        },
                    },
                },
            },
        },
    };
};

const api = {
    init(target, config) {
        const canvas = typeof target === 'string' ? document.getElementById(target) : target;

        if (! canvas) {
            return;
        }

        api.destroy(canvas.id);
        charts.set(canvas.id, new Chart(canvas, prepare(canvas, config)));
    },

    destroy(id) {
        const chart = charts.get(id);

        if (! chart) {
            return;
        }

        chart.destroy();
        charts.delete(id);
    },
};

window.DashboardChart = api;
