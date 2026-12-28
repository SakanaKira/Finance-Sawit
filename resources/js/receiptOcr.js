const months = {
    januari:1, jan:1, februari:2, feb:2, maret:3, mar:3, april:4, apr:4,
    mei:5, juni:6, jun:6, juli:7, jul:7, agustus:8, agu:8, agt:8,
    september:9, sep:9, oktober:10, okt:10, november:11, nov:11, desember:12, des:12,
};

const units = 'kg|kilogram|g|gram|ton|sak|karung|liter|ltr|pcs|buah|unit|lusin|ikat|botol|pak|box|dus|lembar|meter';
const pad = value => String(value).padStart(2, '0');

function dateFromText(text) {
    const numeric = text.match(/\b(\d{1,2})[\/-](\d{1,2})[\/-](\d{4}|\d{2})\b/);
    const named = text.match(/\b(\d{1,2})\s+([a-z]+)\s+(\d{4})\b/i);
    let day, month, year;
    if (numeric) {
        [, day, month, year] = numeric.map(Number);
        if (year < 100) {
            year += 2000;
        }
    } else if (named && months[named[2].toLowerCase()]) {
        day = Number(named[1]);
        month = months[named[2].toLowerCase()];
        year = Number(named[3]);
    } else {
        return '';
    }
    const date = new Date(year, month - 1, day);
    return date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day
        ? `${year}-${pad(month)}-${pad(day)}` : '';
}

function rupiah(value) {
    const cleaned = value.replace(/(?:[.,]00)$/, '').replace(/\D/g, '');
    return cleaned ? Number(cleaned) : 0;
}

export function parseReceiptText(text) {
    const lines = text.split(/\r?\n/).map(line => line.trim()).filter(Boolean);
    const partyLine = lines.find(line => /^(?:nama pihak|supplier|pemasok|kepada|nama)\s*[:=-]/i.test(line));
    const company = lines.find(line => /^(?:PT\.?|CV\.?|UD\.?|Toko)\s+\S/i.test(line));
    const party = partyLine?.replace(/^[^:=\-]+[:=\-]\s*/, '').trim() || company || '';
    const totalLine = lines.findLast(line => /\b(?:grand\s*total|total(?:\s+(?:bayar|nota|jumlah))?|jumlah\s+total|nominal)\b/i.test(line) && !/sub\s*total/i.test(line));
    const totalMatch = totalLine?.match(/(?:rp\.?\s*)?([\d][\d.,]*)\s*$/i);
    const descriptionLine = lines.find(line => /^(?:keterangan|keperluan|uraian)\s*[:=-]/i.test(line));
    const lower = text.toLowerCase();
    const type = /kasbon\s+barang/.test(lower) ? 'Kasbon Barang'
        : /\bkasbon\b/.test(lower) ? 'Kasbon'
        : /\bpengeluaran\b/.test(lower) ? 'Pengeluaran'
        : /\bpemasukan\b/.test(lower) ? 'Pemasukan'
        : /\b(?:panen|tbs)\b/.test(lower) ? 'Panen'
        : /modal\s+masuk/.test(lower) ? 'Pemasukan'
        : /\b(?:belanja|pembelian|beli)\b/.test(lower) ? 'Pembelian' : '';
    const itemPattern = new RegExp(`^(.+?)\\s+(\\d+(?:[.,]\\d+)?)\\s*(${units})\\s+(?:rp\\.?\\s*)?([\\d][\\d.,]*)\\s*$`, 'i');
    const items = lines.flatMap(line => {
        const match = line.match(itemPattern);
        if (!match || /\b(?:total|jumlah|subtotal|tanggal)\b/i.test(match[1])) {
            return [];
        }
        return [{ name:match[1].replace(/^\d+[.)]?\s+/, '').trim(), quantity:Number(match[2].replace(',', '.')), unit:match[3], subtotal:rupiah(match[4]) }];
    });
    return {
        date:dateFromText(text), type, party,
        description:descriptionLine?.replace(/^[^:=\-]+[:=\-]\s*/, '').trim() || '',
        amount:totalMatch ? rupiah(totalMatch[1]) : 0,
        has_goods:items.length > 0, items,
    };
}

let scriptPromise;

function loadEngine() {
    if (window.Tesseract) {
        return Promise.resolve(window.Tesseract);
    }
    if (!scriptPromise) {
        scriptPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = '/ocr/tesseract.min.js';
            script.onload = () => resolve(window.Tesseract);
            script.onerror = () => { scriptPromise = null; script.remove(); reject(new Error('Mesin OCR gagal dimuat.')); };
            document.head.appendChild(script);
        });
    }
    return scriptPromise;
}

export async function readReceipt(image, onProgress) {
    const engine = await loadEngine();
    const worker = await engine.createWorker('ind', 1, {
        workerPath:'/ocr/worker.min.js',
        corePath:'/ocr/tesseract-core-lstm.wasm.js',
        langPath:'/ocr',
        workerBlobURL:false,
        logger:message => onProgress?.(message),
    });
    try {
        const result = await worker.recognize(image);
        return result.data.text;
    } finally {
        await worker.terminate();
    }
}
