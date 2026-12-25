<script setup>
import AppIcon from './AppIcon.vue';
import { money, dateLabel } from '../demo';
defineProps({ rows: Array, actions: Boolean });
defineEmits(['action']);
</script>
<template>
    <div class="table-scroll">
        <table>
            <thead><tr><th v-if="actions">Foto</th><th>No. Nota</th><th>Tanggal</th><th>Nama pihak / Keterangan</th><th>Jenis nota</th><th class="text-right">Nominal</th><th v-if="actions">Aksi</th></tr></thead>
            <tbody>
                <tr v-for="row in rows" :key="row.id">
                    <td v-if="actions"><img v-if="row.image" :src="row.image" class="thumb" alt="Foto nota"><span v-else class="thumb sample-thumb" aria-label="Contoh foto nota"><b>NOTA</b><i></i><i></i><i></i><em></em></span></td>
                    <td class="number">{{ row.number }}</td><td class="nowrap">{{ dateLabel(row.date) }}</td>
                    <td><strong>{{ row.party }}</strong><small>{{ row.description }}</small></td>
                    <td><span class="badge" :class="row.type.toLowerCase()">{{ row.type }}</span></td>
                    <td class="text-right nowrap amount">{{ money(row.amount) }}</td>
                    <td v-if="actions"><div class="flex gap-2"><button v-for="action in ['Detail','Edit','Hapus']" :key="action" class="text-link" @click="$emit('action', action, row)">{{ action }}</button></div></td>
                </tr>
                <tr v-if="!rows.length"><td :colspan="actions ? 7 : 5" class="empty">Tidak ada nota yang sesuai.</td></tr>
            </tbody>
        </table>
    </div>
</template>
