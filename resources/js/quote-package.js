const packageSelect = document.querySelector('#package_slug');
const serviceSelect = document.querySelector('#service_id');
const serviceSummaries = [...document.querySelectorAll('[data-service-summary]')];
const packageSummaries = [...document.querySelectorAll('[data-package-summary]')];

const updatePackageSummary = () => {
    if (!(packageSelect instanceof HTMLSelectElement)) {
        return;
    }

    for (const summary of packageSummaries) {
        summary.hidden = summary.getAttribute('data-package-slug') !== packageSelect.value;
    }
};

const updateServiceSummary = () => {
    if (!(serviceSelect instanceof HTMLSelectElement)) {
        return;
    }

    for (const summary of serviceSummaries) {
        summary.hidden = summary.getAttribute('data-service-id') !== serviceSelect.value;
    }
};

if (packageSelect instanceof HTMLSelectElement) {
    packageSelect.addEventListener('change', updatePackageSummary);
    updatePackageSummary();
}

if (serviceSelect instanceof HTMLSelectElement) {
    serviceSelect.addEventListener('change', updateServiceSummary);
    updateServiceSummary();
}
