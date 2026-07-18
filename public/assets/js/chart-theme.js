const ChartTheme = {
    status: {
        ok: '#2f7d54',
        due_soon: '#a8701f',
        overdue: '#a8442f',
        no_record: '#5c6b78',
    },
    statusBg: {
        ok: '#dcece2',
        due_soon: '#f3e6cf',
        overdue: '#f2ddd6',
        no_record: '#e6eaed',
    },
    equipmentStatus: {
        active: '#2f7d54',
        inactive: '#a8701f',
        disposed: '#5c6b78',
    },
    result: {
        pass: '#2f7d54',
        fail: '#a8442f',
        conditional: '#a8701f',
    },
    defaults(chartType) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: chartType === 'doughnut' ? 'right' : 'top',
                    labels: { font: { family: 'Segoe UI, Sarabun, Tahoma, sans-serif' } },
                },
                tooltip: { enabled: true },
            },
        };
    },
};
