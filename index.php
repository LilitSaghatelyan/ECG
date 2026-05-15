<?php
require_once __DIR__ . '/includes/layout.php';
renderHeader('ECG Dashboard', 'index', 'page-home');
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

<section class="hero">
    <div class="hero-main">
        <span class="hero-kicker">ECG ANALYZER</span>

        <div class="hero-title-row">
            <div class="hero-heart-badge" aria-hidden="true">
                <svg class="hero-heart-svg" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="heartGradIndex" x1="0" x2="1" y1="0" y2="1">
                            <stop offset="0%" stop-color="#ff8fb7"/>
                            <stop offset="100%" stop-color="#ff4d6d"/>
                        </linearGradient>
                    </defs>
                    <path d="M32 56c-1.2 0-2.3-.4-3.2-1.2C18.4 45.5 12 39.8 8.8 33.6 5.5 27.3 5.8 20 10.4 15.6c5.1-4.9 13.3-4.6 18 1l3.6 4 3.6-4c4.7-5.6 12.9-5.9 18-1 4.6 4.4 4.9 11.7 1.6 18-3.2 6.2-9.6 11.9-20 21.2-.9.8-2 1.2-3.2 1.2z" fill="url(#heartGradIndex)"/>
                    <path d="M22 19.5c-2.4 0-4.7.9-6.4 2.6-3 2.9-3.1 7.8-.4 12.6" fill="none" stroke="rgba(255,255,255,.72)" stroke-width="4" stroke-linecap="round"/>
                </svg>
            </div>

            <h2>ECG տվյալների վերլուծության հարթակ</h2>
        </div>

        <div class="hero-actions">
            <a href="#analysisForm" class="btn btn-primary">Նոր անալիզ</a>
            <a href="analyses.php" class="btn btn-secondary">Բացել պատմությունը</a>
        </div>
    </div>
</section>

<section class="insight-section">
    <div class="section-header">
        <h3>Ի՞նչ է ցույց տալիս համակարգը</h3>
    </div>

    <div class="insight-grid">
        <button
            type="button"
            class="insight-card hero-info-trigger"
            data-title="R-peaks"
            data-text="R-peaks-ը ECG ազդանշանի այն բարձր կետերն են, որոնք հիմնականում համապատասխանում են սրտի մեկ զարկին։ Դրանց միջոցով հաշվվում են զարկերի միջև եղած ժամանակները։"
        >
            <span>Հայտնաբերում</span>
            <strong>R-peaks</strong>
            <small>Գագաթների ավտոմատ գտնում</small>
        </button>

        <button
            type="button"
            class="insight-card hero-info-trigger"
            data-title="Խախտված ազդանշանի մշակում"
            data-text="Համակարգը սկզբում վերցնում է հում կամ աղմկոտ ECG ազդանշանը, հետո հեռացնում է միջին շեղումը, նվազեցնում է բազային տատանումը և հարթեցնում է գրաֆիկը, որպեսզի R-peaks-ը ավելի հստակ գտնվի։"
        >
            <span>Մաքրում</span>
            <strong>Raw → Filtered</strong>
            <small>Աղմուկի նվազեցում և հարթեցում</small>
        </button>

        <button
            type="button"
            class="insight-card hero-info-trigger"
            data-title="CSV / TXT / WAV"
            data-text="Համակարգը կարող է կարդալ ECG տվյալներ CSV կամ TXT ֆայլից, ինչպես նաև PCM WAV ֆայլից։ WAV-ի դեպքում նմուշառման հաճախությունը վերցվում է հենց WAV ֆայլի header-ից։"
        >
            <span>Ֆայլեր</span>
            <strong>CSV / TXT / WAV</strong>
            <small>ECG ազդանշանի տարբեր ներկայացումներ</small>
        </button>
    </div>
</section>

<section class="dashboard-grid">
    <section class="panel panel-form">
        <div class="panel-head">
            <div>
                <h3>Նոր անալիզ</h3>
                <p>Բեռնի՛ր ECG ֆայլը և ստացի՛ր հում ու մաքրված ազդանշանի համեմատությունը</p>
            </div>
        </div>

        <form id="analysisForm" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="field">
                    <label for="full_name">Անուն, ազգանուն</label>
                    <input type="text" id="full_name" name="full_name" placeholder="Anna Harutyunyan" required>
                </div>

                <div class="field">
                    <label for="age">Տարիք</label>
                    <input type="number" id="age" name="age" min="1" max="120" step="1" placeholder="35">
                </div>

                <div class="field">
                    <label for="gender">Սեռ</label>
                    <select id="gender" name="gender">
                        <option value="">Ընտրել</option>
                        <option value="Իգական">Իգական</option>
                        <option value="Արական">Արական</option>
                    </select>
                </div>

                <div class="field">
                    <div class="label-with-help">
                        <label for="sampling_frequency">Sampling Frequency (Hz)</label>
                        <button
                            type="button"
                            class="info-trigger info-trigger-inline"
                            data-title="Sampling Frequency"
                            data-text="CSV/TXT ֆայլերի դեպքում ընտրում ենք, թե մեկ վայրկյանում քանի արժեք է վերցվել ազդանշանից։ WAV ֆայլերի դեպքում համակարգը հաճախությունը կարդում է հենց WAV ֆայլից։"
                        >i</button>
                    </div>

                    <select id="sampling_frequency" name="sampling_frequency" required>
                        <option value="125">125 Hz</option>
                        <option value="200">200 Hz</option>
                        <option value="250" selected>250 Hz</option>
                        <option value="360">360 Hz</option>
                        <option value="500">500 Hz</option>
                        <option value="1000">1000 Hz</option>
                    </select>
                </div>

                <div class="field field-full">
                    <div class="label-with-help">
                        <label for="ecg_file">ECG ֆայլ</label>
                        <button
                            type="button"
                            class="info-trigger info-trigger-inline"
                            data-title="ECG ֆայլ"
                            data-text="Կարող ես վերբեռնել CSV, TXT կամ WAV ֆայլ։ CSV/TXT-ում կարդացվում են թվային արժեքները, իսկ WAV-ում՝ ձայնային ֆայլի նմուշները։ Երկու դեպքում էլ ազդանշանը մաքրվում և վերլուծվում է։"
                        >i</button>
                    </div>

                    <div class="upload-shell">
                        <input
                            type="file"
                            id="ecg_file"
                            name="ecg_file"
                            accept=".csv,.txt,.wav"
                            required
                            class="file-input-hidden"
                        >

                        <label for="ecg_file" class="upload-trigger">
                            <div class="upload-trigger-icon">↑</div>
                            <div class="upload-trigger-text">
                                <strong>Ընտրել ֆայլը</strong>
                                <small>CSV, TXT կամ WAV ձևաչափ</small>
                            </div>
                        </label>

                        <div class="upload-meta">
                            <div id="selectedFileBox" class="file-pill file-pill-empty">Ֆայլ ընտրված չէ</div>
                            <div id="selectedFileMeta" class="hint-text">CSV / TXT / WAV, մինչև 10 ՄԲ</div>
                        </div>
                    </div>

                    <div class="upload-actions-inline">
                        <button type="button" id="clearFileBtn" class="btn btn-secondary btn-sm">Հեռացնել ֆայլը</button>
                    </div>
                </div>

                <div class="field field-full">
                    <label for="notes">Նշումներ</label>
                    <textarea id="notes" name="notes" placeholder="Լրացուցիչ նշումներ"></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" id="submitBtn" class="btn btn-primary">Վերլուծել</button>
                <button type="reset" id="resetBtn" class="btn btn-secondary">Մաքրել</button>
            </div>
        </form>

        <div id="statusBox" class="status-box"></div>
        <div id="resultHintBox" class="result-hint-box hidden-block"></div>

        <div id="detailsLinkWrap" class="details-link-wrap">
            <a id="detailsLink" href="#" class="btn btn-secondary">Բացել մանրամասները</a>
        </div>
    </section>

    <aside class="side-stack">
        <section class="panel">
            <div class="panel-head compact">
                <div>
                    <h3>Կենդանի ցուցիչներ</h3>
                    <p>Թարմացվում են վերլուծությունից հետո</p>
                </div>
            </div>

            <div class="metric-grid">
                <div class="metric-card">
                    <div class="metric-label-row">
                        <span>R-peaks</span>
                        <button
                            type="button"
                            class="info-trigger info-trigger-mini"
                            data-title="R-peaks"
                            data-text="R-peaks-ը ECG ազդանշանի հիմնական գագաթներն են։ Դրանց քանակով համակարգը հասկանում է սրտի զարկերի պահերը։"
                        >i</button>
                    </div>
                    <strong id="peakCount">—</strong>
                </div>

                <div class="metric-card">
                    <div class="metric-label-row">
                        <span>Heart Rate</span>
                        <button
                            type="button"
                            class="info-trigger info-trigger-mini"
                            data-title="Heart Rate"
                            data-text="Heart Rate-ը սրտի միջին զարկերի քանակն է մեկ րոպեում։ Օրինակ՝ 72 bpm նշանակում է մոտ 72 զարկ մեկ րոպեում։"
                        >i</button>
                    </div>
                    <strong id="meanHr">—</strong>
                </div>

                <div class="metric-card">
                    <div class="metric-label-row">
                        <span>SDNN</span>
                        <button
                            type="button"
                            class="info-trigger info-trigger-mini"
                            data-title="SDNN"
                            data-text="SDNN-ը ցույց է տալիս RR միջակայքերի ընդհանուր տատանումը։ Պարզ ասած՝ որքան տարբեր են սրտի զարկերի միջև ընկած ժամանակները ամբողջ գրանցման ընթացքում։"
                        >i</button>
                    </div>
                    <strong id="sdnn">—</strong>
                </div>

                <div class="metric-card">
                    <div class="metric-label-row">
                        <span>RMSSD</span>
                        <button
                            type="button"
                            class="info-trigger info-trigger-mini"
                            data-title="RMSSD"
                            data-text="RMSSD-ը ցույց է տալիս իրար հաջորդող սրտի զարկերի միջակայքերի տարբերությունը։ Այն օգտագործվում է սրտի ռիթմի փոփոխականության գնահատման համար։"
                        >i</button>
                    </div>
                    <strong id="rmssd">—</strong>
                </div>

                <div class="metric-card">
                    <div class="metric-label-row">
                        <span>Տևողություն</span>
                        <button
                            type="button"
                            class="info-trigger info-trigger-mini"
                            data-title="Ազդանշանի տևողություն"
                            data-text="Տևողությունը ցույց է տալիս, թե քանի վայրկյանանոց ECG ազդանշան է վերլուծվել տվյալ ֆայլից։"
                        >i</button>
                    </div>
                    <strong id="durationMetric">—</strong>
                </div>

                <div class="metric-card">
                    <div class="metric-label-row">
                        <span>Գերակշռող հաճախություն</span>
                        <button
                            type="button"
                            class="info-trigger info-trigger-mini"
                            data-title="Գերակշռող հաճախություն"
                            data-text="Գերակշռող հաճախությունը FFT վերլուծության մեջ ամենաուժեղ արտահայտված հաճախականությունն է։"
                        >i</button>
                    </div>
                    <strong id="dominantFreqMetric">—</strong>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head compact">
                <div>
                    <h3>Ֆայլի տվյալներ</h3>
                    <p>Արագ դիտում</p>
                </div>
            </div>

            <div class="file-info-grid">
                <div class="file-info-card">
                    <span>Ֆայլ</span>
                    <strong id="infoFileName">—</strong>
                </div>

                <div class="file-info-card">
                    <span>Չափ</span>
                    <strong id="infoFileSize">—</strong>
                </div>

                <div class="file-info-card">
                    <div class="metric-label-row">
                        <span>Նմուշառում</span>
                        <button
                            type="button"
                            class="info-trigger info-trigger-mini"
                            data-title="Նմուշառում"
                            data-text="Նմուշառումը ցույց է տալիս, թե մեկ վայրկյանում քանի թվային արժեք է վերցվել ազդանշանից։ WAV-ի դեպքում այս արժեքը ավտոմատ կարդացվում է ֆայլից։"
                        >i</button>
                    </div>
                    <strong id="infoFs">250 Hz</strong>
                </div>

                <div class="file-info-card">
                    <span>Վիճակ</span>
                    <strong id="infoState">Պատրաստ է</strong>
                </div>
            </div>
        </section>
    </aside>
</section>

<section class="charts-grid">
    <div class="panel chart-panel">
        <div class="panel-head compact">
            <div>
                <div class="panel-title-with-info">
                    <h3>Սկզբնական / խախտված ազդանշան</h3>
                    <button
                        type="button"
                        class="info-trigger info-trigger-inline"
                        data-title="Սկզբնական ազդանշան"
                        data-text="Սա ֆայլից կարդացված հում ազդանշանն է։ Եթե ֆայլը խախտված կամ աղմկոտ է, աղմուկը հիմնականում երևում է հենց այս գրաֆիկում։"
                    >i</button>
                </div>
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
                <div class="panel-title-with-info">
                    <h3>Մշակված / մաքրված ազդանշան</h3>
                    <button
                        type="button"
                        class="info-trigger info-trigger-inline"
                        data-title="Մշակված ազդանշան"
                        data-text="Այստեղ ազդանշանը մաքրված է՝ հանվում է միջին շեղումը, նվազեցվում է բազային տատանումը և կիրառվում է հարթեցում։ Այս գրաֆիկի վրա R-peaks-ը ավելի հստակ է երևում։"
                    >i</button>
                </div>
                <p>Մաքրումից և հարթեցումից հետո</p>
            </div>
        </div>
        <div class="chart-wrap">
            <canvas id="filteredSignalChart"></canvas>
        </div>
        <div class="signal-note">
            R-peaks-ը նշվում են կետերով
            <button
                type="button"
                class="info-trigger info-trigger-mini"
                data-title="R-peaks գրաֆիկում"
                data-text="Կետերը ցույց են տալիս այն պահերը, որտեղ համակարգը հայտնաբերել է ECG-ի հիմնական գագաթները։"
            >i</button>
        </div>
    </div>

    <div class="panel chart-panel">
        <div class="panel-head compact">
            <div>
                <div class="panel-title-with-info">
                    <h3>FFT սպեկտր</h3>
                    <button
                        type="button"
                        class="info-trigger info-trigger-inline"
                        data-title="FFT սպեկտր"
                        data-text="FFT սպեկտրը ցույց է տալիս ազդանշանի հաճախականային կազմը։ Այն օգնում է հասկանալ՝ ազդանշանի մեջ որ հաճախականություններն են ավելի ուժեղ։"
                    >i</button>
                </div>
                <p>Հաճախականային պատկեր</p>
            </div>
        </div>
        <div class="chart-wrap">
            <canvas id="fftChart"></canvas>
        </div>
    </div>
</section>

<div id="infoModal" class="info-modal">
    <div class="info-modal-backdrop"></div>
    <div class="info-modal-card">
        <button type="button" class="info-modal-close" id="infoModalClose">×</button>
        <div class="info-modal-content">
            <div class="info-modal-chip">Բացատրություն</div>
            <h3 id="infoModalTitle">Վերնագիր</h3>
            <p id="infoModalText">Տեքստ</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="assets/js/charts.js?v=402"></script>
<script src="assets/js/app.js?v=402"></script>
<?php renderFooter(); ?>