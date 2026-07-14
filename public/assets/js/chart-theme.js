const ChartTheme = {
    status: {
        ok: '#15803d',
        due_soon: '#b45309',
        overdue: '#b91c1c',
        no_record: '#64748b',
    },
    statusBg: {
        ok: '#dcfce7',
        due_soon: '#fef3c7',
        overdue: '#fee2e2',
        no_record: '#f1f5f9',
    },
    equipmentStatus: {
        active: '#15803d',
        inactive: '#b45309',
        disposed: '#64748b',
    },
    result: {
        pass: '#15803d',
        fail: '#b91c1c',
        conditional: '#b45309',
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
