
document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // Current Date
    // ==========================================

    const dateEl = document.getElementById('todayDate');

    if (dateEl) {
        dateEl.textContent = new Intl.DateTimeFormat('en-PH', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        }).format(new Date());
    }


    // ==========================================
    // Sidebar Toggle
    // ==========================================

    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('menuToggle');

    if (toggle) {
        toggle.addEventListener('click', () => {
            if (sidebar) {
                sidebar.classList.toggle('open');
            }
        });
    }

    // Close sidebar when clicking outside on smaller screens
    document.addEventListener('click', e => {
        if (
            window.innerWidth < 900 &&
            sidebar &&
            toggle &&
            sidebar.classList.contains('open') &&
            !sidebar.contains(e.target) &&
            !toggle.contains(e.target)
        ) {
            sidebar.classList.remove('open');
        }
    });


    // ==========================================
    // Table Search
    // ==========================================

    const search = document.getElementById('tableSearch');

    if (search) {
        search.addEventListener('input', () => {
            const q = search.value.toLowerCase();

            document.querySelectorAll('table.searchable tbody tr')
                .forEach(tr => {
                    tr.style.display = tr.innerText.toLowerCase().includes(q)
                        ? ''
                        : 'none';
                });
        });
    }


    // ==========================================
    // Chart Configuration
    // ==========================================

    const palette = [
        '#0f766e',
        '#4f8f86',
        '#8ab7aa',
        '#e5a54b',
        '#7b91c7',
        '#9a83b8'
    ];

    const baseOptions = {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    color: '#82918d'
                }
            },

            y: {
                beginAtZero: true,

                grid: {
                    color: '#edf1ef'
                },

                ticks: {
                    precision: 0,
                    color: '#82918d'
                }
            }
        }
    };


    // ==========================================
    // Trend Chart
    // ==========================================

    const trend = document.getElementById('trendChart');

    if (trend && window.Chart) {
        new Chart(trend, {
            type: 'line',

            data: {
                labels: window.trendData?.labels || [],

                datasets: [{
                    label: 'Reports',
                    data: window.trendData?.values || [],
                    borderColor: '#0f766e',
                    backgroundColor: 'rgba(15,118,110,.10)',
                    fill: true,
                    tension: 0.38,
                    pointRadius: 4,
                    pointBackgroundColor: '#0f766e'
                }]
            },

            options: {
                ...baseOptions,

                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }


    // ==========================================
    // Category Doughnut Chart
    // ==========================================

    const cat = document.getElementById('categoryChart');

    if (cat && window.Chart) {
        const d = window.categoryData || {
            labels: [],
            values: []
        };

        new Chart(cat, {
            type: 'doughnut',

            data: {
                labels: d.labels,

                datasets: [{
                    data: d.values,
                    backgroundColor: palette,
                    borderWidth: 3,
                    borderColor: '#fff',
                    hoverOffset: 5
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',

                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // Generate category legend
        const leg = document.getElementById('categoryLegend');

        if (leg) {
            leg.innerHTML = d.labels.map((l, i) => `
                <div>
                    <i style="background:${palette[i % palette.length]}"></i>
                    <span>${escapeHtml(l)}</span>
                    <b>${d.values[i]}</b>
                </div>
            `).join('');
        }
    }


    // ==========================================
    // AI Analytics Charts
    // ==========================================

    const a = window.analyticsData;

    [
        ['analyticsBar', 'bar', a?.types, a?.typeValues],
        ['areaChart', 'bar', a?.areas, a?.areaValues],
        ['monthlyChart', 'line', a?.months, a?.monthValues]
    ].forEach(([id, type, labels, values]) => {

        const el = document.getElementById(id);

        if (el && window.Chart) {
            new Chart(el, {
                type,

                data: {
                    labels: labels || [],

                    datasets: [{
                        label: 'Records',
                        data: values || [],

                        backgroundColor: type === 'line'
                            ? 'rgba(15,118,110,.12)'
                            : palette,

                        borderColor: type === 'line'
                            ? '#0f766e'
                            : 'transparent',

                        borderWidth: type === 'line' ? 2 : 0,
                        borderRadius: 7,
                        fill: type === 'line',
                        tension: 0.35
                    }]
                },

                options: {
                    ...baseOptions,
                    maintainAspectRatio: false
                }
            });
        }
    });


    // ==========================================
    // Map Configuration
    // ==========================================

    const mapOpts = {
        zoomControl: true,
        scrollWheelZoom: false
    };


    // ==========================================
    // Community Risk Map
    // Barangay San Francisco
    // ==========================================

    function addMap(id, zoom) {

        const el = document.getElementById(id);

        if (!el || !window.L) {
            return;
        }

        // Barangay San Francisco map center
        const sanFranciscoCenter = [14.04461, 121.18821];

        const map = L.map(id, mapOpts).setView(
            sanFranciscoCenter,
            zoom
        );

        // OpenStreetMap tiles
        L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19
            }
        ).addTo(map);

        // Reports from index.php
        const data = window.purokData || {};

        // Three puroks only
        // NOTE: These are temporary display coordinates,
        // not verified purok locations or boundaries.
        const puroks = [
            {
                name: 'Purok 3',
                coords: [14.0450, 121.1875]
            },
            {
                name: 'Purok 2',
                coords: [14.0446, 121.1882]
            },
            {
                name: 'Purok 1',
                coords: [14.0441, 121.1890]
            }
        ];

        puroks.forEach(purok => {

            const total = Number(data[purok.name] || 0);

            // Risk color based on report count
            const color = total >= 5
                ? '#dc2626'
                : total >= 3
                    ? '#e49b39'
                    : '#0f766e';

            // Purok marker
            L.circleMarker(purok.coords, {
                radius: 11,
                color: color,
                fillColor: color,
                fillOpacity: 0.8,
                weight: 2
            })
            .addTo(map)
            .bindPopup(
                '<b>' + purok.name + '</b><br>' +
                'Total reports: ' + total
            );

        });

        // Refresh map dimensions
        setTimeout(() => {
            map.invalidateSize();
        }, 250);

    }


    // ==========================================
    // Initialize Maps
    // ==========================================

    addMap('dashboardMap', 16);
    addMap('fullMap', 16);


    // ==========================================
    // HTML Escape Helper
    // ==========================================

    function escapeHtml(s) {

        return String(s).replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[c]));

    }


    // ==========================================
    // SECURITY MODAL
    // ==========================================

    const securityModal = document.getElementById('securityModal');
    const openSecurity = document.getElementById('openSecurityModal');
    const closeSecurity = document.getElementById('closeSecurityModal');
    const cancelSecurity = document.getElementById('cancelSecurityModal');

    // Open modal
    function openSecurityPopup() {
        if (securityModal) {
            securityModal.classList.add('show');
        }
    }

    // Close modal
    function closeSecurityPopup() {
        if (securityModal) {
            securityModal.classList.remove('show');
        }
    }

    // Open button
    if (openSecurity) {
        openSecurity.addEventListener('click', openSecurityPopup);
    }

    // Close button (X)
    if (closeSecurity) {
        closeSecurity.addEventListener('click', closeSecurityPopup);
    }

    // Cancel button
    if (cancelSecurity) {
        cancelSecurity.addEventListener('click', closeSecurityPopup);
    }

    // Close when clicking outside modal content
    if (securityModal) {
        securityModal.addEventListener('click', function(event) {
            if (event.target === securityModal) {
                closeSecurityPopup();
            }
        });
    }

    // Close when pressing Escape
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeSecurityPopup();
        }
    });

});
