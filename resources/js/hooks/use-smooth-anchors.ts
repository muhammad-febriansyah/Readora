import { useEffect } from 'react';

/**
 * Glides to a section when a link points to an anchor on the current page, such as #harga.
 * Page visits keep jumping to the top instantly, and visitors who ask for reduced motion jump too.
 */
export function useSmoothAnchors(): void {
    useEffect(() => {
        function handleClick(event: MouseEvent): void {
            if (
                event.defaultPrevented ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return;
            }

            const link = (event.target as Element | null)?.closest('a');

            if (!link || link.target === '_blank') {
                return;
            }

            const url = new URL(link.href, window.location.href);

            if (
                url.hash === '' ||
                url.pathname !== window.location.pathname ||
                url.search !== window.location.search
            ) {
                return;
            }

            const section = document.getElementById(
                decodeURIComponent(url.hash.slice(1)),
            );

            if (!section) {
                return;
            }

            event.preventDefault();
            section.scrollIntoView({
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)')
                    .matches
                    ? 'auto'
                    : 'smooth',
                block: 'start',
            });
            window.history.replaceState(window.history.state, '', url.hash);
        }

        document.addEventListener('click', handleClick);

        return () => document.removeEventListener('click', handleClick);
    }, []);
}
