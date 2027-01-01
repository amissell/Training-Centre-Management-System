const sidebar = document.querySelector('[data-sidebar]');
const backdrop = document.querySelector('[data-sidebar-backdrop]');
const toggle = document.querySelector('[data-sidebar-toggle]');
const closeButton = document.querySelector('[data-sidebar-close]');

if (sidebar && backdrop && toggle && closeButton) {
    const desktop = window.matchMedia('(min-width: 1024px)');
    let mobileOpen = false;

    const setOpen = (open, restoreFocus = false) => {
        mobileOpen = !desktop.matches && open;
        const visible = desktop.matches || mobileOpen;

        sidebar.classList.toggle('-translate-x-full', !visible);
        sidebar.inert = !visible;
        sidebar.setAttribute('aria-hidden', String(!visible));
        backdrop.classList.toggle('hidden', !mobileOpen);
        toggle.setAttribute('aria-expanded', String(mobileOpen));
        document.body.classList.toggle('overflow-hidden', mobileOpen);

        if (mobileOpen) {
            closeButton.focus();
        } else if (restoreFocus && !desktop.matches) {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => {
        setOpen(!mobileOpen);
    });
    closeButton.addEventListener('click', () => setOpen(false, true));
    backdrop.addEventListener('click', () => setOpen(false, true));
    document.addEventListener('keydown', (event) => {
        if (!mobileOpen) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false, true);
            return;
        }

        if (event.key === 'Tab') {
            const focusable = [...sidebar.querySelectorAll('a[href], button:not([disabled])')];
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
    desktop.addEventListener('change', () => {
        const focusWasInsideSidebar = sidebar.contains(document.activeElement);
        setOpen(false);

        if (focusWasInsideSidebar) {
            if (desktop.matches) {
                sidebar.querySelector('a[href]')?.focus();
            } else {
                toggle.focus();
            }
        }
    });
    setOpen(false);
}

const numberFormat = new Intl.NumberFormat('fr-MA', { maximumFractionDigits: 0 });
const moneyFormat = new Intl.NumberFormat('fr-MA', {
    style: 'currency',
    currency: 'MAD',
    maximumFractionDigits: 2,
});
const chartPalettes = {
    attendance: ['#10b981', '#f59e0b', '#f43f5e'],
    payments: ['#10b981', '#f59e0b', '#f43f5e'],
};

const chartCanvases = [...document.querySelectorAll('[data-admin-chart]')];

const renderChart = (canvas, Chart) => {
    const labels = JSON.parse(canvas.dataset.labels ?? '[]');
    const values = JSON.parse(canvas.dataset.values ?? '[]').map(Number);
    const type = canvas.dataset.adminChart;
    const isDoughnut = type === 'doughnut';
    const isCurrency = canvas.dataset.chartCurrency === 'MAD';

    new Chart(canvas, {
        type,
        data: {
            labels,
            datasets: [{
                data: values,
                borderColor: isDoughnut ? undefined : '#184d9b',
                backgroundColor: isDoughnut
                    ? chartPalettes[canvas.dataset.chartPalette] ?? chartPalettes.attendance
                    : type === 'bar' ? '#7594cb' : 'rgba(24, 77, 155, 0.12)',
                borderWidth: isDoughnut ? 0 : 2,
                borderRadius: type === 'bar' ? 6 : 0,
                borderSkipped: false,
                fill: type === 'line',
                tension: 0.35,
                pointRadius: type === 'line' ? 3 : 0,
                pointHoverRadius: 5,
                pointBackgroundColor: '#184d9b',
                hoverOffset: isDoughnut ? 5 : 0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: isDoughnut ? '68%' : undefined,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: {
                    display: isDoughnut,
                    position: 'bottom',
                    labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 18, color: '#64748b', font: { size: 11 } },
                },
                tooltip: {
                    displayColors: !isDoughnut,
                    callbacks: {
                        label(context) {
                            const value = context.parsed.y ?? context.parsed;
                            const label = context.dataset.label ? `${context.dataset.label}: ` : '';
                            return `${label}${isCurrency ? moneyFormat.format(value) : numberFormat.format(value)}`;
                        },
                    },
                },
            },
            scales: isDoughnut ? {} : {
                x: {
                    grid: { display: false, drawBorder: false },
                    border: { display: false },
                    ticks: { color: '#94a3b8', maxRotation: 0, autoSkip: true, maxTicksLimit: 8, font: { size: 10 } },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9', drawBorder: false },
                    border: { display: false, dash: [3, 4] },
                    ticks: {
                        color: '#94a3b8',
                        precision: 0,
                        maxTicksLimit: 5,
                        font: { size: 10 },
                        callback(value) {
                            return isCurrency ? moneyFormat.format(value) : numberFormat.format(value);
                        },
                    },
                },
            },
        },
    });

    canvas.parentElement?.setAttribute('aria-busy', 'false');
};

if (chartCanvases.length > 0) {
    void import('chart.js/auto').then(({ default: Chart }) => {
        chartCanvases.forEach((canvas) => renderChart(canvas, Chart));
    }).catch(() => {
        chartCanvases.forEach((canvas) => canvas.parentElement?.setAttribute('aria-busy', 'false'));
    });
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const openButton = event.target.closest('[data-modal-open]');
    if (openButton) {
        document.getElementById(openButton.dataset.modalOpen)?.showModal();
    }

    const closeButton = event.target.closest('[data-modal-close]');
    closeButton?.closest('dialog')?.close();
});

document.querySelectorAll('[data-toast]').forEach((toast) => {
    window.setTimeout(() => {
        toast.classList.add('opacity-0', '-translate-y-1');
        window.setTimeout(() => toast.remove(), 200);
    }, 6000);
});
