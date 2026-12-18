import './analytics';
import './motion';
import './scroll-frames';
import './tools/cost-estimator';
import './tools/tender-readiness';
import './tools/name-checker';
import './tools/structure-finder';
import './tools/reregistration-checker';
import './tools/licence-finder';
import './tools/paye-nssa';
import './tools/vat-calculator';
import './tools/compliance-calendar';
import './tools/bank-checklist';
import './quote-package';

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || !event.target.closest('[data-theme-toggle]')) return;

    const appearance = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
    window.localStorage.setItem('flux.appearance', appearance);
    document.documentElement.classList.toggle('dark', appearance === 'dark');
});
