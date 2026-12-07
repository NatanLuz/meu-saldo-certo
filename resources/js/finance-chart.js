import { BarController, BarElement, CategoryScale, Chart, Legend, LinearScale, Tooltip } from "chart.js";

Chart.register(BarController, BarElement, CategoryScale, Legend, LinearScale, Tooltip);

export function mountFinanceChart(ctx) {
    const monthlyData = JSON.parse(ctx.dataset.financeChart);

    const currencyFormatter = new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    });

    const getChartTheme = () => {
        const isDark = document.documentElement.classList.contains('dark');

        return {
            gridColor: isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(148, 163, 184, 0.32)',
            tickColor: isDark ? '#e6eef8' : '#0f172a',
            legendColor: isDark ? '#e6eef8' : '#0f172a',
            tooltipBg: isDark ? 'rgba(10,14,20,0.95)' : '#ffffff',
            tooltipBorder: isDark ? '#21303b' : '#e6eaf0',
            income: isDark ? '#34d399' : '#16a34a',
            expense: isDark ? '#fb7185' : '#dc2626',
        };
    };

    const buildChart = () => {
        const theme = getChartTheme();

        return new Chart(ctx, {
            type: 'bar',
            data: {
                labels: monthlyData.labels,
                datasets: [
                    {
                        label: 'Receitas',
                        data: monthlyData.income,
                        backgroundColor: theme.income,
                        borderRadius: 8,
                        maxBarThickness: 40,
                        barPercentage: 0.88,
                        categoryPercentage: 0.78,
                    },
                    {
                        label: 'Despesas',
                        data: monthlyData.expense,
                        backgroundColor: theme.expense,
                        borderRadius: 8,
                        maxBarThickness: 40,
                        barPercentage: 0.88,
                        categoryPercentage: 0.78,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        top: 12,
                        right: 10,
                        bottom: 8,
                        left: 10,
                    },
                },
                plugins: {
                    legend: {
                        display: true,
                        labels: {
                            color: theme.legendColor,
                            font: { weight: '600', size: 12 }
                        },
                    },
                    tooltip: {
                        backgroundColor: theme.tooltipBg,
                        borderColor: theme.tooltipBorder,
                        borderWidth: 1,
                        titleColor: theme.tickColor,
                        bodyColor: theme.tickColor,
                        titleFont: { weight: '600' },
                        bodyFont: { weight: '500' },
                        callbacks: {
                            label(context) {
                                const value = Number(context.raw ?? 0);
                                return `${context.dataset.label}: ${currencyFormatter.format(value)}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        ticks: {
                            color: theme.tickColor,
                            font: { weight: '600', size: 11 },
                            autoSkip: true,
                        },
                        grid: {
                            color: theme.gridColor,
                        },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: theme.tickColor,
                            font: { weight: '600', size: 12 },
                            callback(value) {
                                return currencyFormatter.format(Number(value));
                            },
                        },
                        grid: {
                            color: theme.gridColor,
                        },
                    },
                },
            },
        });
    };

    let chart = buildChart();

    window.addEventListener('theme-changed', () => {
        chart.destroy();
        chart = buildChart();
    });
}
