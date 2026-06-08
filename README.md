# FIRMA Certificado digital PDF

Aplicación web para subir un PDF, seleccionar visualmente la zona de firma y firmarlo con **AutoFirma** usando un certificado digital de Windows.

## Características

- Subida de PDF con PHP y AJAX
- Visor PDF en el navegador (PDF.js)
- Selección de rectángulo de firma visible arrastrando sobre el documento
- Firma PAdES con AutoFirma y certificado del almacén de Windows
- Guardado y descarga del PDF firmado

## Requisitos

- Servidor con PHP 8+
- [AutoFirma](https://firmaelectronica.gob.es/Home/Descargas.html) instalado en el PC del usuario
- Certificado digital en el almacén de Windows
- Navegador compatible (Chrome o Edge recomendados)

## Uso

1. Abre `index.php` en el navegador.
2. Sube un PDF.
3. Selecciona la página y dibuja el rectángulo de firma.
4. Pulsa **Firmar con AutoFirma** y elige tu certificado.
5. Descarga el PDF firmado.

## Estructura

```
firma_pdf/
├── index.php
├── config.php
├── api/
│   ├── upload.php
│   ├── save_signed.php
│   └── download.php
├── js/app.js
├── uploads/
└── signed/
```

## Licencia

Uso libre para proyectos propios.

Creado con [AITarea.com](https://aitarea.com)
