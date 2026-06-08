<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Firma PDF con AutoFirma</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .pdf-stage {
            position: relative;
            display: inline-block;
            border: 1px solid #dee2e6;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            cursor: crosshair;
            user-select: none;
        }
        .pdf-stage canvas { display: block; }
        .selection-box {
            position: absolute;
            border: 2px dashed #0d6efd;
            background: rgba(13, 110, 253, 0.12);
            pointer-events: none;
            display: none;
        }
        .step-card { border-left: 4px solid #0d6efd; }
        #logArea {
            font-family: ui-monospace, monospace;
            font-size: 0.85rem;
            max-height: 180px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="d-flex align-items-center gap-3 mb-4">
                <i class="bi bi-file-earmark-pdf-fill text-danger fs-1"></i>
                <div>
                    <h1 class="h3 mb-0">Firma PDF con AutoFirma</h1>
                    <p class="text-muted mb-0">Sube un PDF, selecciona la zona de firma y fírmalo con tu certificado digital de Windows.</p>
                </div>
            </div>

            <div class="alert alert-info d-flex align-items-start gap-2">
                <i class="bi bi-info-circle-fill mt-1"></i>
                <div>
                    <strong>Requisitos:</strong> AutoFirma instalado en tu PC Windows y certificado en el almacén de Windows.
                    La firma se realiza en tu equipo; el certificado no sale del navegador/AutoFirma.
                </div>
            </div>

            <!-- Paso 1: Subir -->
            <div class="card step-card mb-3">
                <div class="card-body">
                    <h2 class="h5">1. Subir PDF</h2>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-8">
                            <input type="file" class="form-control" id="pdfInput" accept="application/pdf,.pdf">
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-primary w-100" id="btnUpload" disabled>
                                <i class="bi bi-cloud-upload"></i> Subir PDF
                            </button>
                        </div>
                    </div>
                    <div id="uploadStatus" class="form-text mt-2"></div>
                </div>
            </div>

            <!-- Paso 2: Seleccionar zona -->
            <div class="card step-card mb-3" id="stepSelect" style="display:none;">
                <div class="card-body">
                    <h2 class="h5">2. Seleccionar zona de firma</h2>
                    <p class="text-muted small">Arrastra el ratón sobre el PDF para dibujar el rectángulo donde aparecerá la firma visible.</p>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label class="form-label" for="pageSelect">Página</label>
                            <select class="form-select" id="pageSelect"></select>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="zoomSelect">Zoom</label>
                            <select class="form-select" id="zoomSelect">
                                <option value="0.8">80%</option>
                                <option value="1" selected>100%</option>
                                <option value="1.25">125%</option>
                                <option value="1.5">150%</option>
                            </select>
                        </div>
                        <div class="col-sm-4 d-flex align-items-end">
                            <button type="button" class="btn btn-outline-secondary w-100" id="btnClearSelection">
                                <i class="bi bi-x-circle"></i> Limpiar selección
                            </button>
                        </div>
                    </div>
                    <div class="text-center overflow-auto" id="pdfContainer">
                        <div class="pdf-stage" id="pdfStage">
                            <canvas id="pdfCanvas"></canvas>
                            <div class="selection-box" id="selectionBox"></div>
                        </div>
                    </div>
                    <div id="coordsInfo" class="form-text mt-2 text-muted"></div>
                </div>
            </div>

            <!-- Paso 3: Firmar -->
            <div class="card step-card mb-3" id="stepSign" style="display:none;">
                <div class="card-body">
                    <h2 class="h5">3. Firmar y descargar</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="signReason">Motivo de la firma</label>
                            <input type="text" class="form-control" id="signReason" value="Firma digital del documento">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="signText">Texto visible en la firma</label>
                            <input type="text" class="form-control" id="signText"
                                   value="Firmado por $$SUBJECTCN$$ el $$SIGNDATE=dd/MM/yyyy$$">
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button type="button" class="btn btn-success btn-lg" id="btnSign" disabled>
                            <i class="bi bi-pen"></i> Firmar con AutoFirma
                        </button>
                        <a href="#" class="btn btn-outline-primary btn-lg d-none" id="btnDownload" download>
                            <i class="bi bi-download"></i> Descargar PDF firmado
                        </a>
                    </div>
                </div>
            </div>

            <!-- Log -->
            <div class="card">
                <div class="card-body">
                    <h2 class="h6">Registro de actividad</h2>
                    <pre id="logArea" class="bg-dark text-light p-3 rounded mb-0"></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@doncicuto/autoscript@1.1.0/autoscript.js"></script>
<script src="js/app.js" type="module"></script>
</body>
</html>
