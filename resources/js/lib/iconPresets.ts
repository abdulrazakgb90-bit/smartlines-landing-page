/** 24x24 stroke icons an editor can pick for "icon" fields. The name is a key of admin.editor.icons. */
export const iconPresets: { name: string; path: string }[] = [
    {
        name: 'star',
        path: 'M12 3l2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.8 6.2 20.9l1.1-6.5L2.6 9.8l6.5-.9z',
    },
    {
        name: 'shield',
        path: 'M12 3l8 3v6c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V6z',
    },
    { name: 'bolt', path: 'M13 2L4 14h7l-1 8 9-12h-7z' },
    {
        name: 'heart',
        path: 'M12 20.5s-8-4.6-8-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 8 2.7c0 5.6-8 10.2-8 10.2z',
    },
    { name: 'check', path: 'M20 6L9 17l-5-5' },
    {
        name: 'users',
        path: 'M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20 M10 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z M20 20v-1.5a3.5 3.5 0 0 0-2.5-3.3 M15.5 4.2a3.5 3.5 0 0 1 0 6.6',
    },
    {
        name: 'target',
        path: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 16.5a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9z M12 13a1 1 0 1 0 0-2 1 1 0 0 0 0 2z',
    },
    {
        name: 'bulb',
        path: 'M9 18h6 M10 21h4 M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z',
    },
    {
        name: 'globe',
        path: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M3 12h18 M12 3c2.5 2.5 3.8 5.5 3.8 9s-1.3 6.5-3.8 9c-2.5-2.5-3.8-5.5-3.8-9S9.5 5.5 12 3z',
    },
    { name: 'lock', path: 'M6 11h12v9H6z M8 11V8a4 4 0 0 1 8 0v3' },
    {
        name: 'clock',
        path: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 7v5l3 2',
    },
];
