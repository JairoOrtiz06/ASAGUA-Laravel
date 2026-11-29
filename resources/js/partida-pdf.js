import { AnnotationMode, getDocument, GlobalWorkerOptions } from 'pdfjs-dist/legacy/build/pdf.mjs';
import worker from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?url';

GlobalWorkerOptions.workerSrc = worker;

export async function abrirPdf(bytes, contenedor, vigente, registrarLimpieza) {
    const recursos = new URL(/* @vite-ignore */ '../pdf-recursos/', import.meta.url);
    const carga = getDocument({
        data: bytes,
        cMapUrl: new URL('cmaps/', recursos).href,
        cMapPacked: true,
        standardFontDataUrl: new URL('standard_fonts/', recursos).href,
        wasmUrl: new URL('wasm/', recursos).href,
        isEvalSupported: false,
        enableXfa: false,
        stopAtErrors: true,
        maxImageSize: 16000000,
    });
    let render;
    registrarLimpieza(() => {
        render?.cancel();
        void carga.destroy().catch(() => {});
    });
    const pdf = await carga.promise;
    if (!vigente()) return;

    const canvas = document.createElement('canvas');
    canvas.style.maxWidth = '100%';
    canvas.setAttribute('aria-label', 'Página del documento PDF');
    const navegacion = document.createElement('div');
    navegacion.className = 'actions';
    const anterior = document.createElement('button');
    const siguiente = document.createElement('button');
    const contador = document.createElement('span');
    anterior.type = siguiente.type = 'button';
    anterior.className = siguiente.className = 'button secondary';
    anterior.textContent = 'Página anterior';
    siguiente.textContent = 'Página siguiente';
    contador.setAttribute('role', 'status');
    navegacion.append(anterior, siguiente, contador);
    contenedor.append(navegacion, canvas);

    async function pagina(numero) {
        anterior.disabled = siguiente.disabled = true;
        const hoja = await pdf.getPage(numero);
        if (!vigente()) return;
        const original = hoja.getViewport({ scale: 1 });
        const viewport = hoja.getViewport({ scale: Math.min(1.5, 1600 / Math.max(original.width, original.height)) });
        canvas.width = Math.ceil(viewport.width);
        canvas.height = Math.ceil(viewport.height);
        render = hoja.render({ canvas, viewport, annotationMode: AnnotationMode.DISABLE });
        try {
            await render.promise;
        } finally {
            hoja.cleanup();
        }
        if (!vigente()) return;
        contador.textContent = 'Página ' + numero + ' de ' + pdf.numPages;
        anterior.disabled = numero <= 1;
        siguiente.disabled = numero >= pdf.numPages;
        anterior.onclick = () => navegar(numero - 1);
        siguiente.onclick = () => navegar(numero + 1);
    }

    function navegar(numero) {
        void pagina(numero).catch(() => {
            if (vigente()) contador.textContent = 'No se puede visualizar esta página del PDF.';
        });
    }

    await pagina(1);
}
