/**
 * Charts.js - Advanced Analytics Charts for TIER 2
 * Using Chart.js library for data visualization
 */

// Chart configuration defaults
Chart.defaults.font.family = "'Poppins', sans-serif";
Chart.defaults.color = '#64748b';

// Color palette
const colors = {
    primary: '#6366f1',
    success: '#10b981',
    warning: '#f59e0b',
    danger: '#ef4444',
    info: '#3b82f6',
    purple: '#8b5cf6',
    pink: '#ec4899'
};

// Gradient helper function
function createGradient(ctx, color1, color2) {
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, color1);
    gradient.addColorStop(1, color2);
    return gradient;
}

/**
 * 1. Damage Trend Chart (Line Chart)
 * Shows monthly damage trend
 */
async function initDamageTrendChart() {
    const ctx = document.getElementById('damageTrendChart');
    if (!ctx) return;

    try {
        const response = await fetch('/SarprasONE/Aplikasi/public/api/analytics/damage_trend.php');
        const data = await response.json();

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Rusak Ringan',
                        data: data.rusak_ringan,
                        borderColor: colors.warning,
                        backgroundColor: colors.warning + '20',
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Rusak Berat',
                        data: data.rusak_berat,
                        borderColor: colors.danger,
                        backgroundColor: colors.danger + '20',
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Hilang',
                        data: data.hilang,
                        borderColor: '#000',
                        backgroundColor: '#00000020',
                        fill: true,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Tren Kerusakan per Bulan (12 Bulan Terakhir)',
                        font: {
                            size: 16,
                            weight: 'bold'
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    } catch (error) {
        console.error('Error loading damage trend chart:', error);
    }
}

/**
 * 2. Category Damage Stats (Bar Chart)
 * Shows damage rate by category
 */
async function initCategoryDamageChart() {
    const ctx = document.getElementById('categoryDamageChart');
    if (!ctx) return;

    try {
        const response = await fetch('/SarprasONE/Aplikasi/public/api/analytics/category_stats.php');
        const data = await response.json();

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Tingkat Kerusakan (%)',
                    data: data.damage_rates,
                    backgroundColor: [
                        colors.primary + '80',
                        colors.success + '80',
                        colors.warning + '80',
                        colors.danger + '80',
                        colors.info + '80',
                        colors.purple + '80'
                    ],
                    borderColor: [
                        colors.primary,
                        colors.success,
                        colors.warning,
                        colors.danger,
                        colors.info,
                        colors.purple
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Tingkat Kerusakan per Kategori',
                        font: {
                            size: 16,
                            weight: 'bold'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.parsed.y.toFixed(2) + '%';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return value + '%';
                            }
                        }
                    }
                }
            }
        });
    } catch (error) {
        console.error('Error loading category damage chart:', error);
    }
}

/**
 * 3. Equipment Condition Distribution (Pie Chart)
 */
async function initConditionDistributionChart() {
    const ctx = document.getElementById('conditionDistributionChart');
    if (!ctx) return;

    try {
        const response = await fetch('/SarprasONE/Aplikasi/public/api/analytics/condition_distribution.php');
        const data = await response.json();

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'],
                datasets: [{
                    data: data.values,
                    backgroundColor: [
                        colors.success + '80',
                        colors.warning + '80',
                        colors.danger + '80',
                        '#00000080'
                    ],
                    borderColor: [
                        colors.success,
                        colors.warning,
                        colors.danger,
                        '#000'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    title: {
                        display: true,
                        text: 'Distribusi Kondisi Alat',
                        font: {
                            size: 16,
                            weight: 'bold'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.parsed / total) * 100).toFixed(1);
                                return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    } catch (error) {
        console.error('Error loading condition distribution chart:', error);
    }
}

/**
 * 4. Borrowing Trend (Area Chart)
 */
async function initBorrowingTrendChart() {
    const ctx = document.getElementById('borrowingTrendChart');
    if (!ctx) return;

    try {
        const response = await fetch('/SarprasONE/Aplikasi/public/api/analytics/borrowing_trend.php');
        const data = await response.json();

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Total Peminjaman',
                    data: data.total,
                    borderColor: colors.primary,
                    backgroundColor: createGradient(ctx.getContext('2d'), colors.primary + '60', colors.primary + '10'),
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Tren Peminjaman per Bulan',
                        font: {
                            size: 16,
                            weight: 'bold'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    } catch (error) {
        console.error('Error loading borrowing trend chart:', error);
    }
}

/**
 * 5. Top Borrowed Equipment (Horizontal Bar)
 */
async function initTopBorrowedChart() {
    const ctx = document.getElementById('topBorrowedChart');
    if (!ctx) return;

    try {
        const response = await fetch('/SarprasONE/Aplikasi/public/api/analytics/top_borrowed.php');
        const data = await response.json();

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Jumlah Peminjaman',
                    data: data.counts,
                    backgroundColor: colors.info + '80',
                    borderColor: colors.info,
                    borderWidth: 2
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Top 10 Alat Paling Sering Dipinjam',
                        font: {
                            size: 16,
                            weight: 'bold'
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    } catch (error) {
        console.error('Error loading top borrowed chart:', error);
    }
}

/**
 * 6. Maintenance Cost Trend
 */
async function initMaintenanceCostChart() {
    const ctx = document.getElementById('maintenanceCostChart');
    if (!ctx) return;

    try {
        const response = await fetch('/SarprasONE/Aplikasi/public/api/analytics/maintenance_cost.php');
        const data = await response.json();

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Biaya Maintenance (Rp)',
                    data: data.costs,
                    borderColor: colors.success,
                    backgroundColor: colors.success + '20',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Tren Biaya Maintenance',
                        font: {
                            size: 16,
                            weight: 'bold'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return 'Rp ' + (value / 1000) + 'K';
                            }
                        }
                    }
                }
            }
        });
    } catch (error) {
        console.error('Error loading maintenance cost chart:', error);
    }
}

// Dark mode support
function updateChartsForTheme() {
    const isDark = document.body.classList.contains('dark') ||
        document.documentElement.getAttribute('data-theme') === 'dark';

    Chart.defaults.color = isDark ? '#cbd5e1' : '#64748b';
    Chart.defaults.borderColor = isDark ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)';
    Chart.defaults.backgroundColor = isDark ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.05)';
}

// Initialize all charts when page loads
document.addEventListener('DOMContentLoaded', function () {
    updateChartsForTheme();

    // Initialize charts
    initDamageTrendChart();
    initCategoryDamageChart();
    initConditionDistributionChart();
    initBorrowingTrendChart();
    initTopBorrowedChart();
    initMaintenanceCostChart();
});

// Update charts when theme changes
const themeToggle = document.querySelector('.theme-toggle');
if (themeToggle) {
    themeToggle.addEventListener('click', function () {
        setTimeout(() => {
            updateChartsForTheme();
            // Reinitialize charts with new theme
            location.reload(); // Simple reload for theme change
        }, 100);
    });
}
