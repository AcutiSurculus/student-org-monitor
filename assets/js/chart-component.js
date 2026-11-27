const OrgCharts = (function () {
    const COLORS = {
        navy: '#142d62', red: '#c8102e', gold: '#f5c400', green: '#26734d',
        grid: '#e5e5e5', text: '#222222'
    };
    const PALETTE = [COLORS.navy, COLORS.gold, COLORS.red, COLORS.green, '#1e4385', '#888888'];

    function fail(canvas, msg) {
        const p = document.createElement('p');
        p.style.cssText = 'color:#666;font-size:0.85rem;text-align:center;';
        p.textContent = msg;
        canvas.parentNode.replaceChild(p, canvas);
    }

    function make(id, config) {
        const canvas = document.getElementById(id);
        if (!canvas) return null;
        if (typeof Chart === 'undefined') {
            fail(canvas, 'Chart could not load. Check your internet connection.');
            return null;
        }
        Chart.defaults.font.family = "'Open Sans', sans-serif";
        Chart.defaults.font.size = 13;           // large, readable text on phones
        Chart.defaults.color = COLORS.text;
        config.options = Object.assign({ responsive: true, maintainAspectRatio: false }, config.options);
        return new Chart(canvas, config);
    }

    function bar(id, labels, values, opts) {
        opts = opts || {};
        return make(id, {
            type: 'bar',
            data: { labels: labels, datasets: [{
                label: opts.label || 'Points', data: values,
                backgroundColor: PALETTE.slice(0, values.length), borderRadius: 6 }] },
            options: {
                indexAxis: opts.horizontal ? 'y' : 'x',
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: COLORS.grid }, beginAtZero: true },
                    y: { grid: { color: COLORS.grid }, beginAtZero: true }
                }
            }
        });
    }

    function line(id, labels, values, opts) {
        opts = opts || {};
        return make(id, {
            type: 'line',
            data: { labels: labels, datasets: [{
                label: opts.label || 'Points', data: values,
                borderColor: COLORS.navy, backgroundColor: 'rgba(20,45,98,0.12)',
                fill: true, tension: 0.3, pointRadius: 5, pointBackgroundColor: COLORS.gold,
                pointBorderColor: COLORS.navy }] },
            options: {
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, grid: { color: COLORS.grid } },
                          x: { grid: { display: false } } }
            }
        });
    }

    function doughnut(id, labels, values, opts) {
        opts = opts || {};
        return make(id, {
            type: 'doughnut',
            data: { labels: labels, datasets: [{
                data: values, backgroundColor: opts.colors || PALETTE.slice(0, values.length),
                borderWidth: 2, borderColor: '#ffffff' }] },
            options: { cutout: '55%', plugins: { legend: { position: 'bottom' } } }
        });
    }

    return { bar: bar, line: line, doughnut: doughnut, colors: COLORS };
})();
