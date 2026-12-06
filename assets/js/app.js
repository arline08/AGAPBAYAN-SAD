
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
// FINAL PUROK ILLNESS MAPPING
// ==========================================

// Coordinates captured from the map
const purokBoundaries = {
    "Purok 1": [
        [14.038016, 121.190532],
        [14.03735, 121.188366],
        [14.034977, 121.188216],
        [14.032895, 121.189567],
        [14.032062, 121.190876],
        [14.030251, 121.191476],
        [14.028836, 121.192205],
        [14.029647, 121.19345],
        [14.029981, 121.194222],
        [14.02921, 121.19493],
        [14.030438, 121.196066],
        [14.032, 121.19523],
        [14.034082, 121.194737],
        [14.035455, 121.194458],
        [14.036205, 121.194329],
        [14.037162, 121.194543]
    ],

    "Purok 2": [
        [14.043508, 121.18904],
        [14.042384, 121.185522],
        [14.039469, 121.187045],
        [14.037835, 121.187914],
        [14.038137, 121.189995],
        [14.038616, 121.191593],
        [14.038095, 121.192579],
        [14.037346, 121.193427],
        [14.037783, 121.194639],
        [14.039573, 121.193952],
        [14.040958, 121.192579],
        [14.042602, 121.191882],
        [14.043633, 121.191496],
        [14.04381, 121.190413]
    ],

    "Purok 3": [
        [14.051574, 121.186026],
        [14.050752, 121.184331],
        [14.049544, 121.184525],
        [14.048847, 121.183238],
        [14.046099, 121.183645],
        [14.045194, 121.184814],
        [14.043414, 121.185007],
        [14.042644, 121.185415],
        [14.043591, 121.189007],
        [14.044111, 121.19082],
        [14.045048, 121.192043],
        [14.048087, 121.191506],
        [14.050897, 121.19052],
        [14.052042, 121.187549],
        [14.051792, 121.186712]
    ]
};

// Colors for each Purok
const purokColors = {
    "Purok 1": "#3498db",
    "Purok 2": "#2ecc71",
    "Purok 3": "#f39c12"
};

// Get report totals
const purokData = window.purokData || {};

// Create map
function addMap(id, zoom) {
    const container = document.getElementById(id);

    if (!container || container._leaflet_id) return;

    const map = L.map(id, {
        zoomControl: true,
        scrollWheelZoom: false
    });

    L.tileLayer(
        "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
        {
            attribution: "&copy; OpenStreetMap contributors",
            maxZoom: 19
        }
    ).addTo(map);

    // Full illness map: display actual Purok polygons
if (id === "fullMap" || id === "dashboardMap") {        const allLayers = [];

        Object.entries(purokBoundaries).forEach(([purok, points]) => {
            const color = purokColors[purok];

            const total = Number(purokData[purok] || 0);

            const polygon = L.polygon(points, {
                color: color,
                fillColor: color,
                fillOpacity: 0.30,
                weight: 3
            }).addTo(map);

            polygon.bindPopup(`
                <div style="min-width:150px">
                    <strong style="color:${color};font-size:15px">
                        ${purok}
                    </strong>
                    <br>
                    <span>Illness Reports: <strong>${total}</strong></span>
                </div>
            `);

            polygon.bindTooltip(purok, {
                permanent: true,
                direction: "center",
                className: "purok-label"
            });

            allLayers.push(polygon);
        });

        // Automatically fit all three Purok boundaries
        const group = L.featureGroup(allLayers);

        if (group.getBounds().isValid()) {
            map.fitBounds(group.getBounds(), {
                padding: [25, 25]
            });
        }

    } else {
        // Keep dashboard map markers
        const puroks = [
            { name: "Purok 3", coords: [14.0450, 121.1875] },
            { name: "Purok 2", coords: [14.0446, 121.1882] },
            { name: "Purok 1", coords: [14.0441, 121.1890] }
        ];

        puroks.forEach(p => {
            const total = Number(purokData[p.name] || 0);

            let color = "#16a085";

            if (total >= 5) color = "#e74c3c";
            else if (total >= 3) color = "#f39c12";

            L.circleMarker(p.coords, {
                radius: 10,
                color: color,
                fillColor: color,
                fillOpacity: 0.8,
                weight: 2
            })
            .addTo(map)
            .bindPopup(`
                <strong>${p.name}</strong><br>
                Illness Reports: ${total}
            `);
        });

        map.setView([14.04461, 121.18821], zoom || 16);
    }

    setTimeout(() => map.invalidateSize(), 200);
}

// Initialize maps
addMap("dashboardMap", 16);
addMap("fullMap", 16);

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
