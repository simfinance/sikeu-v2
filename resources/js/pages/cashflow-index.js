const tabs = [...document.querySelectorAll('[data-cashflow-tab]')];
const panels = [...document.querySelectorAll('[data-cashflow-panel]')];

function activateTab(name)
{
    tabs.forEach((tab) =>
    {
        const active = tab.dataset.cashflowTab === name;

        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
    });

    panels.forEach((panel) =>
    {
        panel.hidden = panel.dataset.cashflowPanel !== name;
    });
}

tabs.forEach((tab, index) =>
{
    tab.addEventListener('click', () =>
    {
        activateTab(tab.dataset.cashflowTab);
    });

    tab.addEventListener('keydown', (event) =>
    {
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key))
        {
            return;
        }

        event.preventDefault();

        let nextIndex = index;

        if (event.key === 'ArrowLeft')
        {
            nextIndex = (index - 1 + tabs.length) % tabs.length;
        }
        else if (event.key === 'ArrowRight')
        {
            nextIndex = (index + 1) % tabs.length;
        }
        else if (event.key === 'Home')
        {
            nextIndex = 0;
        }
        else if (event.key === 'End')
        {
            nextIndex = tabs.length - 1;
        }

        tabs[nextIndex].focus();
        activateTab(tabs[nextIndex].dataset.cashflowTab);
    });
});
