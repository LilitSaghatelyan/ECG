<?php
require_once __DIR__ . '/includes/layout.php';
renderHeader('Analyses', 'analyses', 'page-analyses');
?>

<section class="hero hero-small">
    <div class="hero-main">
        <span class="hero-kicker">ԱՆԱԼԻԶՆԵՐ</span>

        <div class="hero-title-row">
            <div class="hero-heart-badge" aria-hidden="true">
                <svg class="hero-heart-svg" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="heartGradAnalyses" x1="0" x2="1" y1="0" y2="1">
                            <stop offset="0%" stop-color="#ff8fb7"/>
                            <stop offset="100%" stop-color="#ff4d6d"/>
                        </linearGradient>
                    </defs>
                    <path d="M32 56c-1.2 0-2.3-.4-3.2-1.2C18.4 45.5 12 39.8 8.8 33.6 5.5 27.3 5.8 20 10.4 15.6c5.1-4.9 13.3-4.6 18 1l3.6 4 3.6-4c4.7-5.6 12.9-5.9 18-1 4.6 4.4 4.9 11.7 1.6 18-3.2 6.2-9.6 11.9-20 21.2-.9.8-2 1.2-3.2 1.2z" fill="url(#heartGradAnalyses)"/>
                    <path d="M22 19.5c-2.4 0-4.7.9-6.4 2.6-3 2.9-3.1 7.8-.4 12.6" fill="none" stroke="rgba(255,255,255,.72)" stroke-width="4" stroke-linecap="round"/>
                </svg>
            </div>

            <h2>Վերլուծությունների պատմություն</h2>
        </div>

        <p class="hero-subtext">Այստեղ երևում են բոլոր պահպանված ECG անալիզները։</p>
    </div>

    <div class="hero-actions">
        <a href="index.php" class="btn btn-primary">Նոր անալիզ</a>
    </div>
</section>

<section class="summary-grid summary-grid-4">
    <div class="summary-box">
        <span>Ընդհանուր</span>
        <strong id="summaryTotal">—</strong>
    </div>
    <div class="summary-box">
        <span>Միջին HR</span>
        <strong id="summaryMeanHr">—</strong>
    </div>
    <div class="summary-box">
        <span>Միջին Peaks</span>
        <strong id="summaryMeanPeaks">—</strong>
    </div>
    <div class="summary-box">
        <span>Վերջին պացիենտ</span>
        <strong id="summaryLastPatient">—</strong>
    </div>
</section>

<section class="panel table-panel">
    <div class="panel-head table-head">
        <div>
            <h3>Անալիզների ցանկ</h3>
            <p id="tableStatus">Բեռնվում է...</p>
        </div>

        <div class="toolbar">
            <input type="search" id="searchInput" placeholder="Որոնել ըստ պացիենտի կամ ֆայլի">
            <select id="sortSelect">
                <option value="newest">Նորերը վերևում</option>
                <option value="oldest">Հները վերևում</option>
                <option value="hr_desc">HR ↓</option>
                <option value="hr_asc">HR ↑</option>
                <option value="peaks_desc">Peaks ↓</option>
                <option value="peaks_asc">Peaks ↑</option>
            </select>
        </div>
    </div>

    <div class="table-wrap">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Բուժառու</th>
                    <th>Տարիք</th>
                    <th>Սեռ</th>
                    <th>Ֆայլ</th>
                    <th>Fs</th>
                    <th>Peaks</th>
                    <th>Heart Rate</th>
                    <th>SDNN</th>
                    <th>Ամսաթիվ</th>
                    <th>Գործողություն</th>
                </tr>
            </thead>
            <tbody id="analysisTableBody">
                <tr>
                    <td colspan="11">Բեռնվում է...</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<script src="assets/js/analysis.js?v=40"></script>
<?php renderFooter(); ?>