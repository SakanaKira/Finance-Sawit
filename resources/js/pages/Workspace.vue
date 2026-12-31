<script setup>
import { ref, watch } from 'vue';
import { records, summary } from '../demo';
import AppSidebar from '../components/AppSidebar.vue';
import AppHeader from '../components/AppHeader.vue';
import Dashboard from './Dashboard.vue';
import Notes from './Notes.vue';
import Scan from './Scan.vue';
import Reports from './Reports.vue';
import Operations from './Operations.vue';
import Finance from './Finance.vue';
import FinanceManagement from './FinanceManagement.vue';
import MasterData from './MasterData.vue';
const props = defineProps({ section: String, receipts: Array, masterData: Array, summary: Object, inferHubConfigured: Boolean });
watch(() => props.receipts, (receipts) => { records.splice(0, records.length, ...(receipts || [])); }, { immediate: true });
watch(() => props.summary, value => { if (value) Object.assign(summary, value); }, { immediate:true });
const collapsed = ref(false);
const mobileOpen = ref(false);
function toggle() {
    if (window.innerWidth <= 900) mobileOpen.value = !mobileOpen.value;
    else collapsed.value = !collapsed.value;
}
</script>
<template>
    <div class="app-shell" :class="{ 'is-collapsed': collapsed }">
        <AppSidebar :section="section" :collapsed="collapsed" :mobile-open="mobileOpen" @close="mobileOpen = false" @expand="toggle" />
        <div class="main-shell"><AppHeader @toggle="toggle" /><main class="content">
            <Dashboard v-if="section === 'dashboard'" />
            <MasterData v-else-if="section === 'master-data'" :entries="masterData || []" />
            <Notes v-else-if="section === 'nota'" />
            <FinanceManagement v-else-if="section === 'manajemen-keuangan'" />
            <Finance v-else-if="section === 'keuangan'" />
            <Scan v-else-if="section === 'scan'" :infer-hub-configured="inferHubConfigured" />
            <Reports v-else-if="section === 'laporan'" />
            <Operations v-else :key="section" :section="section" />
        </main><footer class="app-footer">ERP Kebun <span>·</span> Sistem Manajemen Estate</footer></div>
    </div>
</template>
