<script setup>
import { ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

defineProps({ entries: { type:Array, default:() => [] } });
const categories = ['Unit', 'Blok', 'Barang', 'Pihak'];
const category = ref('Unit');
const activeCategory = ref('Unit');
const name = ref('');
const editing = ref(null);
const errors = ref({});
const busy = ref(false);
const page = usePage();
watch(() => page.url, url => {
    const selected = new URL(url, 'http://localhost').searchParams.get('kategori');
    if (categories.includes(selected)) selectCategory(selected);
}, { immediate:true });

function reset() {
    name.value = '';
    editing.value = null;
    errors.value = {};
}

function edit(entry) {
    editing.value = entry.id;
    category.value = entry.category;
    name.value = entry.name;
    errors.value = {};
}

function selectCategory(value) {
    activeCategory.value = value;
    category.value = value;
    reset();
}

function save() {
    busy.value = true;
    const options = {
        preserveScroll:true,
        onSuccess:() => { activeCategory.value = category.value; reset(); },
        onError:values => { errors.value = values; },
        onFinish:() => { busy.value = false; },
    };
    const data = { category:category.value, name:name.value };
    if (editing.value) router.put('/master-data/' + editing.value, data, options);
    else router.post('/master-data', data, options);
}

function remove(entry) {
    if (window.confirm('Hapus data master ' + entry.name + '?')) {
        router.delete('/master-data/' + entry.id, { preserveScroll:true, onSuccess:reset });
    }
}
</script>

<template>
    <div class="page-heading"><div><div class="eyebrow"><span></span> DATA REFERENSI</div><h1>Master Data</h1><p>Kelola unit, blok, barang, dan pihak untuk pilihan pada formulir nota.</p></div></div>
    <section class="panel padded">
        <h2>{{ editing ? 'Edit data master' : 'Tambah data master' }}</h2>
        <form class="form-grid" @submit.prevent="save">
            <label>Kategori<input :value="category" readonly></label>
            <label>Nama<input v-model="name" required maxlength="255" placeholder="Nama data"></label>
            <p v-if="Object.keys(errors).length" class="full" role="alert">{{ Object.values(errors).join(' ') }}</p>
            <div class="form-actions full"><button v-if="editing" type="button" class="secondary" @click="reset">Batal</button><button class="primary" :disabled="busy">Simpan</button></div>
        </form>
    </section>
    <section v-for="group in [activeCategory]" :key="group" class="panel padded">
        <h2>{{ group }}</h2>
        <div class="table-scroll"><table><thead><tr><th>Nama</th><th>Aksi</th></tr></thead>
            <tbody><tr v-for="entry in entries.filter(row => row.category === group)" :key="entry.id">
                <td>{{ entry.name }}</td><td><button class="text-link" @click="edit(entry)">Edit</button> · <button class="text-link" @click="remove(entry)">Hapus</button></td>
            </tr></tbody></table></div>
        <p v-if="!entries.some(row => row.category === group)" class="muted">Belum ada data.</p>
    </section>
</template>
