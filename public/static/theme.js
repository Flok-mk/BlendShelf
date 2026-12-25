try {
    document.documentElement.classList.toggle('light', localStorage.getItem('blendShelfTheme') !== 'dark');
} catch {}
