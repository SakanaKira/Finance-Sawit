<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import AppIcon from '../components/AppIcon.vue';
import ReceiptForm from '../components/ReceiptForm.vue';
import { submitReceipt } from '../receipts';
import { typeLabels, money } from '../demo';
import { preprocessReceipt } from '../receiptPreprocessing';
defineProps({ inferHubConfigured: Boolean });
const errors = ref({});
const today = () => { const now = new Date(); return [now.getFullYear(), String(now.getMonth()+1).padStart(2,'0'), String(now.getDate()).padStart(2,'0')].join('-'); };
const image = ref('');
const originalImage = ref('');
const enhancedImage = ref('');
const binaryImage = ref('');
const previewMode = ref('original');
const corrected = ref(false);
const preparing = ref(false);
let originalFile = null;
let enhancedFile = null;
let binaryFile = null;
const emptyForm = () => ({ date:today(), type:'', party:'', description:'', amount:0, has_goods:false, items:[] });
const form = ref(emptyForm());
const scanTypes = ['Pembelian', 'Panen', 'Kasbon', 'Kasbon Barang', 'Tanggungan', 'Pemasukan'];
const selectedDate = ref(today());
const selectedType = ref('');
const goods = ref(false);
const party = ref('');
const description = ref('');
const lines = ref([]);
const isGoods = computed(() => selectedType.value === 'Kasbon Barang' || (selectedType.value === 'Pembelian' && goods.value));
const total = computed(() => lines.value.reduce((sum, line) => sum + Number(line.amount || 0), 0));
function resetResult() {
    lines.value = [];
    party.value = '';
    description.value = '';
    goods.value = false;
    message.value = '';
    scanCost.value = null;
}
function saveScan() {
    const data = { date:selectedDate.value, type:selectedType.value, party:party.value, description:description.value,
        has_goods:isGoods.value, amount:total.value, ocr_lines:lines.value.map(({ description, amount, note, quantity }) => ({ description, amount, note, quantity })) };
    if (isGoods.value) {
        data.items = lines.value.map(line => ({ name:line.description, quantity:line.quantity, unit:line.unit || 'unit', subtotal:line.amount || 0 }));
        delete data.ocr_lines;
    }
    save(data);
}
const fileInput = ref(null);
const dragging = ref(false);
const processing = ref(false);
const message = ref('');
const recognizedText = ref('');
const scanCost = ref(null);
const revision = ref(0);
const selection = ref(null);
let selectionStart = null;
let selectedFile = null;
const selectionStyle = computed(() => selection.value ? {
    left:`${selection.value.x * 100}%`, top:`${selection.value.y * 100}%`,
    width:`${selection.value.width * 100}%`, height:`${selection.value.height * 100}%`,
} : {});
function imagePoint(event) {
    const bounds = event.currentTarget.getBoundingClientRect();
    const clamp = value => Math.max(0, Math.min(1, value));
    return { x:clamp((event.clientX - bounds.left) / bounds.width), y:clamp((event.clientY - bounds.top) / bounds.height) };
}
function startSelection(event) {
    if (processing.value || event.button !== 0) return;
    selectionStart = imagePoint(event);
    event.currentTarget.setPointerCapture(event.pointerId);
    updateSelection(event);
}
function updateSelection(event) {
    if (!selectionStart) return;
    const point = imagePoint(event);
    selection.value = {
        x:Math.min(selectionStart.x, point.x), y:Math.min(selectionStart.y, point.y),
        width:Math.abs(point.x - selectionStart.x), height:Math.abs(point.y - selectionStart.y),
    };
}
function endSelection(event) {
    if (!selectionStart) return;
    updateSelection(event);
    selectionStart = null;
    if (selection.value.width < 0.01 || selection.value.height < 0.01) selection.value = null;
}
async function croppedImage(file, area) {
    if (!area) return file;
    const bitmap = await createImageBitmap(file);
    try {
        const x = Math.floor(area.x * bitmap.width);
        const y = Math.floor(area.y * bitmap.height);
        const width = Math.min(bitmap.width - x, Math.max(1, Math.round(area.width * bitmap.width)));
        const height = Math.min(bitmap.height - y, Math.max(1, Math.round(area.height * bitmap.height)));
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        canvas.getContext('2d').drawImage(bitmap, x, y, width, height, 0, 0, width, height);
        return await new Promise((resolve, reject) => canvas.toBlob(blob => blob ? resolve(blob) : reject(new Error('Gagal memotong gambar.')), 'image/jpeg', 0.95));
    } finally {
        bitmap.close();
    }
}
function readImage(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
}
async function load(file) {
    if (!file || processing.value || preparing.value) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
        message.value = 'Pilih gambar JPG, PNG, atau WebP maksimal 5 MB.';
        return;
    }
    preparing.value = true;
    try {
        originalImage.value = await readImage(file);
        originalFile = file;
        try {
            const result = await preprocessReceipt(file);
            enhancedFile = result.enhanced;
            binaryFile = result.binary;
            corrected.value = result.corrected;
            enhancedImage.value = await readImage(enhancedFile);
            binaryImage.value = await readImage(binaryFile);
            previewMode.value = 'original';
        } catch {
            enhancedFile = file;
            enhancedImage.value = originalImage.value;
            binaryFile = file;
            binaryImage.value = originalImage.value;
            corrected.value = false;
            previewMode.value = 'original';
        }
        switchPreview();
        selection.value = null;
        selectionStart = null;
        recognizedText.value = '';
        scanCost.value = null;
        resetResult();
        message.value = 'Foto siap. Tekan Scan nota untuk membaca seluruh isi, atau pilih area tertentu.';
        form.value = emptyForm();
        revision.value++;
    } catch {
        message.value = 'Foto gagal dimuat.';
    } finally {
        preparing.value = false;
        if (fileInput.value) fileInput.value.value = '';
    }
}
function switchPreview() {
    image.value = { original:originalImage.value, enhanced:enhancedImage.value, binary:binaryImage.value }[previewMode.value];
    selectedFile = { original:originalFile, enhanced:enhancedFile, binary:binaryFile }[previewMode.value];
    selection.value = null;
}
async function scanSelection() {
    if (!selectedFile || processing.value || !selectedDate.value || !selectedType.value) return;
    processing.value = true;
    message.value = '';
    recognizedText.value = '';
    scanCost.value = null;
    form.value = { ...emptyForm(), date:selectedDate.value, type:selectedType.value };
    revision.value++;
    try {
        const region = await croppedImage(selectedFile, selection.value);
        const upload = new FormData();
        upload.append('photo', region, selection.value ? 'tabel.jpg' : selectedFile.name);
        if (selection.value || (corrected.value && previewMode.value !== 'original')) upload.append('full_photo', originalFile);
        const { data } = await axios.post('/receipt-ocr', upload, { headers:{ Accept:'application/json' } });
        if (/^\d{4}-\d{2}-\d{2}$/.test(data.date || '')) selectedDate.value = data.date;
        party.value = data.party || '';
        description.value = data.description || '';
        lines.value = data.items.map(item => ({ description:item.description || '', amount:item.amount ?? '', note:item.note || '', quantity:item.quantity ?? 1, unit:item.unit || '' }));
        goods.value = selectedType.value === 'Pembelian' && lines.value.length > 0;
        scanCost.value = data.cost ?? null;
        message.value = 'Pembacaan selesai. Periksa keterangan dan nominal setiap baris sebelum menyimpan.';
    } catch (error) {
        message.value = error.response?.data?.message || 'OCR gagal. Periksa koneksi dan penggunaan InferHub sebelum mencoba lagi.';
    } finally {
        processing.value = false;
        if (fileInput.value) fileInput.value.value = '';
    }
}
function save(data) {
    submitReceipt({ ...data, image:originalImage.value, source:'scan' }, {
        onSuccess: () => router.visit('/nota'),
        onError: value => errors.value = value,
    });
}</script>
<template>
    <div class="page-heading"><div><div class="eyebrow"><span></span> DIGITALISASI DOKUMEN</div><h1>Scan Nota</h1><p>Pilih tanggal dan jenis nota, lalu scan untuk mengisi daftar item.</p></div></div>
    <section class="panel padded" style="margin-bottom:18px"><div class="form-grid">
        <label>Tanggal<input v-model="selectedDate" type="date" :disabled="processing" @change="resetResult"></label>
        <label>Jenis nota<select v-model="selectedType" :disabled="processing" @change="resetResult"><option disabled value="">Pilih jenis nota</option><option v-for="type in scanTypes" :key="type" :value="type">{{ typeLabels[type] }}</option></select></label>
    </div></section>
    <div class="scan-grid">
        <section class="panel padded"><h2>Foto Nota</h2><p class="muted">Pilih gambar atau tarik ke area di bawah.</p>
            <p v-if="preparing" role="status" class="muted">Memperjelas foto…</p>
            <label v-if="enhancedImage" class="scan-enhancement">Tampilan untuk OCR
                <select v-model="previewMode" :disabled="processing || preparing" @change="switchPreview">
                    <option value="original">Foto asli (disarankan)</option>
                    <option value="enhanced">Foto diperjelas</option>
                    <option value="binary">Hitam putih adaptif</option>
                </select>
            </label>
            <p v-if="enhancedImage && previewMode !== 'original'" class="muted">{{ corrected ? 'Tepi nota terdeteksi dan perspektif diluruskan.' : 'Tepi nota belum terdeteksi dengan cukup jelas.' }}</p>
            <div class="dropzone" :class="{ dragging }" @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; load($event.dataTransfer.files[0])">
                <div v-if="image" class="scan-image" @pointerdown.prevent="startSelection" @pointermove="updateSelection" @pointerup="endSelection" @pointercancel="selectionStart = null">
                    <img :src="image" alt="Preview foto nota" draggable="false">
                    <div v-if="selection" class="scan-selection" :style="selectionStyle"></div>
                </div>
                <template v-else><span class="stat-icon positive"><AppIcon name="upload" :size="26"/></span><strong>Tarik foto nota ke sini</strong><small>Format JPG, PNG atau gambar lainnya</small></template>
                <button class="secondary" :disabled="processing" @click="fileInput.click()">Pilih foto</button>
                <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" hidden @change="load($event.target.files[0])">
            </div>
            <div v-if="image" class="scan-actions">
                <p class="muted">Nota tanpa tabel dapat langsung dipindai. Untuk membaca bagian tertentu, tarik pada foto untuk memilih area.</p>
                <p class="muted">Area terpilih dikirim ke InferHub dan menggunakan saldo API.</p>
                <p v-if="!inferHubConfigured" class="muted">InferHub belum dikonfigurasi. Isi INFERHUB_API_KEY di .env server.</p>
                <button type="button" class="primary" :disabled="processing || !inferHubConfigured || !selectedDate || !selectedType" @click="scanSelection">Scan nota</button>
                <button type="button" class="secondary" :disabled="!selection || processing" @click="selection = null">Ulangi pilihan</button>
            </div>
        </section>
        <section class="panel padded"><h2>Hasil Pembacaan</h2><p class="muted">Preview item dari foto nota.</p>
            <p v-if="processing" role="status">InferHub sedang membaca foto…</p>
            <p v-if="message" role="status" class="muted">{{ message }}</p>
            <p v-if="scanCost !== null" class="muted">Biaya InferHub US$ {{ scanCost }}</p>
            <details v-if="recognizedText"><summary>Teks yang terbaca</summary><pre style="white-space:pre-wrap">{{ recognizedText }}</pre></details>
            <form v-if="selectedType && !processing" class="form-grid" @submit.prevent="saveScan">
                <label class="full">Nama pihak<input v-model="party" required maxlength="255"></label>
                <label class="full">Keterangan<input v-model="description" required maxlength="255"></label>
                <section class="full item-section"><div class="item-heading"><strong>Daftar item</strong><button type="button" class="secondary" @click="lines.push({ description:'', amount:'', note:'', quantity:1, unit:'' })">+ Tambah item</button></div>
                    <p v-if="!lines.length" class="muted">Daftar item akan terisi setelah scan.</p>
                    <div v-for="(line,index) in lines" :key="index" class="item-row"><div class="item-heading"><small>Item {{ index + 1 }}</small><button type="button" class="text-link" @click="lines.splice(index,1)">Hapus</button></div>
                        <div class="form-grid"><label class="full">{{ isGoods ? 'Nama barang' : 'Keterangan item' }}<input v-model="line.description" required maxlength="255"></label>
                        <label>Qty<input v-model.number="line.quantity" type="number" min="0.001" step="0.001" required></label>
                        <label v-if="isGoods">Satuan<input v-model="line.unit" maxlength="32" placeholder="Contoh: pcs, botol"></label>
                        <label>Jumlah harga item<input :value="line.amount === '' ? '' : 'Rp ' + Number(line.amount).toLocaleString('id-ID')" inputmode="numeric" required @input="line.amount = $event.target.value.replace(/\D/g, '') === '' ? '' : Number($event.target.value.replace(/\D/g, ''))" placeholder="Rp 0"></label>
                        <small v-if="line.note">{{ line.note }}</small></div>
                    </div><p class="item-total">Total <strong>{{ money(total) }}</strong></p>
                </section>
                <p v-if="Object.keys(errors).length" class="full">{{ Object.values(errors).join(' ') }}</p>
                <div class="form-actions full"><button type="button" class="secondary" @click="router.visit('/nota')">Batal</button><button type="submit" class="primary" :disabled="!lines.length">Simpan</button></div>
            </form>
        </section>
    </div>
</template>
