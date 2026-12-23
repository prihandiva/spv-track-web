// Auto uppercase real-time untuk input teks dan textarea pengguna (capslock otomatis)
document.addEventListener('input', function (e) {
    const el = e.target;
    if (!el || !el.tagName) return;
    const tag = el.tagName.toLowerCase();
    if (tag === 'input' || tag === 'textarea') {
        const type = (el.type || 'text').toLowerCase();
        const excludedTypes = ['password', 'email', 'file', 'checkbox', 'radio', 'color', 'range', 'date', 'time', 'datetime-local', 'hidden'];
        if (!excludedTypes.includes(type) && !el.classList.contains('no-uppercase')) {
            const start = el.selectionStart;
            const end = el.selectionEnd;
            const upper = el.value.toUpperCase();
            if (el.value !== upper) {
                el.value = upper;
                if (start !== null && end !== null) {
                    try { el.setSelectionRange(start, end); } catch (err) {}
                }
            }
        }
    }
}, true);
