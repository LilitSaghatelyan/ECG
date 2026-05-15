let analysisRows = [];

function formatNumber(value, suffix = '', digits = 2) {
    const number = Number(value);
    if (!Number.isFinite(number)) return '—';
    return `${number.toFixed(digits)}${suffix}`;
}

function safeText(value, fallback = '—') {
    if (value === null || value === undefined || value === '') {
        return fallback;
    }
    return String(value);
}

function setSummary(rows) {
    const totalEl = document.getElementById('summaryTotal');
    const meanHrEl = document.getElementById('summaryMeanHr');
    const meanPeaksEl = document.getElementById('summaryMeanPeaks');
    const lastPatientEl = document.getElementById('summaryLastPatient');
    const statusEl = document.getElementById('tableStatus');

    if (statusEl) {
        statusEl.textContent = rows.length ? `${rows.length} արդյունք` : 'Արդյունքներ չկան';
    }

    if (totalEl) totalEl.textContent = rows.length;

    const hrValues = rows.map((row) => Number(row.mean_hr)).filter((value) => Number.isFinite(value));
    const peakValues = rows.map((row) => Number(row.peak_count)).filter((value) => Number.isFinite(value));

    if (meanHrEl) {
        meanHrEl.textContent = hrValues.length
            ? `${(hrValues.reduce((a, b) => a + b, 0) / hrValues.length).toFixed(2)} bpm`
            : '—';
    }

    if (meanPeaksEl) {
        meanPeaksEl.textContent = peakValues.length
            ? (peakValues.reduce((a, b) => a + b, 0) / peakValues.length).toFixed(2)
            : '—';
    }

    if (lastPatientEl) {
        lastPatientEl.textContent = rows[0]?.full_name || '—';
    }
}

function createCell(text) {
    const td = document.createElement('td');
    td.textContent = text;
    return td;
}

function createActionsCell(item) {
    const td = document.createElement('td');
    const actions = document.createElement('div');
    actions.className = 'row-actions';

    const openLink = document.createElement('a');
    openLink.href = `analysis_view.php?id=${item.id}`;
    openLink.className = 'btn btn-secondary btn-sm';
    openLink.textContent = 'Բացել';

    const deleteButton = document.createElement('button');
    deleteButton.type = 'button';
    deleteButton.className = 'btn btn-secondary btn-sm';
    deleteButton.textContent = 'Ջնջել';
    deleteButton.addEventListener('click', () => deleteAnalysis(item.id));

    actions.appendChild(openLink);
    actions.appendChild(deleteButton);
    td.appendChild(actions);

    return td;
}

function renderRows(rows) {
    const tbody = document.getElementById('analysisTableBody');
    if (!tbody) return;

    tbody.textContent = '';

    if (!rows.length) {
        const emptyRow = document.createElement('tr');
        const emptyCell = document.createElement('td');
        emptyCell.colSpan = 11;
        emptyCell.textContent = 'Համընկնող անալիզներ չկան';
        emptyRow.appendChild(emptyCell);
        tbody.appendChild(emptyRow);
        return;
    }

    const fragment = document.createDocumentFragment();

    rows.forEach((item) => {
        const row = document.createElement('tr');

        row.appendChild(createCell(safeText(item.id)));
        row.appendChild(createCell(safeText(item.full_name)));
        row.appendChild(createCell(safeText(item.age)));
        row.appendChild(createCell(safeText(item.gender)));
        row.appendChild(createCell(safeText(item.file_name)));
        row.appendChild(createCell(safeText(item.sampling_frequency)));
        row.appendChild(createCell(safeText(item.peak_count)));
        row.appendChild(createCell(formatNumber(item.mean_hr, ' bpm')));
        row.appendChild(createCell(formatNumber(item.sdnn, ' ms')));
        row.appendChild(createCell(safeText(item.created_at)));
        row.appendChild(createActionsCell(item));

        fragment.appendChild(row);
    });

    tbody.appendChild(fragment);
}

function sortRows(rows, sortValue) {
    const sorted = [...rows];

    switch (sortValue) {
        case 'oldest':
            sorted.sort((a, b) => Number(a.id) - Number(b.id));
            break;
        case 'hr_desc':
            sorted.sort((a, b) => Number(b.mean_hr || 0) - Number(a.mean_hr || 0));
            break;
        case 'hr_asc':
            sorted.sort((a, b) => Number(a.mean_hr || 0) - Number(b.mean_hr || 0));
            break;
        case 'peaks_desc':
            sorted.sort((a, b) => Number(b.peak_count || 0) - Number(a.peak_count || 0));
            break;
        case 'peaks_asc':
            sorted.sort((a, b) => Number(a.peak_count || 0) - Number(b.peak_count || 0));
            break;
        case 'newest':
        default:
            sorted.sort((a, b) => Number(b.id) - Number(a.id));
            break;
    }

    return sorted;
}

function applyFilters() {
    const search = (document.getElementById('searchInput')?.value || '').trim().toLowerCase();
    const sortValue = document.getElementById('sortSelect')?.value || 'newest';

    const filtered = analysisRows.filter((item) => {
        const haystack = `${item.full_name || ''} ${item.file_name || ''}`.toLowerCase();
        return !search || haystack.includes(search);
    });

    const sorted = sortRows(filtered, sortValue);
    renderRows(sorted);
    setSummary(sorted);
}

async function loadAnalyses() {
    const tbody = document.getElementById('analysisTableBody');
    if (!tbody) return;

    try {
        const response = await fetch('api/list_analyses.php');
        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Չհաջողվեց բեռնել անալիզները');
        }

        analysisRows = result.data || [];
        applyFilters();
    } catch (error) {
        tbody.textContent = '';

        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 11;
        cell.textContent = error.message || 'Սխալ';
        row.appendChild(cell);
        tbody.appendChild(row);

        const statusEl = document.getElementById('tableStatus');
        if (statusEl) statusEl.textContent = 'Սխալ';
    }
}

async function deleteAnalysis(id) {
    if (!confirm('Ջնջե՞լ այս անալիզը')) return;

    try {
        const response = await fetch('api/delete_analysis.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id }),
        });

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Ջնջումը չհաջողվեց');
        }

        if (result.warning) {
            alert(result.warning);
        }

        await loadAnalyses();
    } catch (error) {
        alert(error.message || 'Ջնջումը չհաջողվեց');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadAnalyses();
    document.getElementById('searchInput')?.addEventListener('input', applyFilters);
    document.getElementById('sortSelect')?.addEventListener('change', applyFilters);
});