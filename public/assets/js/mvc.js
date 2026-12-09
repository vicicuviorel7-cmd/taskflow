const root = document.documentElement;

try {
    if (localStorage.getItem('taskflow-theme') === 'dark') {
        root.classList.add('dark');
    }
} catch (error) {}

document.addEventListener('DOMContentLoaded', () => {
    const button = document.getElementById('themeToggle');

    if (!button) return;

    button.addEventListener('click', () => {
        root.classList.toggle('dark');

        try {
            localStorage.setItem(
                'taskflow-theme',
                root.classList.contains('dark') ? 'dark' : 'light'
            );
        } catch (error) {}
    });
});
