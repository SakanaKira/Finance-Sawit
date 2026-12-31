const clamp = value => Math.max(0, Math.min(255, Math.round(value)));

function findPaperCorners(canvas) {
    const sample = document.createElement('canvas');
    const scale = Math.min(1, 360 / Math.max(canvas.width, canvas.height));
    sample.width = Math.max(1, Math.round(canvas.width * scale));
    sample.height = Math.max(1, Math.round(canvas.height * scale));
    const context = sample.getContext('2d', { willReadFrequently:true });
    context.drawImage(canvas, 0, 0, sample.width, sample.height);
    const { data } = context.getImageData(0, 0, sample.width, sample.height);
    const count = sample.width * sample.height;
    const gray = new Uint8Array(count);
    const histogram = new Uint32Array(256);
    let total = 0;
    for (let i = 0; i < count; i++) {
        gray[i] = clamp(0.299 * data[4*i] + 0.587 * data[4*i+1] + 0.114 * data[4*i+2]);
        histogram[gray[i]]++;
        total += gray[i];
    }
    let weight = 0, sum = 0, best = 0, threshold = 0;
    for (let value = 0; value < 255; value++) {
        weight += histogram[value];
        sum += value * histogram[value];
        if (!weight || weight === count) continue;
        const variance = weight * (count - weight) * (sum / weight - (total - sum) / (count - weight)) ** 2;
        if (variance > best) { best = variance; threshold = value; }
    }
    const visited = new Uint8Array(count);
    const queue = new Int32Array(count);
    let largest = [];
    const width = sample.width;
    for (let start = 0; start < count; start++) {
        if (visited[start] || gray[start] <= threshold) continue;
        let head = 0, tail = 1;
        queue[0] = start;
        visited[start] = 1;
        const component = [];
        while (head < tail) {
            const index = queue[head++];
            component.push(index);
            const x = index % width;
            const neighbors = [x ? index-1 : -1, x < width-1 ? index+1 : -1, index-width, index+width];
            for (const next of neighbors) {
                if (next < 0 || next >= count || visited[next] || gray[next] <= threshold) continue;
                visited[next] = 1;
                queue[tail++] = next;
            }
        }
        if (component.length > largest.length) largest = component;
    }
    if (largest.length < count * 0.18 || largest.length > count * 0.94) return null;
    const corners = [null, null, null, null];
    const scores = [Infinity, -Infinity, -Infinity, Infinity];
    for (const index of largest) {
        const x = index % width, y = Math.floor(index / width);
        const values = [x+y, x-y, x+y, x-y];
        for (let k = 0; k < 4; k++) {
            if ((k === 0 || k === 3) ? values[k] < scores[k] : values[k] > scores[k]) {
                scores[k] = values[k];
                corners[k] = { x:x / (width-1), y:y / (sample.height-1) };
            }
        }
    }
    const cross = (a, b, c) => (b.x-a.x)*(c.y-b.y) - (b.y-a.y)*(c.x-b.x);
    if (corners.some((p, i) => !p || cross(p, corners[(i+1)%4], corners[(i+2)%4]) < 0.015)) return null;
    return corners;
}

function straighten(canvas, corners) {
    const points = corners.map(p => ({ x:p.x * (canvas.width-1), y:p.y * (canvas.height-1) }));
    const [a,b,c,d] = points;
    const distance = (p,q) => Math.hypot(p.x-q.x, p.y-q.y);
    const width = Math.max(2, Math.round(Math.max(distance(a,b), distance(d,c))));
    const height = Math.max(2, Math.round(Math.max(distance(a,d), distance(b,c))));
    const dx1 = b.x-c.x, dx2 = d.x-c.x, dx3 = a.x-b.x+c.x-d.x;
    const dy1 = b.y-c.y, dy2 = d.y-c.y, dy3 = a.y-b.y+c.y-d.y;
    const determinant = dx1*dy2-dx2*dy1;
    const g = Math.abs(determinant) < 0.001 ? 0 : (dx3*dy2-dx2*dy3)/determinant;
    const h = Math.abs(determinant) < 0.001 ? 0 : (dx1*dy3-dx3*dy1)/determinant;
    const source = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
    const result = document.createElement('canvas');
    result.width = width;
    result.height = height;
    const context = result.getContext('2d');
    const output = context.createImageData(width, height);
    for (let y = 0; y < height; y++) {
        const v = y / (height-1);
        for (let x = 0; x < width; x++) {
            const u = x / (width-1), denominator = g*u+h*v+1;
            const sx = Math.max(0, Math.min(canvas.width-1, ((b.x-a.x+g*b.x)*u+(d.x-a.x+h*d.x)*v+a.x)/denominator));
            const sy = Math.max(0, Math.min(canvas.height-1, ((b.y-a.y+g*b.y)*u+(d.y-a.y+h*d.y)*v+a.y)/denominator));
            const x0 = Math.floor(sx), y0 = Math.floor(sy), x1 = Math.min(x0+1, canvas.width-1), y1 = Math.min(y0+1, canvas.height-1);
            const fx = sx-x0, fy = sy-y0, target = 4*(y*width+x);
            for (let channel = 0; channel < 3; channel++) {
                output.data[target+channel] = (1-fy)*((1-fx)*source[4*(y0*canvas.width+x0)+channel]+fx*source[4*(y0*canvas.width+x1)+channel])
                    + fy*((1-fx)*source[4*(y1*canvas.width+x0)+channel]+fx*source[4*(y1*canvas.width+x1)+channel]);
            }
            output.data[target+3] = 255;
        }
    }
    context.putImageData(output, 0, 0);
    return result;
}

function enhance(canvas) {
    const context = canvas.getContext('2d', { willReadFrequently:true });
    const width = canvas.width, height = canvas.height, count = width*height;
    const pixels = context.getImageData(0, 0, width, height);
    const gray = new Uint8Array(count);
    for (let i = 0; i < count; i++) gray[i] = clamp(0.299*pixels.data[4*i]+0.587*pixels.data[4*i+1]+0.114*pixels.data[4*i+2]);
    const tilesX = Math.min(8, width), tilesY = Math.min(8, height);
    const maps = [];
    for (let ty = 0; ty < tilesY; ty++) {
        for (let tx = 0; tx < tilesX; tx++) {
            const x0 = Math.floor(tx*width/tilesX), x1 = Math.floor((tx+1)*width/tilesX);
            const y0 = Math.floor(ty*height/tilesY), y1 = Math.floor((ty+1)*height/tilesY);
            const histogram = new Uint32Array(256);
            for (let y = y0; y < y1; y++) for (let x = x0; x < x1; x++) histogram[gray[y*width+x]]++;
            const size = (x1-x0)*(y1-y0), limit = Math.max(1, Math.floor(2*size/256));
            let excess = 0;
            for (let k = 0; k < 256; k++) {
                if (histogram[k] > limit) { excess += histogram[k]-limit; histogram[k] = limit; }
            }
            const map = new Uint8Array(256);
            let cumulative = 0;
            for (let k = 0; k < 256; k++) {
                cumulative += histogram[k]+Math.floor(excess/256)+(k < excess%256 ? 1 : 0);
                map[k] = clamp(255*cumulative/size);
            }
            maps.push(map);
        }
    }
    const local = new Uint8Array(count);
    for (let y = 0; y < height; y++) {
        const gy = Math.max(0, Math.min(tilesY-1, (y+0.5)*tilesY/height-0.5));
        const y0 = Math.floor(gy), y1 = Math.min(y0+1, tilesY-1), fy = gy-y0;
        for (let x = 0; x < width; x++) {
            const gx = Math.max(0, Math.min(tilesX-1, (x+0.5)*tilesX/width-0.5));
            const x0 = Math.floor(gx), x1 = Math.min(x0+1, tilesX-1), fx = gx-x0;
            const i = y*width+x, value = gray[i];
            local[i] = clamp((1-fy)*((1-fx)*maps[y0*tilesX+x0][value]+fx*maps[y0*tilesX+x1][value])
                + fy*((1-fx)*maps[y1*tilesX+x0][value]+fx*maps[y1*tilesX+x1][value]));
        }
    }
    const smooth = local.slice();
    const neighbors = new Uint8Array(9);
    for (let y = 1; y < height-1; y++) for (let x = 1; x < width-1; x++) {
        let n = 0;
        for (let dy = -1; dy <= 1; dy++) for (let dx = -1; dx <= 1; dx++) neighbors[n++] = local[(y+dy)*width+x+dx];
        neighbors.sort();
        smooth[y*width+x] = neighbors[4];
    }
    const sharp = smooth.slice();
    for (let y = 1; y < height-1; y++) for (let x = 1; x < width-1; x++) {
        const i = y*width+x;
        sharp[i] = clamp(smooth[i]+0.45*(smooth[i]-(smooth[i-1]+smooth[i+1]+smooth[i-width]+smooth[i+width])/4));
    }
    for (let i = 0; i < count; i++) {
        pixels.data[4*i] = pixels.data[4*i+1] = pixels.data[4*i+2] = sharp[i];
        pixels.data[4*i+3] = 255;
    }
    context.putImageData(pixels, 0, 0);
    return sharp;
}

function threshold(canvas, gray) {
    const width = canvas.width, height = canvas.height, stride = width+1;
    const integral = new Float64Array(stride*(height+1));
    for (let y = 0; y < height; y++) {
        let sum = 0;
        for (let x = 0; x < width; x++) {
            sum += gray[y*width+x];
            integral[(y+1)*stride+x+1] = integral[y*stride+x+1]+sum;
        }
    }
    const context = canvas.getContext('2d');
    const pixels = context.createImageData(width, height);
    const radius = Math.max(8, Math.round(Math.min(width,height)/60));
    for (let y = 0; y < height; y++) for (let x = 0; x < width; x++) {
        const x0 = Math.max(0,x-radius), x1 = Math.min(width,x+radius+1);
        const y0 = Math.max(0,y-radius), y1 = Math.min(height,y+radius+1);
        const sum = integral[y1*stride+x1]-integral[y0*stride+x1]-integral[y1*stride+x0]+integral[y0*stride+x0];
        const value = gray[y*width+x] < sum/((x1-x0)*(y1-y0))-10 ? 0 : 255;
        const i = 4*(y*width+x);
        pixels.data[i] = pixels.data[i+1] = pixels.data[i+2] = value;
        pixels.data[i+3] = 255;
    }
    context.putImageData(pixels, 0, 0);
}

function asFile(canvas, name) {
    return new Promise((resolve, reject) => canvas.toBlob(blob => blob
        ? resolve(new File([blob], name, { type:'image/jpeg' }))
        : reject(new Error('Gagal memperjelas foto.')), 'image/jpeg', 0.95));
}

export async function preprocessReceipt(file) {
    const bitmap = await createImageBitmap(file);
    try {
        const scale = Math.min(1.5, 2200/Math.max(bitmap.width, bitmap.height), Math.max(1,1400/Math.max(bitmap.width, bitmap.height)));
        let canvas = document.createElement('canvas');
        canvas.width = Math.max(2, Math.round(bitmap.width*scale));
        canvas.height = Math.max(2, Math.round(bitmap.height*scale));
        const context = canvas.getContext('2d', { willReadFrequently:true });
        context.fillStyle = 'white';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const corners = findPaperCorners(canvas);
        if (corners) canvas = straighten(canvas, corners);
        const gray = enhance(canvas);
        const enhanced = await asFile(canvas, 'nota-jelas.jpg');
        threshold(canvas, gray);
        const binary = await asFile(canvas, 'nota-hitam-putih.jpg');
        return { enhanced, binary, corrected:Boolean(corners) };
    } finally {
        bitmap.close();
    }
}
