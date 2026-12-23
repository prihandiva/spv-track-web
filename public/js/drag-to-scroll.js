// Drag-to-Scroll Script for All Table Containers
(function() {
    function setupDragToScroll() {
        const containers = document.querySelectorAll('.overflow-x-auto, [data-table-scroll]');

        containers.forEach(container => {
            if (container._dragScrollBound) return;
            container._dragScrollBound = true;

            let isDown = false;
            let startX = 0;
            let scrollLeft = 0;
            let hasDragged = false;
            const dragThreshold = 5;

            function updateOverflowStatus() {
                const hasOverflow = container.scrollWidth > container.clientWidth + 2;
                if (hasOverflow) {
                    container.classList.add('table-has-overflow');
                } else {
                    container.classList.remove('table-has-overflow');
                }
            }

            updateOverflowStatus();

            if (window.ResizeObserver) {
                const ro = new ResizeObserver(() => updateOverflowStatus());
                ro.observe(container);
                if (container.firstElementChild) {
                    ro.observe(container.firstElementChild);
                }
            }

            container.addEventListener('mousedown', (e) => {
                if (e.button !== 0) return;
                if (e.target.closest('input, textarea, select')) return;
                if (container.scrollWidth <= container.clientWidth + 2) return;

                isDown = true;
                hasDragged = false;
                startX = e.pageX;
                scrollLeft = container.scrollLeft;
            });

            window.addEventListener('mousemove', (e) => {
                if (!isDown) return;

                const dx = e.pageX - startX;

                if (!hasDragged && Math.abs(dx) > dragThreshold) {
                    hasDragged = true;
                    container.classList.add('table-is-dragging');
                    document.body.classList.add('table-is-dragging');
                }

                if (hasDragged) {
                    e.preventDefault();
                    container.scrollLeft = scrollLeft - dx;
                }
            });

            function handleDragEnd() {
                if (!isDown) return;
                isDown = false;

                if (hasDragged) {
                    const stopClick = (clickEvent) => {
                        clickEvent.preventDefault();
                        clickEvent.stopPropagation();
                        window.removeEventListener('click', stopClick, true);
                    };
                    window.addEventListener('click', stopClick, true);
                    setTimeout(() => {
                        window.removeEventListener('click', stopClick, true);
                    }, 50);

                    container.classList.remove('table-is-dragging');
                    document.body.classList.remove('table-is-dragging');
                }
                hasDragged = false;
            }

            window.addEventListener('mouseup', handleDragEnd);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupDragToScroll);
    } else {
        setupDragToScroll();
    }

    document.addEventListener('alpine:initialized', () => setTimeout(setupDragToScroll, 200));
    window.addEventListener('resize', setupDragToScroll);

    const observer = new MutationObserver(() => setupDragToScroll());
    observer.observe(document.body, { childList: true, subtree: true });
})();
