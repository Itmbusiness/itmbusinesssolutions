import './motion';
import './scroll-frames';

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || !event.target.closest('[data-theme-toggle]')) return;

    const appearance = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
    window.localStorage.setItem('flux.appearance', appearance);
    document.documentElement.classList.toggle('dark', appearance === 'dark');
});
