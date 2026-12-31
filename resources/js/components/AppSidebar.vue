<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { menus } from '../demo';
import AppIcon from './AppIcon.vue';
defineProps({ section: String, collapsed: Boolean, mobileOpen: Boolean });
defineEmits(['close', 'expand']);
const page = usePage();
const masterOpen = ref(false);
const financeOpen = ref(false);
const financeDirection = computed(() => new URL(page.url, 'http://localhost').searchParams.get('arah') || '');
const masterCategories = ['Unit', 'Blok', 'Barang', 'Pihak'];
const masterCategory = computed(() => new URL(page.url, 'http://localhost').searchParams.get('kategori') || 'Unit');
watch(() => page.url, () => {
    if (page.url.startsWith('/master-data')) masterOpen.value = true;
    if (page.url.startsWith('/keuangan')) financeOpen.value = true;
}, { immediate:true });
const groups = [
    { label:'Menu Utama', keys:['dashboard','nota','scan','manajemen-keuangan'] },
    { label:'Manajemen', keys:['keuangan','kasbon'] },
    { label:'Laporan', links:[['Laporan Keuangan','/laporan?jenis=keuangan','wallet'],['Laporan Nota','/laporan?jenis=nota','report']] },
    { label:'Sistem', links:[['Master Data','/master-data','box','master-data'], ...['pengguna','pengaturan'].map(key => { const [,label,icon] = menus.find(menu => menu[0] === key); return [label, '/' + key, icon, key]; })] },
];
const reportType = computed(() => new URL(page.url, 'http://localhost').searchParams.get('jenis') || 'nota');
function entries(group) {
    return group.links || group.keys.map(key => {
        const [, label, icon] = menus.find(menu => menu[0] === key);
        return [label, key === 'dashboard' ? '/' : '/' + key, icon, key];
    });
}
function active(entry, section) {
    return entry[3] ? section === entry[3] : section === 'laporan' && entry[1].endsWith('=' + reportType.value);
}
</script>
<template>
    <div v-if="mobileOpen" class="backdrop" @click="$emit('close')"></div>
    <aside class="sidebar" :class="{ collapsed, 'mobile-open': mobileOpen }">
        <div class="brand"><span class="brand-mark"><AppIcon name="leaf" :size="27" /></span><div class="brand-text"><b>ERP Kebun</b><small>PLANTATION SYSTEM</small></div></div>
        <nav class="grouped-nav">
            <div v-for="group in groups" :key="group.label" class="nav-group">
                <div class="nav-label">{{ group.label }}</div>
                <template v-for="entry in entries(group)" :key="entry[1]">
                    <template v-if="entry[3] === 'keuangan'">
                        <button type="button" class="nav-item master-toggle" :class="{ active:section === 'keuangan' }" :aria-expanded="financeOpen" @click="collapsed ? ($emit('expand'), financeOpen = true) : financeOpen = !financeOpen">
                            <AppIcon :name="entry[2]" :size="19" /><span class="nav-text">Keuangan</span><span class="master-chevron">{{ financeOpen ? '⌃' : '⌄' }}</span>
                        </button>
                        <div v-if="financeOpen && !collapsed" class="master-submenu">
                            <Link v-for="[direction, label] in [['in','Uang Masuk'],['out','Uang Keluar']]" :key="direction" :href="'/keuangan?arah=' + direction" class="master-subitem" :class="{ selected:section === 'keuangan' && financeDirection === direction }" @click="$emit('close')">{{ label }}</Link>
                        </div>
                    </template>
                    <template v-else-if="entry[3] === 'master-data'">
                        <button type="button" class="nav-item master-toggle" :class="{ active:section === 'master-data' }" :aria-expanded="masterOpen" @click="collapsed ? ($emit('expand'), masterOpen = true) : masterOpen = !masterOpen">
                            <AppIcon :name="entry[2]" :size="19" /><span class="nav-text">Master Data</span><span class="master-chevron">{{ masterOpen ? '⌃' : '⌄' }}</span>
                        </button>
                        <div v-if="masterOpen && !collapsed" class="master-submenu">
                            <Link v-for="category in masterCategories" :key="category" :href="'/master-data?kategori=' + category" class="master-subitem" :class="{ selected:section === 'master-data' && masterCategory === category }" @click="$emit('close')">Master {{ category }}</Link>
                        </div>
                    </template>
                    <Link v-else :href="entry[1]" class="nav-item" :class="{ active:active(entry, section) }" :title="entry[0]" @click="$emit('close')">
                        <AppIcon :name="entry[2]" :size="19" /><span class="nav-text">{{ entry[0] }}</span>
                    </Link>
                </template>
            </div>
        </nav>
        <div class="sidebar-bottom"><span class="estate-dot"></span><div class="nav-text"><b>Estate Sungai Lestari</b><small>Unit Kebun Utama</small></div></div>
    </aside>
</template>
