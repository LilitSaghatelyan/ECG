<?php
require_once __DIR__ . '/includes/layout.php';
renderHeader('Analysis Details', 'analyses', 'page-analysis-view');
?>

<style>
.hero-title-row {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-top: 10px;
    flex-wrap: wrap;
}

.hero-title-row h2 {
    margin: 0;
}

.hero-heart-badge {
    width: 62px;
    height: 62px;
    border-radius: 20px;
    display: grid;
    place-items: center;
    background: radial-gradient(circle at 35% 30%, #fff 0%, #fff7fb 35%, #ffe3ef 100%);
    border: 1px solid #f7cfe1;
    box-shadow: 0 14px 28px rgba(255, 77, 109, 0.12), inset 0 1px 0 rgba(255,255,255,0.9);
    flex: 0 0 auto;
}

.hero-heart-svg {
    width: 34px;
    height: 34px;
    display: block;
    filter: drop-shadow(0 8px 14px rgba(255, 77, 109, 0.22));
    animation: heartbeat 0.95s infinite ease-in-out;
    transform-origin: center;
}

@keyframes heartbeat {
    0% { transform: scale(1); }
    18% { transform: scale(1.14); }
    36% { transform: scale(1); }
    54% { transform: scale(1.08); }
    100% { transform: scale(1); }
}

.small-table-wrap {
    max-height: 420px;
    overflow: auto;
}

@media (max-width: 760px) {
    .hero-heart-badge {
        width: 50px;
        height: 50px;
    }

    .hero-heart-svg {
        width: 28px;
        height: 28px;
    }
}
</style>

<section class="hero hero-small">
    <div class="hero-main">
        <span class="hero-kicker">ՄԱՆՐԱՄԱՍՆԵՐ</span>

        <div class="hero-title-row">
            <div class="hero-heart-badge" aria-hidden="true">
                <svg class="hero-heart-svg" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="heartGradView" x1="0" x2="1" y1="0" y2="1">
                            <stop offset="0%" stop-color="#ff8fb7"/>
                            <stop offset="100%" stop-color="#ff4d6d"/>
                        </linearGradient>
                    </defs>
                    <path d="M32 56c-1.2 0-2.3-.4-3.2-1.2C18.4 45.5 12 39.8 8.8 33.6 5.5 27.3 5.8 20 10.4 15.6c5.1-4.9 13.3-4.6 18 1l3.6 4 3.6-4c4.7-5.6 12.9-5.9 18-1 4.6 4.4 4.9 11.7 1.6 18-3.2 6.2-9.6 11.9-20 21.2-.9.8-2 1.2-3.2 1.2z" fill="url(#heartGradView)"/>
                    <path d="M22 19.5c-2.4 0-4.7.9-6.4 2.6-3 2.9-3.1 7.8-.4 12.6" fill="none" stroke="rgba(255,255,255,.72)" stroke-width="4" stroke-linecap="round"/>
                </svg>
            </div>

            <h2>Պահպանված անալիզի դիտում</h2>
        </div>

        <p class="hero-subtext">Այստեղ երևում են ընտրված անալիզի գրաֆիկները, ցուցիչներն ու պահպանված տվյալները։</p>

        <div class="hero-actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">Տպել էջը</button>
            <a href="analyses.php" class="btn btn-secondary">Հետ գնալ</a>
        </div>
    </div>
</section>

<div id="loadingBox" class="status-box status-loading inline-status">Բեռնվում է...</div>

<div id="detailContent" class="hidden-block">
    <section class="summary-grid">
        <div class="summary-box">
            <span>Պացիենտ</span>
            <strong id="patientName">—</strong>
        </div>
        <div class="summary-box">
            <span>Heart Rate</span>
            <strong id="metricHr">—</strong>
        </div>
        <div class="summary-box">
            <span>SDNN</span>
            <strong id="metricSdnn">—</strong>
        </div>
        <div class="summary-box">
            <span>RMSSD</span>
            <strong id="metricRmssd">—</strong>
        </div>
    </section>

    <section class="dashboard-grid">
        <section class="panel">
            <div class="panel-head compact">
                <div>
                    <h3>Պահպանված տվյալներ</h3>
                    <p>Հիմնական մետատվյալներ</p>
                </div>
            </div>

            <div class="file-info-grid">
                <div class="file-info-card">
                    <span>Տեսակ</span>
                    <strong id="signalType">—</strong>
                </div>

                <div class="file-info-card">
                    <span>Ֆայլ</span>
                    <strong id="fileName">—</strong>
                </div>

                <div class="file-info-card">
                    <span>Նմուշառում</span>
                    <strong id="fs">—</strong>
                </div>

                <div class="file-info-card">
                    <span>Նմուշների քանակ</span>
                    <strong id="sampleCount">—</strong>
                </div>

                <div class="file-info-card">
                    <span>Գագաթներ</span>
                    <strong id="peakCount">—</strong>
                </div>

                <div class="file-info-card">
                    <span>Գերակշռող հաճախություն</span>
                    <strong id="dominantFrequency">—</strong>
                </div>

                <div class="file-info-card">
                    <span>Ստեղծվել է</span>
                    <strong id="createdAt">—</strong>
                </div>

                <div class="file-info-card">
                    <span>Նշումներ</span>
                    <strong id="analysisNotes">—</strong>
                </div>
            </div>
        </section>

        <aside class="side-stack">
            <section class="panel">
                <div class="panel-head compact">
                    <div>
                        <h3>RR միջակայքեր</h3>
                        <p>RR աղյուսակ</p>
                    </div>
                </div>

                <div class="table-wrap small-table-wrap">
                    <table class="styled-table compact-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>RR (s)</th>
                                <th>RR (ms)</th>
                            </tr>
                        </thead>
                        <tbody id="rrTableBody"></tbody>
                    </table>
                </div>
            </section>
        </aside>
    </section>

    <section class="charts-grid">
        <div class="panel chart-panel">
            <div class="panel-head compact">
                <div>
                    <h3>Սկզբնական ազդանշան</h3>
                    <p>Ինչ ստացել ենք ֆայլից</p>
                </div>
            </div>
            <div class="chart-wrap">
                <canvas id="rawSignalChart"></canvas>
            </div>
        </div>

        <div class="panel chart-panel">
            <div class="panel-head compact">
                <div>
                    <h3>Մշակված ազդանշան</h3>
                    <p>Մշակումից հետո</p>
                </div>
            </div>
            <div class="chart-wrap">
                <canvas id="filteredSignalChart"></canvas>
            </div>
            <div class="signal-note">R-peaks-ը նշվում են կետերով</div>
        </div>

        <div class="panel chart-panel">
            <div class="panel-head compact">
                <div>
                    <h3>FFT սպեկտր</h3>
                    <p>Հաճախականային պատկեր</p>
                </div>
            </div>
            <div class="chart-wrap">
                <canvas id="fftChart"></canvas>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="assets/js/charts.js?v=401"></script>
<script>
(async function () {
    const params = new URLSearchParams(window.location.search);
    const id = params.get('id');

    function setText(elementId, value) {
        const el = document.getElementById(elementId);
        if (el) el.textContent = value ?? '—';
    }

    function hasNumericValue(value) {
        return Number.isFinite(Number(value));
    }

    function formatNumber(value, suffix = '', digits = 2) {
        const number = Number(value);
        if (!Number.isFinite(number)) return '—';
        return `${number.toFixed(digits)}${suffix}`;
    }

    function renderIntervalRows(items) {
        const tbody = document.getElementById('rrTableBody');
        if (!tbody) return;

        tbody.textContent = '';

        if (!items.length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 3;
            cell.textContent = 'Տվյալներ չկան';
            row.appendChild(cell);
            tbody.appendChild(row);
            return;
        }

        const fragment = document.createDocumentFragment();

        items.forEach((rr) => {
            const row = document.createElement('tr');

            const orderCell = document.createElement('td');
            orderCell.textContent = rr.rr_order_num ?? '—';

            const secondsCell = document.createElement('td');
            secondsCell.textContent = formatNumber(rr.rr_seconds, '', 3);

            const msCell = document.createElement('td');
            msCell.textContent = formatNumber(rr.rr_milliseconds, '', 2);

            row.appendChild(orderCell);
            row.appendChild(secondsCell);
            row.appendChild(msCell);
            fragment.appendChild(row);
        });

        tbody.appendChild(fragment);
    }

    try {
        if (!id) {
            throw new Error('Անալիզի ID-ն բացակայում է');
        }

        const response = await fetch(`api/get_analysis.php?id=${id}`);
        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Սխալ');
        }

        const a = result.analysis;

        setText('patientName', a.full_name || '—');
        setText('fileName', a.file_name || '—');
        setText('signalType', a.signal_type ? String(a.signal_type).toUpperCase() : 'ECG');
        setText('fs', hasNumericValue(a.sampling_frequency) ? `${Math.round(Number(a.sampling_frequency))} Hz` : '—');
        setText('sampleCount', hasNumericValue(a.sample_count) ? String(Math.round(Number(a.sample_count))) : '—');
        setText('peakCount', hasNumericValue(a.peak_count) ? String(Math.round(Number(a.peak_count))) : '—');
        setText('dominantFrequency', formatNumber(a.dominant_frequency, ' Hz', 4));
        setText('createdAt', a.created_at || '—');
        setText('analysisNotes', a.notes || '—');

        setText('metricHr', formatNumber(a.mean_hr, ' bpm'));
        setText('metricSdnn', formatNumber(a.sdnn, ' ms'));
        setText('metricRmssd', formatNumber(a.rmssd, ' ms'));

        const samples = result.samples || [];
        const peaks = result.peaks || [];
        const fft = result.fft || [];
        const rrIntervals = result.rr_intervals || [];

        const times = samples.map((item) => Number(item.time_value));
        const raw = samples.map((item) => Number(item.raw_value));
        const filtered = samples.map((item) => Number(item.filtered_value));

        const peakIndices = peaks
            .map((item) => Number(item.peak_index))
            .filter((index) => Number.isFinite(index) && index >= 0 && index < times.length);

        const fftFreqs = fft.map((item) => Number(item.frequency));
        const fftMags = fft.map((item) => Number(item.magnitude));

        if (typeof buildSignalChart === 'function') {
            buildSignalChart('rawSignalChart', 'filteredSignalChart', times, raw, filtered, peakIndices);
        }

        if (typeof buildFftChart === 'function') {
            buildFftChart('fftChart', fftFreqs, fftMags);
        }

        renderIntervalRows(rrIntervals);

        document.getElementById('loadingBox').classList.add('hidden-block');
        document.getElementById('detailContent').classList.remove('hidden-block');
    } catch (error) {
        const loadingBox = document.getElementById('loadingBox');
        loadingBox.textContent = error.message || 'Սխալ';
        loadingBox.classList.remove('status-loading');
        loadingBox.classList.add('status-error');
    }
})();
</script>

<?php renderFooter(); ?>