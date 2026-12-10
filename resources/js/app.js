import './bootstrap';
import './interactive';

const colorSchemeKey = 'toletkoi-color-scheme';
const colorSchemeMeta = document.querySelector('meta[name="color-scheme"]');
const themeToggles = document.querySelectorAll('[data-theme-toggle]');
const colorSchemeOrder = ['system', 'light', 'dark'];
const colorSchemeDisplay = {
    system: { label: 'System', icon: 'fa-circle-half-stroke' },
    light: { label: 'Light', icon: 'fa-sun' },
    dark: { label: 'Dark', icon: 'fa-moon' },
};

const nextColorScheme = (preference) => {
    const currentIndex = colorSchemeOrder.indexOf(preference);
    return colorSchemeOrder[(currentIndex + 1) % colorSchemeOrder.length];
};

const getColorSchemePreference = () => {
    try {
        const preference = localStorage.getItem(colorSchemeKey);
        return preference === 'light' || preference === 'dark' ? preference : 'system';
    } catch {
        return 'system';
    }
};

const applyColorSchemePreference = (preference) => {
    if (colorSchemeMeta) {
        colorSchemeMeta.content = preference === 'system' ? 'light dark' : preference;
    }

    const current = colorSchemeDisplay[preference];
    const next = colorSchemeDisplay[nextColorScheme(preference)];

    themeToggles.forEach((button) => {
        button.dataset.themePreference = preference;
        button.setAttribute('aria-label', `Color theme: ${current.label}. Activate to switch to ${next.label}.`);
        button.title = `Color theme: ${current.label}`;

        const icon = button.querySelector('[data-theme-icon]');
        if (icon) {
            icon.className = `fa-solid ${current.icon} text-[14px]`;
        }

        const label = button.querySelector('[data-theme-label]');
        if (label) {
            label.textContent = current.label;
        }
    });
};

applyColorSchemePreference(getColorSchemePreference());

themeToggles.forEach((button) => {
    button.addEventListener('click', () => {
        const preference = nextColorScheme(button.dataset.themePreference);
        applyColorSchemePreference(preference);

        try {
            if (preference === 'system') {
                localStorage.removeItem(colorSchemeKey);
            } else {
                localStorage.setItem(colorSchemeKey, preference);
            }
        } catch {
            // Keep the current page theme even if browser storage is unavailable.
        }
    });
});

window.addEventListener('storage', (event) => {
    if (event.key === colorSchemeKey) {
        applyColorSchemePreference(
            event.newValue === 'light' || event.newValue === 'dark' ? event.newValue : 'system',
        );
    }
});
