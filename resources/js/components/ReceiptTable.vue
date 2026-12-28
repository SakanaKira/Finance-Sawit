<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { money, dateLabel, typeLabels } from '../demo';
defineProps({ rows: Array, actions: Boolean });
const emit = defineEmits(['action']);
const menu = ref(null);
const position = ref({});
function toggle(event, row) {
    if (menu.value?.id === row.id) { menu.value = null; return; }
    const rect = event.currentTarget.getBoundingClientRect();
    position.value = { top: Math.min(rect.bottom + 4, window.innerHeight - 100) + 'px', left: Math.max(8, rect.right - 145) + 'px' };
    menu.value = row;
}
function close() { menu.value = null; }
function remove() { const row = menu.value; close(); emit('action', 'Hapus', row); }
onMounted(() => { window.addEventListener('click', close); window.addEventListener('scroll', close, true); window.addEventListener('keydown', close); });
onUnmounted(() => { window.removeEventListener('click', close); window.removeEventListener('scroll', close, true); window.removeEventListener('keydown', close); });
</script>
<template>
    <div class="table-scroll">
        <table>
            <thead><tr><th v-if="actions">Foto</th><th>No. Nota</th><th>Tanggal</th><th>Nama pihak / Keterangan</th><th>Jenis nota</th><th class="text-right">Nominal</th><th v-if="actions">Aksi</th></tr></thead>
            <tbody>
                <tr v-for="row in rows" :key="row.id">
                    <td v-if="actions"><img v-if="row.image" :src="row.image" class="thumb" alt="Foto nota"><span v-else class="thumb sample-thumb" aria-label="Contoh foto nota"><b>NOTA</b><i></i><i></i><i></i><em></em></span></td>
                    <td class="number"><button class="receipt-number" @click="$emit('action', 'Detail', row)">{{ row.number }}</button></td>
                    <td class="nowrap">{{ dateLabel(row.date) }}</td>
                    <td><strong>{{ row.party }}</strong><small>{{ row.description }}</small></td>
                    <td><span class="badge" :class="row.type.toLowerCase()">{{ typeLabels[row.type] || row.type }}</span></td>
                    <td class="text-right nowrap amount">{{ money(row.amount) }}</td>
                    <td v-if="actions"><button class="row-menu-button" aria-label="Aksi nota" :aria-expanded="menu?.id === row.id" @click.stop="toggle($event, row)">⋮</button></td>
                </tr>
                <tr v-if="!rows.length"><td :colspan="actions ? 7 : 5" class="empty">Tidak ada nota yang sesuai.</td></tr>
            </tbody>
        </table>
        <Teleport to="body"><div v-if="menu" class="row-menu" :style="position" @click.stop>
            <button @click="$emit('action', 'Detail', menu); close()">Detail / Edit</button>
            <button class="delete-action" @click="remove">Hapus</button>
        </div></Teleport>
    </div>
</template>
