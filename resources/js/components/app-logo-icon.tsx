import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M11 5.6C9.4 4.5 7.3 4 5 4c-1 0-2 .1-2.8.4a.3.3 0 0 0-.2.3v13.9c0 .4.4.6.7.5.9-.3 1.7-.4 2.5-.4 2.1 0 4.2.5 5.8 1.6V5.6Zm2 14.7c1.6-1.1 3.7-1.6 5.8-1.6.8 0 1.6.1 2.5.4.3.1.7-.1.7-.5V4.7a.3.3 0 0 0-.2-.3C21 4.1 20 4 19 4c-2.3 0-4.4.5-6 1.6v14.7Z" />
        </svg>
    );
}
