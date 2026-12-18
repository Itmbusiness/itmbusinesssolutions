const packageSelect = document.querySelector('#package_slug');

if (packageSelect instanceof HTMLSelectElement) {
    const summaries = [...document.querySelectorAll('[data-package-summary]')];

    const updatePackageSummary = () => {
        for (const summary of summaries) {
            summary.hidden = summary.getAttribute('data-package-slug') !== packageSelect.value;
        }
    };

    packageSelect.addEventListener('change', updatePackageSummary);
    updatePackageSummary();
}
