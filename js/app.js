import * as pdfjsLib from 'https://cdn.jsdelivr.net/npm/pdfjs-dist@4.8.69/build/pdf.min.mjs';

pdfjsLib.GlobalWorkerOptions.workerSrc =
    'https://cdn.jsdelivr.net/npm/pdfjs-dist@4.8.69/build/pdf.worker.min.mjs';

const state = {
    token: null,
    filename: 'documento.pdf',
    pdfBase64: null,
    pdfDoc: null,
    currentPage: 1,
    scale: 1,
    selection: null,
    pageSize: { width: 0, height: 0 },
    isDrawing: false,
    startX: 0,
    startY: 0,
};

const els = {
    pdfInput: document.getElementById('pdfInput'),
    btnUpload: document.getElementById('btnUpload'),
    uploadStatus: document.getElementById('uploadStatus'),
    stepSelect: document.getElementById('stepSelect'),
    stepSign: document.getElementById('stepSign'),
    pageSelect: document.getElementById('pageSelect'),
    zoomSelect: document.getElementById('zoomSelect'),
    pdfCanvas: document.getElementById('pdfCanvas'),
    pdfStage: document.getElementById('pdfStage'),
    selectionBox: document.getElementById('selectionBox'),
    coordsInfo: document.getElementById('coordsInfo'),
    btnClearSelection: document.getElementById('btnClearSelection'),
    btnSign: document.getElementById('btnSign'),
    btnDownload: document.getElementById('btnDownload'),
    signReason: document.getElementById('signReason'),
    signText: document.getElementById('signText'),
    logArea: document.getElementById('logArea'),
};

function log(message) {
    const time = new Date().toLocaleTimeString('es-ES');
    els.logArea.textContent += `[${time}] ${message}\n`;
    els.logArea.scrollTop = els.logArea.scrollHeight;
}

function setUploadStatus(message, type = 'muted') {
    els.uploadStatus.className = `form-text mt-2 text-${type}`;
    els.uploadStatus.textContent = message;
}

function enableSignButton() {
    els.btnSign.disabled = !(state.selection && state.pdfBase64);
}

function updateCoordsInfo() {
    if (!state.selection) {
        els.coordsInfo.textContent = 'Sin selección. Arrastra sobre el PDF para definir la zona.';
        return;
    }

    const s = state.selection;
    els.coordsInfo.textContent =
        `Página ${s.page} | Rectángulo PDF: ` +
        `(${Math.round(s.lowerLeftX)}, ${Math.round(s.lowerLeftY)}) → ` +
        `(${Math.round(s.upperRightX)}, ${Math.round(s.upperRightY)})`;
}

function showSelectionBox(rect) {
    const box = els.selectionBox;
    box.style.display = 'block';
    box.style.left = `${rect.left}px`;
    box.style.top = `${rect.top}px`;
    box.style.width = `${rect.width}px`;
    box.style.height = `${rect.height}px`;
}

function hideSelectionBox() {
    els.selectionBox.style.display = 'none';
    state.selection = null;
    enableSignButton();
    updateCoordsInfo();
}

function canvasToPdfCoords(rect, pageWidth, pageHeight, canvasWidth, canvasHeight) {
    const scaleX = pageWidth / canvasWidth;
    const scaleY = pageHeight / canvasHeight;

    const lowerLeftX = rect.left * scaleX;
    const upperRightX = (rect.left + rect.width) * scaleX;
    const lowerLeftY = pageHeight - (rect.top + rect.height) * scaleY;
    const upperRightY = pageHeight - rect.top * scaleY;

    return {
        lowerLeftX: Math.max(0, lowerLeftX),
        lowerLeftY: Math.max(0, lowerLeftY),
        upperRightX: Math.min(pageWidth, upperRightX),
        upperRightY: Math.min(pageHeight, upperRightY),
    };
}

async function renderPage(pageNum) {
    if (!state.pdfDoc) return;

    const page = await state.pdfDoc.getPage(pageNum);
    const viewport = page.getViewport({ scale: state.scale });
    const canvas = els.pdfCanvas;
    const ctx = canvas.getContext('2d');

    canvas.width = viewport.width;
    canvas.height = viewport.height;

    state.pageSize.width = viewport.width / state.scale;
    state.pageSize.height = viewport.height / state.scale;

    await page.render({ canvasContext: ctx, viewport }).promise;
    state.currentPage = pageNum;

    if (state.selection && state.selection.page === pageNum) {
        const s = state.selection;
        const scaleX = canvas.width / state.pageSize.width;
        const scaleY = canvas.height / state.pageSize.height;
        const top = canvas.height - s.upperRightY * scaleY;
        const left = s.lowerLeftX * scaleX;
        const width = (s.upperRightX - s.lowerLeftX) * scaleX;
        const height = (s.upperRightY - s.lowerLeftY) * scaleY;
        showSelectionBox({ left, top, width, height });
    } else {
        hideSelectionBox();
    }
}

async function loadPdfFromBase64(base64) {
    const binary = atob(base64);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }

    state.pdfDoc = await pdfjsLib.getDocument({ data: bytes }).promise;

    els.pageSelect.innerHTML = '';
    for (let i = 1; i <= state.pdfDoc.numPages; i++) {
        const opt = document.createElement('option');
        opt.value = String(i);
        opt.textContent = `Página ${i}`;
        els.pageSelect.appendChild(opt);
    }

    await renderPage(1);
    els.stepSelect.style.display = 'block';
    els.stepSign.style.display = 'block';
}

function setupSelectionEvents() {
    const stage = els.pdfStage;

    stage.addEventListener('mousedown', (e) => {
        if (!state.pdfDoc) return;
        const rect = stage.getBoundingClientRect();
        state.isDrawing = true;
        state.startX = e.clientX - rect.left;
        state.startY = e.clientY - rect.top;
        showSelectionBox({ left: state.startX, top: state.startY, width: 0, height: 0 });
    });

    stage.addEventListener('mousemove', (e) => {
        if (!state.isDrawing) return;
        const rect = stage.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        const left = Math.min(state.startX, x);
        const top = Math.min(state.startY, y);
        const width = Math.abs(x - state.startX);
        const height = Math.abs(y - state.startY);
        showSelectionBox({ left, top, width, height });
    });

    const finishSelection = (e) => {
        if (!state.isDrawing) return;
        state.isDrawing = false;

        const rect = stage.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        const left = Math.min(state.startX, x);
        const top = Math.min(state.startY, y);
        const width = Math.abs(x - state.startX);
        const height = Math.abs(y - state.startY);

        if (width < 10 || height < 10) {
            hideSelectionBox();
            return;
        }

        const canvas = els.pdfCanvas;
        const pdfCoords = canvasToPdfCoords(
            { left, top, width, height },
            state.pageSize.width,
            state.pageSize.height,
            canvas.width,
            canvas.height
        );

        state.selection = {
            page: state.currentPage,
            ...pdfCoords,
        };

        enableSignButton();
        updateCoordsInfo();
        log(`Zona de firma definida en página ${state.currentPage}.`);
    };

    stage.addEventListener('mouseup', finishSelection);
    stage.addEventListener('mouseleave', (e) => {
        if (state.isDrawing) finishSelection(e);
    });
}

function buildExtraParams() {
    const s = state.selection;
    const reason = els.signReason.value.trim() || 'Firma digital';
    const layer2Text = els.signText.value.trim() ||
        'Firmado por $$SUBJECTCN$$ el $$SIGNDATE=dd/MM/yyyy$$';

    return [
        `signaturePositionOnPageLowerLeftX=${Math.round(s.lowerLeftX)}`,
        `signaturePositionOnPageLowerLeftY=${Math.round(s.lowerLeftY)}`,
        `signaturePositionOnPageUpperRightX=${Math.round(s.upperRightX)}`,
        `signaturePositionOnPageUpperRightY=${Math.round(s.upperRightY)}`,
        `signaturePage=${s.page}`,
        `signingReason=${reason}`,
        `layer2Text=${layer2Text}`,
        'layer2FontSize=8',
        'layer2FontFamily=1',
    ].join('\n');
}

function signWithAutoFirma() {
    if (!state.pdfBase64 || !state.selection) {
        log('ERROR: Falta PDF o zona de firma.');
        return;
    }

    const extraParams = buildExtraParams();
    log('Iniciando firma con AutoFirma...');
    els.btnSign.disabled = true;

    try {
        AutoScript.sign(
            state.pdfBase64,
            'SHA256withRSA',
            'PAdES',
            extraParams,
            async (signedBase64) => {
                log('Firma completada correctamente.');
                try {
                    const response = await fetch('api/save_signed.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            token: state.token,
                            signedBase64,
                            filename: state.filename.replace(/\.pdf$/i, '') + '_firmado.pdf',
                        }),
                    });
                    const data = await response.json();
                    if (!data.success) {
                        throw new Error(data.message || 'Error al guardar en servidor.');
                    }

                    els.btnDownload.href = data.downloadUrl;
                    els.btnDownload.classList.remove('d-none');
                    log('PDF firmado guardado en el servidor. Ya puedes descargarlo.');

                    AutoScript.saveDataToFile(
                        signedBase64,
                        'Guardar PDF firmado',
                        state.filename.replace(/\.pdf$/i, '') + '_firmado.pdf',
                        null,
                        null,
                        () => log('También puedes guardarlo localmente desde AutoFirma.'),
                        (type, msg) => log(`Aviso al guardar local: ${type} - ${msg}`)
                    );
                } catch (err) {
                    log(`ERROR al guardar: ${err.message}`);
                } finally {
                    els.btnSign.disabled = false;
                }
            },
            (type, message) => {
                log(`ERROR AutoFirma (${type}): ${message}`);
                els.btnSign.disabled = false;
            }
        );
    } catch (err) {
        log(`ERROR: ${err.message}`);
        els.btnSign.disabled = false;
    }
}

function initAutoFirma() {
  if (typeof AutoScript === 'undefined') {
    log('ERROR: No se cargó la librería AutoScript.');
    return;
  }

  try {
    AutoScript.cargarAppAfirma();
    log('AutoFirma: cliente cargado. Asegúrate de tener AutoFirma instalado en Windows.');
  } catch (err) {
    log(`AutoFirma: ${err.message}`);
  }
}

els.pdfInput.addEventListener('change', () => {
    els.btnUpload.disabled = !els.pdfInput.files?.length;
});

els.btnUpload.addEventListener('click', async () => {
    const file = els.pdfInput.files?.[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('pdf', file);

    els.btnUpload.disabled = true;
    setUploadStatus('Subiendo PDF...', 'primary');
    log(`Subiendo: ${file.name}`);

    try {
        const response = await fetch('api/upload.php', { method: 'POST', body: formData });
        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Error al subir.');
        }

        state.token = data.token;
        state.filename = data.filename;
        state.pdfBase64 = data.pdfBase64;

        setUploadStatus(`PDF subido: ${data.filename} (${(data.size / 1024).toFixed(1)} KB)`, 'success');
        log('PDF subido correctamente. Selecciona la zona de firma.');

        await loadPdfFromBase64(data.pdfBase64);
    } catch (err) {
        setUploadStatus(err.message, 'danger');
        log(`ERROR: ${err.message}`);
    } finally {
        els.btnUpload.disabled = false;
    }
});

els.pageSelect.addEventListener('change', async () => {
    const page = parseInt(els.pageSelect.value, 10);
    hideSelectionBox();
    await renderPage(page);
});

els.zoomSelect.addEventListener('change', async () => {
    state.scale = parseFloat(els.zoomSelect.value);
    hideSelectionBox();
    await renderPage(state.currentPage);
});

els.btnClearSelection.addEventListener('click', () => {
    hideSelectionBox();
    log('Selección eliminada.');
});

els.btnSign.addEventListener('click', signWithAutoFirma);

setupSelectionEvents();
initAutoFirma();
