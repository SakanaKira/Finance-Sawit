<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { menus } from '../demo';
import AppIcon from './AppIcon.vue';
defineProps({ section: String, collapsed: Boolean, mobileOpen: Boolean });
defineEmits(['close']);
const page = usePage();
const groups = [
    { label:'Menu Utama', keys:['dashboard','nota','scan','manajemen-keuangan'] },
    { label:'Manajemen', keys:['keuangan','kasbon','pembelian','panen','persediaan'] },
    { label:'Laporan', links:[['Laporan Keuangan','/laporan?jenis=keuangan','wallet'],['Laporan Nota','/laporan?jenis=nota','report'],['Laporan Barang','/laporan?jenis=barang','box']] },
    { label:'Sistem', keys:['pengguna','pengaturan'] },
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
                <Link v-for="entry in entries(group)" :key="entry[1]" :href="entry[1]" class="nav-item" :class="{ active:active(entry, section) }" :title="entry[0]" @click="$emit('close')">
                    <AppIcon :name="entry[2]" :size="19" /><span class="nav-text">{{ entry[0] }}</span>
                </Link>
            </div>
        </nav>
        <div class="sidebar-bottom"><span class="estate-dot"></span><div class="nav-text"><b>Estate Sungai Lestari</b><small>Unit Kebun Utama</small></div></div>
    </aside>
</template>
