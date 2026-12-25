<script setup>
import { Link } from '@inertiajs/vue3';
import { menus } from '../demo';
import AppIcon from './AppIcon.vue';
defineProps({ section: String, collapsed: Boolean, mobileOpen: Boolean });
defineEmits(['close','toggle']);
</script>
<template>
    <div v-if="mobileOpen" class="backdrop" @click="$emit('close')"></div>
    <aside class="sidebar" :class="{ collapsed, 'mobile-open': mobileOpen }">
        <div class="brand"><span class="brand-mark"><AppIcon name="leaf" :size="27" /></span><div class="brand-text"><b>ERP Kebun</b><small>PLANTATION SYSTEM</small></div></div>
        <div class="nav-label">MENU UTAMA</div>
        <nav>
            <Link v-for="[key, label, icon] in menus" :key="key" :href="key === 'dashboard' ? '/' : '/' + key" class="nav-item" :class="{ active: section === key }" :title="label" @click="$emit('close')">
                <AppIcon :name="icon" :size="19" /><span class="nav-text">{{ label }}</span>
            </Link>
        </nav>
        <div class="sidebar-bottom"><span class="estate-dot"></span><div class="nav-text"><b>Estate Sungai Lestari</b><small>Unit Kebun Utama</small></div></div>
    </aside>
</template>
