import { useEffect, useRef, useState } from 'react';
import type { ComponentPropsWithoutRef, CSSProperties } from 'react';
import { cn } from '@/lib/utils';

type RevealProps = ComponentPropsWithoutRef<'div'> & {
    delay?: number;
};

/**
 * Fades and unblurs its content the first time it scrolls into view.
 */
export function Reveal({
    delay = 0,
    className,
    style,
    children,
    ...props
}: RevealProps) {
    const ref = useRef<HTMLDivElement>(null);
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        const element = ref.current;

        if (!element || typeof IntersectionObserver === 'undefined') {
            setVisible(true);

            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    setVisible(true);
                    observer.disconnect();
                }
            },
            { rootMargin: '0px 0px -10% 0px' },
        );

        observer.observe(element);

        return () => observer.disconnect();
    }, []);

    return (
        <div
            ref={ref}
            data-visible={visible}
            className={cn('mk-reveal', className)}
            style={{ transitionDelay: `${delay}s`, ...style } as CSSProperties}
            {...props}
        >
            {children}
        </div>
    );
}
