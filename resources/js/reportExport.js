const xml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
    '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&apos;',
}[character])).replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, '');

const encoder = new TextEncoder();
const bytes = value => typeof value === 'string' ? encoder.encode(value) : value;
const declaration = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
const relationships = 'http://schemas.openxmlformats.org/package/2006/relationships';
const officeRelationships = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
const contentTypes = 'http://schemas.openxmlformats.org/package/2006/content-types';
const crcTable = Array.from({ length:256 }, (_, n) => {
    for (let i = 0; i < 8; i++) {
        n = n & 1 ? 0xedb88320 ^ (n >>> 1) : n >>> 1;
    }
    return n >>> 0;
});

function archive(files) {
    const parts = [];
    const directory = [];
    let offset = 0;
    let directorySize = 0;
    for (const [name, value] of Object.entries(files)) {
        const filename = bytes(name);
        const data = bytes(value);
        let crc = 0xffffffff;
        for (const byte of data) {
            crc = crcTable[(crc ^ byte) & 255] ^ (crc >>> 8);
        }
        crc = (crc ^ 0xffffffff) >>> 0;
        const local = new Uint8Array(30 + filename.length);
        const l = new DataView(local.buffer);
        l.setUint32(0, 0x04034b50, true);
        l.setUint16(4, 20, true);
        l.setUint32(14, crc, true);
        l.setUint32(18, data.length, true);
        l.setUint32(22, data.length, true);
        l.setUint16(26, filename.length, true);
        local.set(filename, 30);
        const central = new Uint8Array(46 + filename.length);
        const c = new DataView(central.buffer);
        c.setUint32(0, 0x02014b50, true);
        c.setUint16(4, 20, true);
        c.setUint16(6, 20, true);
        c.setUint32(16, crc, true);
        c.setUint32(20, data.length, true);
        c.setUint32(24, data.length, true);
        c.setUint16(28, filename.length, true);
        c.setUint32(42, offset, true);
        central.set(filename, 46);
        parts.push(local, data);
        directory.push(central);
        offset += local.length + data.length;
        directorySize += central.length;
    }
    const end = new Uint8Array(22);
    const e = new DataView(end.buffer);
    e.setUint32(0, 0x06054b50, true);
    e.setUint16(8, directory.length, true);
    e.setUint16(10, directory.length, true);
    e.setUint32(12, directorySize, true);
    e.setUint32(16, offset, true);
    return new Blob([...parts, ...directory, end]);
}

function rels(entries) {
    return declaration + `<Relationships xmlns="${relationships}">` + entries.map(([id, type, target]) =>
        `<Relationship Id="${id}" Type="${officeRelationships}/${type}" Target="${target}"/>`).join('') + '</Relationships>';
}

async function imageBytes(source) {
    const image = new Image();
    image.src = source;
    await image.decode();
    const canvas = document.createElement('canvas');
    const scale = Math.min(1, 1000 / Math.max(image.naturalWidth, image.naturalHeight));
    canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
    canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
    return { data:new Uint8Array(await blob.arrayBuffer()), width:canvas.width, height:canvas.height };
}

function lines(element) {
    return (element?.innerText || '').split('\n').map(line => line.trim()).filter(Boolean).join('\n');
}

export function notaPages(element) {
    return [...element.querySelectorAll('.report-sheet')].map(sheet => {
        const heading = lines(sheet.querySelector('.nota-paper-heading, .sheet-heading'));
        const cards = [...sheet.querySelectorAll('.paper-receipt')].map(card => ({
            text:lines(card), image:card.querySelector('img')?.src, role:'card', title:card.querySelector('h3')?.innerText,
            number:card.querySelector('.receipt-number-line')?.innerText, date:card.querySelector('.receipt-date-line')?.innerText,
        }));
        const signatures = [...sheet.querySelectorAll('.lpj-signatures > div')].map(cell => ({ text:lines(cell), role:'signature' }));
        const rows = heading ? [[{ text:heading, span:2, role:'heading' }]] : [];
        for (let i = 0; i < 4; i += 2) {
            rows.push([cards[i] || { text:'', role:'card' }, cards[i + 1] || { text:'', role:'card' }]);
        }
        if (signatures.length) {
            rows.push(signatures);
        }
        const footer = lines(sheet.querySelector('.sheet-footer'));
        if (footer) rows.push([{ text:footer, span:2, role:'footer' }]);
        return rows;
    });
}

export function financePages(sheet) {
    const heading = lines(sheet.querySelector('.lpj-heading'));
    const rows = [[{ text:heading, span:8, role:'heading' }]];
    for (const row of sheet.querySelectorAll('tr')) {
        rows.push([...row.cells].map(cell => {
            const text = lines(cell);
            const value = cell.classList.contains('right') && text ? Number(text.replace(/\./g, '').replace(',', '.')) : NaN;
            return { text, span:cell.colSpan, header:cell.tagName === 'TH', number:Number.isFinite(value) ? value : null };
        }));
    }
    return [rows];
}

const wordNamespace = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
const drawingNamespace = 'http://schemas.openxmlformats.org/drawingml/2006/main';
const sheetNamespace = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

function wordImage(id, image) {
    const scale = Math.min(2988000 / image.width, 2520000 / image.height);
    const width = Math.round(image.width * scale);
    const height = Math.round(image.height * scale);
    return `<w:p><w:r><w:drawing><wp:inline xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"><wp:extent cx="${width}" cy="${height}"/><wp:docPr id="${id}" name="Foto ${id}"/><a:graphic xmlns:a="${drawingNamespace}"><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:nvPicPr><pic:cNvPr id="${id}" name="Foto"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="rId${id}"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="${width}" cy="${height}"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>`;
}

function wordDocument(pages, images) {
    let body = '';
    const columns = Math.max(2, ...pages.flatMap(rows => rows.map(row => row.reduce((sum, cell) => sum + (cell.span || 1), 0))));
    const noteLayout = pages.some(rows => rows.some(row => row.some(cell => cell.role === 'card')));
    const width = noteLayout ? 11112 : columns > 2 ? 14500 : 9000;
    for (const [pageIndex, rows] of pages.entries()) {
        if (pageIndex) {
            body += '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
        }
        body += `<w:tbl><w:tblPr><w:tblW w:w="${width}" w:type="dxa"/><w:tblBorders>` +
            ['top','left','bottom','right','insideH','insideV'].map(side => `<w:${side} w:val="${noteLayout && side.startsWith('inside') ? 'dashed' : 'single'}" w:sz="4" w:color="9BAB9B"/>`).join('') +
            '</w:tblBorders></w:tblPr><w:tblGrid>' + `<w:gridCol w:w="${Math.floor(width / columns)}"/>`.repeat(columns) + '</w:tblGrid>';
        for (const [rowIndex, row] of rows.entries()) {
            const role = row[0]?.role;
            const height = ({ heading:850, card:noteLayout ? 5900 : 2400, signature:1250, footer:300 })[role];
            body += '<w:tr><w:trPr><w:cantSplit/>' + (height ? `<w:trHeight w:val="${height}" w:hRule="atLeast"/>` : '') + '</w:trPr>';
            for (const cell of row) {
                const span = cell.span || 1;
                const image = images.get(cell);
                const signature = cell.role === 'signature';
                body += `<w:tc><w:tcPr><w:tcW w:w="${Math.floor(width / columns) * span}" w:type="dxa"/>${span > 1 ? `<w:gridSpan w:val="${span}"/>` : ''}<w:vAlign w:val="top"/></w:tcPr>`;
                const leading = cell.role === 'card' && cell.date ? [cell.date, cell.number].filter(Boolean) : [];
                for (const line of leading) {
                    body += `<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:sz w:val="18"/>${line === cell.date ? '<w:b/>' : ''}</w:rPr><w:t>${xml(line)}</w:t></w:r></w:p>`;
                }
                if (image) {
                    body += wordImage(image.id, image).replace('<w:p>', '<w:p><w:pPr><w:jc w:val="center"/></w:pPr>');
                }
                const content = leading.length ? cell.text.split('\n').filter(line => !leading.includes(line)) : cell.text.split('\n');
                body += content.map((line, lineIndex) => {
                    const centered = cell.role === 'heading' || signature || cell.role === 'footer';
                    const spacing = signature && lineIndex === 1 ? 600 : noteLayout ? 0 : 60;
                    const bold = (cell.role === 'heading' && lineIndex === 0) || cell.header || line === cell.title || (signature && lineIndex === 1);
                    return `<w:p><w:pPr><w:spacing w:after="${noteLayout ? 20 : 60}" w:before="${spacing}"/>${centered ? '<w:jc w:val="center"/>' : ''}</w:pPr><w:r><w:rPr>${bold ? '<w:b/>' : ''}${noteLayout ? '<w:sz w:val="16"/>' : ''}</w:rPr><w:t xml:space="preserve">${xml(line)}</w:t></w:r></w:p>`;
                }).join('') + '</w:tc>';
            }
            body += '</w:tr>';
        }
        body += '</w:tbl>';
    }
    const pageSize = columns > 2 ? '<w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/>' : '<w:pgSz w:w="11906" w:h="16838"/>';
    const margin = noteLayout ? 397 : 720;
    return declaration + `<w:document xmlns:w="${wordNamespace}" xmlns:r="${officeRelationships}"><w:body>${body}<w:sectPr>${pageSize}<w:pgMar w:top="${margin}" w:right="${margin}" w:bottom="${margin}" w:left="${margin}"/></w:sectPr></w:body></w:document>`;
}

function columnName(index) {
    let name = '';
    for (let value = index + 1; value; value = Math.floor((value - 1) / 26)) {
        name = String.fromCharCode(65 + (value - 1) % 26) + name;
    }
    return name;
}

function excelRows(rows, images) {
    return rows.flatMap(row => {
        if (!row.some(cell => cell.role === 'card')) {
            return [row];
        }
        const result = [];
        if (row.some(cell => images.has(cell))) {
            result.push(row.map(cell => ({ ...cell, text:'', role:'photo', original:cell })));
        }
        const content = row.map(cell => cell.text.split('\n').filter(Boolean));
        const length = Math.max(1, ...content.map(parts => parts.length));
        for (let i = 0; i < length; i++) {
            result.push(row.map((cell, index) => ({
                text:content[index][i] || '', role:content[index][i] === cell.title ? 'cardTitle' : 'cardLine',
            })));
        }
        return result;
    });
}

function excelSheet(rows, images) {
    const expanded = excelRows(rows, images);
    const merges = [];
    const pictures = [];
    const content = expanded.map((row, rowIndex) => {
        let column = 0;
        const cells = row.map(cell => {
            const address = columnName(column) + (rowIndex + 1);
            const span = cell.span || 1;
            if (span > 1) {
                merges.push(`${address}:${columnName(column + span - 1)}${rowIndex + 1}`);
            }
            const image = images.get(cell.original || cell);
            if (image) {
                pictures.push({ ...image, column, row:rowIndex });
            }
            column += span;
            const style = ({ heading:3, cardLine:4, cardTitle:5, signature:6, footer:7, photo:4 })[cell.role] || (cell.number !== undefined && cell.number !== null ? 8 : cell.header ? 2 : 1);
            if (style === 8) {
                return `<c r="${address}" s="8"><v>${cell.number}</v></c>`;
            }
            const text = cell.role === 'signature' ? cell.text.replace('\n', '\n\n\n') : cell.text;
            return `<c r="${address}" s="${style}" t="inlineStr"><is><t xml:space="preserve">${xml(text)}</t></is></c>`;
        }).join('');
        const role = row[0]?.role;
        const height = role === 'photo' ? 85 : role === 'signature' ? 70 : role === 'heading' ? 60 : role === 'footer' ? 20 : role?.startsWith('card') ? 19 : Math.max(24, ...row.map(cell => cell.text.split('\n').length * 16 + 8));
        return `<row r="${rowIndex + 1}" ht="${Math.min(height, 409)}" customHeight="1">${cells}</row>`;
    }).join('');
    const columns = Math.max(2, ...rows.map(row => row.reduce((sum, cell) => sum + (cell.span || 1), 0)));
    return {
        xml:declaration + `<worksheet xmlns="${sheetNamespace}" xmlns:r="${officeRelationships}"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><sheetViews><sheetView showGridLines="0" workbookViewId="0"/></sheetViews><cols><col min="1" max="${columns}" width="${columns === 2 ? 48 : 22}" customWidth="1"/></cols><sheetData>${content}</sheetData>${merges.length ? `<mergeCells count="${merges.length}">${merges.map(range => `<mergeCell ref="${range}"/>`).join('')}</mergeCells>` : ''}<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.2" footer="0.2"/><pageSetup paperSize="9" orientation="${columns > 2 ? 'landscape' : 'portrait'}" fitToWidth="1" fitToHeight="1"/>${pictures.length ? '<drawing r:id="rId1"/>' : ''}</worksheet>`,
        pictures,
    };
}

function excelDrawing(pictures) {
    const anchors = pictures.map((picture, index) => {
        const width = Math.round(900000 * picture.width / Math.max(picture.width, picture.height));
        const height = Math.round(900000 * picture.height / Math.max(picture.width, picture.height));
        const offset = Math.max(0, Math.round((330 * 9525 - width) / 2));
        return `<xdr:oneCellAnchor><xdr:from><xdr:col>${picture.column}</xdr:col><xdr:colOff>${offset}</xdr:colOff><xdr:row>${picture.row}</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:ext cx="${width}" cy="${height}"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="${index + 1}" name="Foto"/><xdr:cNvPicPr/></xdr:nvPicPr><xdr:blipFill><a:blip r:embed="rId${index + 1}"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor>`;
    }).join('');
    return declaration + `<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="${drawingNamespace}" xmlns:r="${officeRelationships}">${anchors}</xdr:wsDr>`;
}


function formattedStyles() {
    const formats = [
        'numFmtId="0" fontId="0" fillId="0" borderId="0"',
        'numFmtId="0" fontId="0" fillId="0" borderId="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf',
        'numFmtId="0" fontId="1" fillId="2" borderId="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf',
        'numFmtId="0" fontId="1" fillId="0" borderId="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf',
        'numFmtId="0" fontId="0" fillId="0" borderId="2" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf',
        'numFmtId="0" fontId="1" fillId="0" borderId="2" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf',
        'numFmtId="0" fontId="0" fillId="0" borderId="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf',
        'numFmtId="0" fontId="0" fillId="0" borderId="0" applyAlignment="1"><alignment horizontal="right"/></xf',
        'numFmtId="4" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf',
    ];
    const xfs = formats.map(format => format.endsWith('</xf') ? '<xf ' + format + '>' : '<xf ' + format + '/>').join('');
    return declaration + `<styleSheet xmlns="${sheetNamespace}"><fonts count="2"><font><sz val="11"/><name val="Arial"/></font><font><b/><sz val="11"/><name val="Arial"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFDCEBD5"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="3"><border/><border><left style="thin"><color rgb="FF9BAB9B"/></left><right style="thin"><color rgb="FF9BAB9B"/></right><top style="thin"><color rgb="FF9BAB9B"/></top><bottom style="thin"><color rgb="FF9BAB9B"/></bottom></border><border><left style="thin"><color rgb="FF9BAB9B"/></left><right style="thin"><color rgb="FF9BAB9B"/></right><top/><bottom/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="${formats.length}">${xfs}</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>`;
}

export async function exportReport(pages, format, filename) {
    const images = new Map();
    for (const rows of pages) {
        for (const row of rows) {
            for (const cell of row) {
                if (cell.image) {
                    images.set(cell, { ...await imageBytes(cell.image), id:images.size + 1 });
                }
            }
        }
    }
    const files = {};
    const word = format === 'Word';
    const overrides = [];
    const addType = (path, type) => overrides.push(`<Override PartName="/${path}" ContentType="${type}"/>`);
    files['_rels/.rels'] = rels([['rId1', 'officeDocument', word ? 'word/document.xml' : 'xl/workbook.xml']]);
    if (word) {
        files['word/document.xml'] = wordDocument(pages, images);
        addType('word/document.xml', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml');
        if (images.size) {
            files['word/_rels/document.xml.rels'] = rels([...images.values()].map(image => [`rId${image.id}`, 'image', `media/image${image.id}.png`]));
        }
        for (const image of images.values()) {
            files[`word/media/image${image.id}.png`] = image.data;
        }
    } else {
        files['xl/workbook.xml'] = declaration + `<workbook xmlns="${sheetNamespace}" xmlns:r="${officeRelationships}"><sheets>${pages.map((_, index) => `<sheet name="Halaman ${index + 1}" sheetId="${index + 1}" r:id="rId${index + 1}"/>`).join('')}</sheets></workbook>`;
        addType('xl/workbook.xml', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml');
        files['xl/_rels/workbook.xml.rels'] = rels([...pages.map((_, index) => [`rId${index + 1}`, 'worksheet', `worksheets/sheet${index + 1}.xml`]), ['styles', 'styles', 'styles.xml']]);
        files['xl/styles.xml'] = formattedStyles();
        addType('xl/styles.xml', 'application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml');
        for (const [index, rows] of pages.entries()) {
            const sheet = excelSheet(rows, images);
            files[`xl/worksheets/sheet${index + 1}.xml`] = sheet.xml;
            addType(`xl/worksheets/sheet${index + 1}.xml`, 'application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml');
            if (sheet.pictures.length) {
                const drawing = index + 1;
                files[`xl/worksheets/_rels/sheet${drawing}.xml.rels`] = rels([['rId1', 'drawing', `../drawings/drawing${drawing}.xml`]]);
                files[`xl/drawings/drawing${drawing}.xml`] = excelDrawing(sheet.pictures);
                addType(`xl/drawings/drawing${drawing}.xml`, 'application/vnd.openxmlformats-officedocument.drawing+xml');
                files[`xl/drawings/_rels/drawing${drawing}.xml.rels`] = rels(sheet.pictures.map((image, i) => {
                    files[`xl/media/image${image.id}.png`] = image.data;
                    return [`rId${i + 1}`, 'image', `../media/image${image.id}.png`];
                }));
            }
        }
    }
    files['[Content_Types].xml'] = declaration + `<Types xmlns="${contentTypes}"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/>${overrides.join('')}</Types>`;
    const url = URL.createObjectURL(archive(files));
    const link = document.createElement('a');
    link.href = url;
    link.download = filename + (word ? '.docx' : '.xlsx');
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
