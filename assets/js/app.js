const form = document.getElementById('analysisForm');
const statusBox = document.getElementById('statusBox');
const submitBtn = document.getElementById('submitBtn');
const resetBtn = document.getElementById('resetBtn');
const fileInput = document.getElementById('ecg_file');
const samplingInput = document.getElementById('sampling_frequency');
const fileBox = document.getElementById('selectedFileBox');
const fileMeta = document.getElementById('selectedFileMeta');
const clearFileBtn = document.getElementById('clearFileBtn');
const resultHintBox = document.getElementById('resultHintBox');

const ECG_EXTENSIONS = ['csv', 'txt', 'wav'];
const MAX_FILE_SIZE = 10 * 1024 * 1024;

let analysisCompleted = false;
let isSubmittingNow = false;

function setStatus(message, type = '') {
    if (!statusBox) return;

    if (!message) {
        statusBox.textContent = '';
        statusBox.className = 'status-box';
        return;
    }

    statusBox.textContent = message;
    statusBox.className = `status-box ${type}`.trim();
}

function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value ?? '—';
}

function setMetricValue(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value ?? '—';
}

function formatFileSize(size) {
    if (!Number.isFinite(size)) return '—';
    if (size < 1024) return `${size} B`;
    if (size < 1024 * 1024) return `${(size / 1024).toFixed(1)} KB`;
    return `${(size / (1024 * 1024)).toFixed(2)} MB`;
}

function getSelectedFile() {
    return fileInput?.files?.[0] || null;
}

function getSamplingFrequency() {
    const value = Number(samplingInput?.value);
    return Number.isFinite(value) && value > 0 ? Math.round(value) : null;
}

function getFileExtension(name = '') {
    return name.includes('.') ? name.split('.').pop().toLowerCase() : '';
}

function isWavFile(file) {
    return getFileExtension(file?.name || '') === 'wav';
}

function validateSelectedFile(file) {
    if (!file) return 'Ընտրիր ECG ֆայլը';

    const extension = getFileExtension(file.name);
    if (!ECG_EXTENSIONS.includes(extension)) {
        return 'Թույլատրվում են միայն CSV, TXT կամ WAV ֆայլեր';
    }

    if (file.size > MAX_FILE_SIZE) {
        return 'Ֆայլը չափազանց մեծ է։ Առավելագույնը 10 ՄԲ է';
    }

    return '';
}

function validateSamplingFrequency() {
    const file = getSelectedFile();

    if (isWavFile(file)) {
        return '';
    }

    const fs = getSamplingFrequency();

    if (!fs) {
        return 'Ընտրիր sampling frequency-ը';
    }

    if (fs < 1 || fs > 10000) {
        return 'Sampling frequency-ը պետք է լինի 1-ից 10000 միջակայքում';
    }

    return '';
}

function setSubmitting(isSubmitting) {
    isSubmittingNow = isSubmitting;

    if (!submitBtn) return;

    submitBtn.disabled = isSubmitting || analysisCompleted;
    submitBtn.textContent = isSubmitting
        ? 'Վերլուծվում է...'
        : analysisCompleted
            ? 'Արդեն վերլուծված է'
            : 'Վերլուծել';

    setText('infoState', isSubmitting ? 'Մշակվում է' : analysisCompleted ? 'Պահպանված է' : 'Պատրաստ է');

    if (clearFileBtn) {
        clearFileBtn.disabled = isSubmitting;
    }
}

function lockAfterSuccess() {
    analysisCompleted = true;

    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Արդեն վերլուծված է';
    }

    setText('infoState', 'Պահպանված է');
}

function unlockForNewAnalysis() {
    analysisCompleted = false;
    isSubmittingNow = false;

    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Վերլուծել';
    }

    setText('infoState', 'Պատրաստ է');
}

function resetMetrics() {
    ['peakCount', 'meanHr', 'sdnn', 'rmssd', 'durationMetric', 'dominantFreqMetric'].forEach((id) => {
        setMetricValue(id, '—');
    });
}

function updateSamplingInfo() {
    const file = getSelectedFile();

    if (isWavFile(file)) {
        setText('infoFs', 'WAV-ից');
        return;
    }

    const fs = getSamplingFrequency();
    setText('infoFs', fs ? `${fs} Hz` : '—');
}

function updateSelectedFile() {
    const file = getSelectedFile();

    if (!file) {
        if (fileBox) {
            fileBox.textContent = 'Ֆայլ ընտրված չէ';
            fileBox.classList.add('file-pill-empty');
        }

        if (fileMeta) {
            fileMeta.textContent = 'CSV / TXT / WAV, մինչև 10 ՄԲ';
        }

        if (samplingInput) {
            samplingInput.disabled = false;
        }

        setText('infoFileName', '—');
        setText('infoFileSize', '—');
        updateSamplingInfo();
        return;
    }

    const extension = getFileExtension(file.name).toUpperCase();

    if (fileBox) {
        fileBox.textContent = file.name;
        fileBox.classList.remove('file-pill-empty');
    }

    if (fileMeta) {
        if (extension === 'WAV') {
            fileMeta.textContent = `${formatFileSize(file.size)} • WAV ECG • Hz-ը կկարդացվի ֆայլից`;
        } else {
            fileMeta.textContent = `${formatFileSize(file.size)} • ${extension} ECG`;
        }
    }

    if (samplingInput) {
        samplingInput.disabled = extension === 'WAV';
    }

    setText('infoFileName', file.name);
    setText('infoFileSize', formatFileSize(file.size));
    updateSamplingInfo();
}

function formatNumber(value, digits = 2) {
    const number = Number(value);
    if (!Number.isFinite(number)) return '—';
    return number.toFixed(digits);
}

function applyMetrics(metrics = {}) {
    setMetricValue('peakCount', Number.isFinite(Number(metrics.peak_count)) ? `${Math.round(Number(metrics.peak_count))}` : '—');
    setMetricValue('meanHr', Number.isFinite(Number(metrics.mean_hr)) ? `${formatNumber(metrics.mean_hr)} bpm` : '—');
    setMetricValue('sdnn', Number.isFinite(Number(metrics.sdnn)) ? `${formatNumber(metrics.sdnn)} ms` : '—');
    setMetricValue('rmssd', Number.isFinite(Number(metrics.rmssd)) ? `${formatNumber(metrics.rmssd)} ms` : '—');
    setMetricValue('durationMetric', Number.isFinite(Number(metrics.duration_seconds)) ? `${formatNumber(metrics.duration_seconds)} s` : '—');
    setMetricValue('dominantFreqMetric', Number.isFinite(Number(metrics.dominant_frequency)) ? `${formatNumber(metrics.dominant_frequency)} Hz` : '—');

    if (Number.isFinite(Number(metrics.sampling_frequency))) {
        setText('infoFs', `${Math.round(Number(metrics.sampling_frequency))} Hz`);
    }
}

function hideResultHint() {
    if (!resultHintBox) return;
    resultHintBox.innerHTML = '';
    resultHintBox.classList.add('hidden-block');
}

function renderResultHint(metrics = {}) {
    if (!resultHintBox) return;

    const hr = Number(metrics.mean_hr);
    const sdnn = Number(metrics.sdnn);
    const rmssd = Number(metrics.rmssd);
    const sourceType = metrics.source_type === 'wav' ? 'WAV ֆայլից' : 'CSV/TXT ֆայլից';

    const hrText = !Number.isFinite(hr)
        ? 'Heart Rate-ի տվյալ չկա։'
        : hr < 60
            ? `Heart Rate-ը ${hr.toFixed(2)} bpm է, այսինքն դիտվում է որպես ցածր։`
            : hr > 100
                ? `Heart Rate-ը ${hr.toFixed(2)} bpm է, այսինքն դիտվում է որպես բարձր։`
                : `Heart Rate-ը ${hr.toFixed(2)} bpm է և մոտ է նորմալ միջակայքին։`;

    const variabilityText = (!Number.isFinite(sdnn) && !Number.isFinite(rmssd))
        ? 'HRV ցուցիչների մասին բավարար տվյալ չկա։'
        : `SDNN-ը ${Number.isFinite(sdnn) ? sdnn.toFixed(2) + ' ms' : '—'}, RMSSD-ը ${Number.isFinite(rmssd) ? rmssd.toFixed(2) + ' ms' : '—'} է։`;

    resultHintBox.innerHTML = `
        <div class="result-hint-title">Արագ բացատրություն</div>
        <p>${sourceType} վերցված հում ազդանշանը մշակվել է՝ միջին շեղումը հեռացվել է, բազային տատանումը նվազեցվել է և ազդանշանը հարթեցվել է։</p>
        <p>${hrText}</p>
        <p>${variabilityText}</p>
    `;
    resultHintBox.classList.remove('hidden-block');
}

function resetCharts() {
    if (typeof destroyAllCharts === 'function') {
        destroyAllCharts();
    }
}

function hideDetailsLink() {
    const detailsWrap = document.getElementById('detailsLinkWrap');
    if (detailsWrap) detailsWrap.style.display = 'none';
}

function revealDetailsLink(id) {
    const detailsLink = document.getElementById('detailsLink');
    const detailsWrap = document.getElementById('detailsLinkWrap');

    if (detailsLink && detailsWrap && id) {
        detailsLink.href = `analysis_view.php?id=${id}`;
        detailsWrap.style.display = 'block';
    }
}

function clearSelectedFile() {
    if (!fileInput) return;

    fileInput.value = '';
    updateSelectedFile();
    hideResultHint();
    resetMetrics();
    resetCharts();
    hideDetailsLink();
    setStatus('');
    unlockForNewAnalysis();
}

function assignDroppedFile(file) {
    if (!fileInput || !window.DataTransfer) return;

    const dataTransfer = new DataTransfer();
    dataTransfer.items.add(file);
    fileInput.files = dataTransfer.files;
    updateSelectedFile();
}

async function parseResponse(response) {
    const contentType = response.headers.get('content-type') || '';

    if (contentType.includes('application/json')) {
        return response.json();
    }

    const text = await response.text();
    throw new Error(text || 'Սերվերից սխալ պատասխան եկավ');
}

function scrollToResults() {
    document.querySelector('.charts-grid')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

fileInput?.addEventListener('change', () => {
    unlockForNewAnalysis();
    hideResultHint();
    resetMetrics();
    resetCharts();
    hideDetailsLink();
    updateSelectedFile();

    const error = validateSelectedFile(getSelectedFile());
    if (error) {
        setStatus(error, 'status-error');
        setText('infoState', 'Սխալ');
        return;
    }

    setStatus('');
    setText('infoState', 'Պատրաստ է');
});

samplingInput?.addEventListener('change', () => {
    if (isSubmittingNow) return;

    unlockForNewAnalysis();
    updateSamplingInfo();

    const error = validateSamplingFrequency();
    if (error) {
        setStatus(error, 'status-error');
        return;
    }

    const fileError = validateSelectedFile(getSelectedFile());
    if (!fileError) {
        setStatus('');
    }
});

clearFileBtn?.addEventListener('click', clearSelectedFile);

resetBtn?.addEventListener('click', () => {
    setTimeout(() => {
        if (fileInput) {
            fileInput.value = '';
        }

        updateSelectedFile();
        updateSamplingInfo();
        setStatus('');
        resetMetrics();
        resetCharts();
        hideDetailsLink();
        hideResultHint();
        unlockForNewAnalysis();
        setText('infoState', 'Պատրաստ է');
    }, 0);
});

const uploadShell = document.querySelector('.upload-shell');

['dragenter', 'dragover'].forEach((eventName) => {
    uploadShell?.addEventListener(eventName, (event) => {
        event.preventDefault();
        uploadShell.classList.add('is-dragover');
    });
});

['dragleave', 'dragend', 'drop'].forEach((eventName) => {
    uploadShell?.addEventListener(eventName, (event) => {
        event.preventDefault();
        uploadShell.classList.remove('is-dragover');
    });
});

uploadShell?.addEventListener('drop', (event) => {
    const file = event.dataTransfer?.files?.[0];
    if (!file) return;

    unlockForNewAnalysis();
    hideResultHint();
    resetMetrics();
    resetCharts();
    hideDetailsLink();

    const error = validateSelectedFile(file);
    if (error) {
        setStatus(error, 'status-error');
        setText('infoState', 'Սխալ');
        return;
    }

    assignDroppedFile(file);
    setStatus('Ֆայլը հաջողությամբ ընտրվեց։ Կարող ես սկսել վերլուծությունը։', 'status-success');
    setText('infoState', 'Պատրաստ է');
});

updateSelectedFile();
updateSamplingInfo();

form?.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (isSubmittingNow) {
        return;
    }

    if (analysisCompleted) {
        setStatus('Այս ֆայլը արդեն վերլուծվել է։ Նորից վերլուծելու համար սեղմիր «Մաքրել» կամ ընտրիր նոր ֆայլ։', 'status-error');
        return;
    }

    const file = getSelectedFile();
    const fileError = validateSelectedFile(file);
    const fsError = validateSamplingFrequency();

    if (fileError) {
        setStatus(fileError, 'status-error');
        setText('infoState', 'Սխալ');
        return;
    }

    if (fsError) {
        setStatus(fsError, 'status-error');
        setText('infoState', 'Սխալ');
        return;
    }

    try {
        setSubmitting(true);
        hideDetailsLink();
        hideResultHint();
        setStatus('Ֆայլը բեռնվում, մաքրվում և վերլուծվում է...', 'status-loading');

        const formData = new FormData(form);

        if (!isWavFile(file)) {
            formData.set('sampling_frequency', String(getSamplingFrequency()));
        }

        const response = await fetch('api/upload_analysis.php', {
            method: 'POST',
            body: formData,
        });

        const result = await parseResponse(response);

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Սխալ');
        }

        applyMetrics(result.metrics || {});

        if (typeof buildSignalChart === 'function') {
            buildSignalChart(
                'rawSignalChart',
                'filteredSignalChart',
                result.chart_data?.times || [],
                result.chart_data?.raw || [],
                result.chart_data?.filtered || [],
                result.chart_data?.peaks || []
            );
        }

        if (typeof buildFftChart === 'function') {
            buildFftChart(
                'fftChart',
                result.chart_data?.fft_freqs || [],
                result.chart_data?.fft_mags || []
            );
        }

        renderResultHint(result.metrics || {});
        setStatus('Անալիզը հաջողությամբ պահպանվեց։ Նորից վերլուծելու համար սեղմիր «Մաքրել»։', 'status-success');
        revealDetailsLink(result.analysis_id);
        scrollToResults();
        lockAfterSuccess();
    } catch (error) {
        analysisCompleted = false;
        hideResultHint();
        setStatus(error.message || 'Սխալ', 'status-error');
        setText('infoState', 'Սխալ');
    } finally {
        isSubmittingNow = false;

        if (!analysisCompleted && submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Վերլուծել';
        }

        if (clearFileBtn) {
            clearFileBtn.disabled = false;
        }
    }
});

const infoModal = document.getElementById('infoModal');
const infoModalTitle = document.getElementById('infoModalTitle');
const infoModalText = document.getElementById('infoModalText');
const infoModalClose = document.getElementById('infoModalClose');

function openInfoModal(title, text) {
    if (!infoModal || !infoModalTitle || !infoModalText) return;
    infoModalTitle.textContent = title;
    infoModalText.textContent = text;
    infoModal.classList.add('is-open');
    document.body.style.overflow = 'hidden';
}

function closeInfoModal() {
    if (!infoModal) return;
    infoModal.classList.remove('is-open');
    document.body.style.overflow = '';
}

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('.hero-info-trigger, .info-trigger');
    if (!trigger) return;
    openInfoModal(trigger.dataset.title || '', trigger.dataset.text || '');
});

infoModalClose?.addEventListener('click', closeInfoModal);

infoModal?.addEventListener('click', (event) => {
    if (event.target.classList.contains('info-modal-backdrop') || event.target === infoModal) {
        closeInfoModal();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeInfoModal();
    }
});