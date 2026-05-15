let rawChartInstance = null;
let filteredChartInstance = null;
let fftChartInstance = null;
let combinedChartInstance = null;

function destroyChartInstance(instance) {
    if (instance && typeof instance.destroy === 'function') {
        instance.destroy();
    }
}

function destroyAllCharts() {
    destroyChartInstance(rawChartInstance);
    destroyChartInstance(filteredChartInstance);
    destroyChartInstance(fftChartInstance);
    destroyChartInstance(combinedChartInstance);

    rawChartInstance = null;
    filteredChartInstance = null;
    fftChartInstance = null;
    combinedChartInstance = null;
}

function buildLinePoints(xValues, yValues) {
    const length = Math.min(xValues.length, yValues.length);
    const points = [];

    for (let i = 0; i < length; i += 1) {
        const x = Number(xValues[i]);
        const y = Number(yValues[i]);

        if (!Number.isFinite(x) || !Number.isFinite(y)) {
            continue;
        }

        points.push({ x, y });
    }

    return points;
}

function buildPeakPoints(times, signal, peakIndices) {
    return (peakIndices || [])
        .filter((index) => Number.isFinite(Number(index)) && index >= 0 && index < times.length)
        .map((index) => ({
            x: Number(times[index]),
            y: Number(signal[index]),
        }))
        .filter((point) => Number.isFinite(point.x) && Number.isFinite(point.y));
}

function createBaseOptions() {
    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: false,
        parsing: false,
        interaction: {
            mode: 'nearest',
            intersect: false,
        },
        elements: {
            point: {
                radius: 0,
            },
            line: {
                borderWidth: 2,
                tension: 0.18,
            },
        },
        scales: {
            x: {
                type: 'linear',
                title: {
                    display: true,
                    text: 'Time (s)',
                },
                ticks: {
                    maxTicksLimit: 8,
                },
            },
            y: {
                title: {
                    display: true,
                    text: 'Amplitude',
                },
                ticks: {
                    maxTicksLimit: 6,
                },
            },
        },
        plugins: {
            legend: {
                display: true,
            },
        },
    };
}

function buildSignalChart(...args) {
    if (typeof args[1] === 'string') {
        const [rawCanvasId, filteredCanvasId, times, rawValues, filteredValues, peakIndices = []] = args;

        const rawCanvas = document.getElementById(rawCanvasId);
        const filteredCanvas = document.getElementById(filteredCanvasId);

        if (!rawCanvas || !filteredCanvas) return;

        destroyChartInstance(rawChartInstance);
        destroyChartInstance(filteredChartInstance);

        rawChartInstance = new Chart(rawCanvas.getContext('2d'), {
            type: 'line',
            data: {
                datasets: [
                    {
                        label: 'Raw signal',
                        data: buildLinePoints(times, rawValues),
                    },
                ],
            },
            options: createBaseOptions(),
        });

        const peakPoints = buildPeakPoints(times, filteredValues, peakIndices);
        const filteredOptions = createBaseOptions();
        filteredOptions.plugins.legend.display = true;

        filteredChartInstance = new Chart(filteredCanvas.getContext('2d'), {
            type: 'line',
            data: {
                datasets: [
                    {
                        label: 'Processed signal',
                        data: buildLinePoints(times, filteredValues),
                    },
                    {
                        type: 'scatter',
                        label: 'Peaks',
                        data: peakPoints,
                        pointRadius: 4,
                        pointHoverRadius: 5,
                        showLine: false,
                    },
                ],
            },
            options: filteredOptions,
        });

        return;
    }

    const [combinedCanvasId, times, rawValues, filteredValues, peakIndices = []] = args;
    const combinedCanvas = document.getElementById(combinedCanvasId);
    if (!combinedCanvas) return;

    destroyChartInstance(combinedChartInstance);

    const peakPoints = buildPeakPoints(times, filteredValues, peakIndices);

    combinedChartInstance = new Chart(combinedCanvas.getContext('2d'), {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'Raw signal',
                    data: buildLinePoints(times, rawValues),
                },
                {
                    label: 'Processed signal',
                    data: buildLinePoints(times, filteredValues),
                },
                {
                    type: 'scatter',
                    label: 'Peaks',
                    data: peakPoints,
                    pointRadius: 4,
                    pointHoverRadius: 5,
                    showLine: false,
                },
            ],
        },
        options: createBaseOptions(),
    });
}

function buildFftChart(canvasId, frequencies, magnitudes) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    destroyChartInstance(fftChartInstance);

    const options = createBaseOptions();
    options.scales.x.title.text = 'Frequency (Hz)';
    options.scales.y.title.text = 'Magnitude';

    fftChartInstance = new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'FFT magnitude',
                    data: buildLinePoints(frequencies, magnitudes),
                },
            ],
        },
        options,
    });
}