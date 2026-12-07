// Point d'entrée JS de l'interface utilisateur (compilé par Vite).
// Chaque composant expose une fonction init*() ; on les branche ici.
import { initBackdrop } from './ui/animation/backdrop.js';
import { initScrollProgress } from './ui/animation/scroll-progress.js';
import { initMagnetic } from './ui/microinteraction/magnetic.js';
import { initCursor } from './ui/microinteraction/cursor.js';
import { initTopbar } from './components/navigation/topbar.js';
import { initClock } from './components/navigation/clock.js';
import { initUserMenu } from './components/navigation/user-menu.js';
import { initOdometers } from './ui/animation/odometer.js';
import { initDonuts } from './components/chart/donut.js';
import { initSummaryBand } from './components/card/summary-band.js';
import { initReveal } from './ui/animation/reveal.js';
import { initCountUp } from './ui/animation/count-up.js';
import { initRipple } from './ui/microinteraction/ripple.js';
import { initSpotlight } from './ui/microinteraction/spotlight.js';
import { initAlerts } from './components/feedback/alert.js';
import { initSegmented } from './components/input/segmented.js';
import { initPeriodPicker } from './components/input/period-picker.js';
import { initTotalCards } from './components/card/total-card.js';
import { initSparklines } from './components/chart/sparkline.js';
import { initEvolutionChart } from './components/chart/evolution-chart.js';
import { initHeatmap } from './components/chart/heatmap.js';
import { initMonthBars } from './components/chart/month-bars.js';
import { initInsights } from './components/card/insight-card.js';
import { initHeadline } from './components/layout/headline.js';
import { initBand } from './components/layout/band.js';
import { initYearPulse } from './components/chart/year-pulse.js';
import { initLogin } from './pages/login.js';
import { initValidationPanel } from './components/card/validation-panel.js';

function readPageData() {
    const el = document.getElementById('u-page-data');
    if (!el) return {};
    try { return JSON.parse(el.textContent || '{}'); } catch { return {}; }
}

function boot() {
    const data = readPageData();

    // Micro-interactions & fond
    initBackdrop();
    initScrollProgress();
    initCursor();
    initMagnetic();
    initTopbar();
    initClock();
    initUserMenu();
    initRipple();
    initSpotlight();
    initAlerts();
    initLogin();

    // Composants (abonnés aux événements avant le reveal)
    initSegmented();
    initPeriodPicker();
    initOdometers();
    initDonuts();
    initBand();
    initHeadline(document, data);
    initYearPulse(document, data);
    initTotalCards(document, data);
    initSummaryBand(document, data);
    initMonthBars();
    initInsights(document, data);
    initSparklines(document, data);
    initHeatmap(document, data);
    initEvolutionChart(document, data);
    initValidationPanel(document, data);
    initCountUp();

    // En dernier : déclenche les apparitions (et donc count-up / tracés).
    initReveal();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
