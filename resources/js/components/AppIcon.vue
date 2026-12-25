<script setup>
defineProps({ name: String, size: { type: Number, default: 20 } });
const paths = {
    leaf: 'M20 4C9 3 4 8 5 15c1 5 8 6 12 1 3-4 3-8 3-12ZM4 21c2-6 6-10 12-14',
    dashboard: 'M3 3h8v8H3zM14 3h7v5h-7zM14 11h7v10h-7zM3 14h8v7H3z',
    nota: 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6',
    scan: 'M8 3H3v5M16 3h5v5M3 16v5h5M21 16v5h-5M5 12h14',
    wallet: 'M4 6h15v14H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h13M19 10h3v6h-6a3 3 0 0 1 0-6z',
    cash: 'M3 6h18v12H3zM7 9h.01M17 15h.01M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6',
    cart: 'M2 4h3l3 12h11l3-9H6M9 20h.01M18 20h.01',
    harvest: 'M12 21V9M12 15C5 15 3 11 3 6c6 0 9 3 9 9ZM12 11c0-6 4-9 9-9 0 6-3 9-9 9Z',
    box: 'M3 7l9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5M12 12v10',
    report: 'M6 3h9l5 5v13H6zM14 3v6h6M9 13h8M9 17h6',
    users: 'M16 21v-3a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v3M10 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8M17 4a4 4 0 0 1 0 7M20 21v-3a4 4 0 0 0-3-4',
    settings: 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8M9 3h6l1 3 3 1 2 5-2 5-3 1-1 3H9l-1-3-3-1-2-5 2-5 3-1z',
    bell: 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M9 20h6',
    menu: 'M3 6h18M3 12h18M3 18h18',
    down: 'M6 9l6 6 6-6',
    arrow: 'M4 12h16M14 6l6 6-6 6',
    incoming: 'M19 5L5 19M5 10v9h9',
    outgoing: 'M5 19L19 5M10 5h9v9',
    plus: 'M12 4v16M4 12h16',
    calendar: 'M4 5h16v16H4zM4 10h16M8 2v6M16 2v6',
    search: 'M10 3a7 7 0 1 0 0 14 7 7 0 0 0 0-14M15 15l6 6',
    upload: 'M12 16V3M7 8l5-5 5 5M3 16v5h18v-5',
    close: 'M5 5l14 14M19 5L5 19',
    chart: 'M3 21h18M6 17v-5M12 17V5M18 17V9',
    filter: 'M3 5h18l-7 8v6l-4-2v-4z',
};
</script>
<template>
    <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path :d="paths[name] || paths.report" />
    </svg>
</template>
