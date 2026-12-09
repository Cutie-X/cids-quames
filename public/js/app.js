const toggle = document.querySelector('[data-sidebar-toggle]');
const backdrop = document.querySelector('[data-sidebar-backdrop]');
const sidebar = document.querySelector('#sidebar');
const mobileViewport = window.matchMedia('(max-width: 767.98px)');
const deadlineDate = document.querySelector('[data-deadline-date]');
const deadlineReason = document.querySelector('[data-deadline-reason]');
const isoReferenceSelect = document.querySelector('#iso_document_reference_id');
const isoRevisionInput = document.querySelector('[data-revision-input]');

if (isoReferenceSelect && isoRevisionInput) {
    const syncRevision = () => {
        const selectedOption = isoReferenceSelect.selectedOptions[0];

        if (selectedOption?.dataset.latestRevision) {
            isoRevisionInput.value = selectedOption.dataset.latestRevision;
        }
    };

    isoReferenceSelect.addEventListener('change', syncRevision);
    syncRevision();
}

if (deadlineDate && deadlineReason) {
    const updateDeadlineReasonRequirement = () => {
        deadlineReason.required = deadlineDate.value !== deadlineDate.dataset.originalDate;
    };

    deadlineDate.addEventListener('change', updateDeadlineReasonRequirement);
    updateDeadlineReasonRequirement();
}

if (toggle && sidebar && backdrop) {
    const updateExpandedState = () => {
        const isOpen = mobileViewport.matches
            ? document.body.classList.contains('sidebar-open')
            : !document.body.classList.contains('sidebar-collapsed');

        toggle.setAttribute('aria-expanded', String(isOpen));
    };

    toggle.addEventListener('click', () => {
        if (mobileViewport.matches) {
            document.body.classList.toggle('sidebar-open');
        } else {
            document.body.classList.toggle('sidebar-collapsed');
        }

        updateExpandedState();
    });

    const closeMobileSidebar = () => {
        document.body.classList.remove('sidebar-open');
        updateExpandedState();
    };

    backdrop.addEventListener('click', closeMobileSidebar);
    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (mobileViewport.matches) {
                closeMobileSidebar();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobileViewport.matches) {
            closeMobileSidebar();
        }
    });

    mobileViewport.addEventListener('change', () => {
        document.body.classList.remove('sidebar-open');
        updateExpandedState();
    });

    updateExpandedState();
}
