<script setup>
import { ref } from 'vue';
import AppIcon from './AppIcon.vue';
defineEmits(['toggle']);
const panel = ref('');
const unread = ref(true);
</script>
<template>
    <header class="topbar">
        <div class="flex items-center gap-4"><button class="icon-button" aria-label="Buka atau ciutkan sidebar" @click="$emit('toggle')"><AppIcon name="menu" /></button><span class="header-divider"></span><span class="header-name">Sistem Manajemen Kebun</span></div>
        <div class="flex items-center gap-4 relative">
            <button class="icon-button notification" aria-label="Notifikasi" @click="panel = panel === 'notifications' ? '' : 'notifications'"><AppIcon name="bell" /><i v-if="unread"></i></button>
            <button class="profile" @click="panel = panel === 'profile' ? '' : 'profile'"><span class="avatar">AR</span><span class="profile-text"><b>Andi Rahman</b><small>Administrator</small></span><AppIcon name="down" :size="15" /></button>
            <div v-if="panel" class="popover">
                <template v-if="panel === 'notifications'"><b>Notifikasi</b><p>Nota pembelian pupuk telah dicatat.</p><button class="text-link" @click="unread = false; panel = ''">Tandai sudah dibaca</button></template>
                <template v-else><b>Andi Rahman</b><p>Administrator · Estate Sungai Lestari</p><button class="text-link" @click="panel = ''">Tutup</button></template>
            </div>
        </div>
    </header>
</template>
