(() => {
    const visorPdfUrl = document.currentScript?.dataset.visorPdf;
    const estados = new WeakMap();
    const formatos = ['application/pdf', 'image/png', 'image/jpeg'];

    function limpiar(panel) {
        if (!estados.has(panel)) estados.set(panel, { version: 0, verificado: false });
        const estado = estados.get(panel);
        estado.version++;
        estado.peticion?.abort();
        estado.limpiarPdf?.();
        estado.limpiarPdf = null;
        if (estado.blob) URL.revokeObjectURL(estado.blob);
        estado.blob = null;
        panel.querySelector('[data-preview-contenido]').replaceChildren();
        return estado;
    }

    function abrir(panel, visible) {
        panel.querySelector('[data-preview-cuerpo]').hidden = !visible;
        const boton = panel.querySelector('[data-ver-preview]');
        boton.setAttribute('aria-expanded', String(visible));
        boton.textContent = visible ? 'Cerrar vista previa' : 'Vista previa';
    }

    async function formatoLocal(archivo) {
        const inicio = new Uint8Array(await archivo.slice(0, 16).arrayBuffer());
        const final = new Uint8Array(await archivo.slice(-1024).arrayBuffer());
        const texto = new TextDecoder();
        if (/^%PDF-[12]\.\d[\r\n]/.test(texto.decode(inicio))
            && /startxref\s+\d+\s+%%EOF\s*$/.test(texto.decode(final))) return formatos[0];
        if ([137, 80, 78, 71, 13, 10, 26, 10].every((byte, i) => inicio[i] === byte)
            && [0, 0, 0, 0, 73, 69, 78, 68, 174, 66, 96, 130].every((byte, i) => final[final.length - 12 + i] === byte)) return formatos[1];
        if (inicio[0] === 255 && inicio[1] === 216 && final.at(-2) === 255 && final.at(-1) === 217) return formatos[2];
        return null;
    }

    async function mostrar(panel, archivo, url, mime, estado, vigente) {
        const contenido = panel.querySelector('[data-preview-contenido]');
        if (mime === formatos[0]) {
            if (!visorPdfUrl) throw new Error('El visor PDF no está disponible.');
            const { abrirPdf } = await import(visorPdfUrl);
            let bytes;
            if (archivo) {
                bytes = await archivo.arrayBuffer();
            } else {
                const respuesta = await fetch(url, { signal: estado.peticion.signal });
                if (!respuesta.ok) throw new Error('El PDF no está disponible.');
                bytes = await respuesta.arrayBuffer();
            }
            if (vigente()) await abrirPdf(bytes, contenido, vigente, limpiar => { estado.limpiarPdf = limpiar; });
            return;
        }

        const imagen = document.createElement('img');
        imagen.alt = 'Vista previa del comprobante';
        imagen.style.maxWidth = '100%';
        imagen.src = url;
        await imagen.decode();
        if (vigente()) contenido.append(imagen);
    }

    async function vista(panel, visible) {
        const estado = limpiar(panel);
        const version = estado.version;
        const vigente = () => version === estado.version;
        const documento = panel.closest('[data-documento]');
        const modo = documento?.querySelector('[data-modo]').value;
        const archivo = modo === 'nuevo' ? documento.querySelector('[data-archivo]').files[0] : null;
        const url = panel.dataset.previewUrl || (modo === 'existente' ? documento.querySelector('[data-existente]')?.selectedOptions[0]?.dataset.preview : null);
        estado.verificado = false;
        panel.querySelector('[data-ver-preview]').hidden = !archivo && !url;
        abrir(panel, Boolean(visible && (archivo || url)));
        const aviso = panel.querySelector('[data-preview-estado]');
        aviso.textContent = '';

        try {
            if (archivo) {
                const mime = archivo.size <= 40000000 ? await formatoLocal(archivo) : null;
                if (version !== estado.version) return;
                aviso.textContent = [archivo.name, archivo.size.toLocaleString('es') + ' bytes', mime ?? 'Formato inválido, dañado o superior a 40 MB'].join(' · ');
                estado.verificado = Boolean(mime);
                if (mime && visible) {
                    if (mime !== formatos[0]) estado.blob = URL.createObjectURL(new Blob([archivo], { type: mime }));
                    await mostrar(panel, archivo, estado.blob, mime, estado, vigente);
                }
            } else if (url) {
                aviso.textContent = 'Verificando respaldo…';
                estado.peticion = new AbortController();
                const respuesta = await fetch(url, { headers: { Accept: 'application/json' }, signal: estado.peticion.signal });
                if (!respuesta.ok) throw new Error();
                const datos = await respuesta.json();
                if (version !== estado.version) return;
                aviso.textContent = [datos.nombre, datos.tipo, datos.fecha, datos.descripcion, datos.mensaje].filter(Boolean).join(' · ');
                estado.verificado = formatos.includes(datos.mime) && Boolean(datos.url);
                if (estado.verificado && visible) await mostrar(panel, null, datos.url, datos.mime, estado, vigente);
            }
        } catch (error) {
            if (vigente() && error.name !== 'AbortError') {
                estado.verificado = false;
                panel.querySelector('[data-preview-contenido]').replaceChildren();
                aviso.textContent = error.message === 'El visor PDF no está disponible.' ? error.message
                    : 'No se puede visualizar el documento. Puede estar dañado, protegido con contraseña o fuera de los formatos admitidos.';
            }
        } finally {
            if (version === estado.version) resumen(panel.closest('[data-partida-form]'));
        }
    }

    function actualizarDocumento(documento, visible = true) {
        const modo = documento.querySelector('[data-modo]').value;
        const esperaArchivo = documento.querySelector('[data-espera-archivo]');
        if (esperaArchivo) esperaArchivo.value = documento.querySelector('[data-archivo]').files.length ? '1' : '0';
        documento.querySelectorAll('[data-grupo]').forEach(grupo => {
            grupo.disabled = grupo.hidden = grupo.dataset.grupo !== modo;
        });
        vista(documento.querySelector('[data-preview-panel]'), visible);
    }

    function centavos(valor) {
        if (!/^\d{1,16}(?:\.\d{1,2})?$/.test(valor)) return null;
        const [entero, decimal = ''] = valor.split('.');
        return BigInt(entero) * 100n + BigInt(decimal.padEnd(2, '0'));
    }

    function dinero(importe) {
        return '$' + (importe / 100n).toLocaleString('en-US') + '.' + String(importe % 100n).padStart(2, '0');
    }

    function resumen(formulario) {
        if (!formulario?.querySelector('[data-estado]')) return;
        let debe = 0n;
        let haber = 0n;
        const filas = [...formulario.querySelectorAll('[data-movimiento]')];
        const fecha = formulario.elements.fecha.value;
        const fechaCerrada = Boolean(fecha && formulario.dataset.cierre && fecha <= formulario.dataset.cierre);
        const incompletaAjuste = formulario.elements.tipo && (!formulario.elements.tipo.value
            || !formulario.elements.concepto.value.trim() || !formulario.elements.periodo_inicio.value
            || !formulario.elements.periodo_fin.value || fecha < formulario.elements.periodo_inicio.value
            || fecha > formulario.elements.periodo_fin.value);
        let incompleta = filas.length < 2 || !fecha || fechaCerrada || incompletaAjuste;
        for (const fila of filas) {
            const d = centavos(fila.querySelector('[data-importe="debe"]').value || '0');
            const h = centavos(fila.querySelector('[data-importe="haber"]').value || '0');
            const cuenta = fila.querySelector('.cuenta').selectedOptions[0];
            incompleta ||= d === null || h === null || Boolean(d) === Boolean(h) || !cuenta?.dataset.nombre;
            debe += d ?? 0n;
            haber += h ?? 0n;
        }
        const respaldo = [...formulario.querySelectorAll('[data-documento]')].some(documento => {
            const modo = documento.querySelector('[data-modo]').value;
            return estados.get(documento.querySelector('[data-preview-panel]'))?.verificado
                && (modo === 'existente' || (modo === 'nuevo' && documento.querySelector('[data-nombre]').value.trim()
                    && documento.querySelector('[data-tipo]').value.trim()));
        });
        const diferencia = debe >= haber ? debe - haber : haber - debe;
        const estado = incompleta ? 'Incompleta' : diferencia > 0n ? 'Descuadrada' : respaldo ? 'Cuadrada' : 'Incompleta';
        formulario.querySelector('[data-resumen-partida]').toggleAttribute('data-resumen-cuadrada', estado === 'Cuadrada');
        formulario.querySelector('[data-total-debe]').textContent = dinero(debe);
        formulario.querySelector('[data-total-haber]').textContent = dinero(haber);
        formulario.querySelector('[data-diferencia]').textContent = dinero(diferencia);
        formulario.querySelector('[data-estado]').textContent = estado;
        formulario.querySelector('[data-mensaje]').textContent = incompleta
            ? (fechaCerrada ? 'La fecha pertenece a un período cerrado.'
                : incompletaAjuste ? 'Complete los datos del ajuste y revise su período.'
                    : 'Complete la fecha, las cuentas y los importes de al menos dos movimientos.')
            : diferencia > 0n ? 'La partida está descuadrada. Existe una diferencia de ' + dinero(diferencia) + ' entre Debe y Haber.'
                : 'Los totales del Debe y Haber coinciden.' + (respaldo ? '' : ' Falta un respaldo digital para contabilizar.');
    }

    function agregar(formulario, tipo) {
        const contenedor = formulario.querySelector(tipo === 'movimiento' ? '[data-movimientos]' : '[data-documentos-partida]');
        const indices = [...contenedor.querySelectorAll('input[name], select[name]')]
            .map(control => Number(control.name.match(/\[(\d+)\]/)?.[1] ?? -1));
        const indice = Math.max(-1, ...indices) + 1;
        const plantilla = formulario.querySelector('[data-' + tipo + '-plantilla]').innerHTML;
        contenedor.insertAdjacentHTML('beforeend', plantilla.replaceAll('__INDEX__', indice));
        const nuevo = contenedor.lastElementChild;
        nuevo.querySelector('select')?.focus();
        const documento = nuevo.matches('[data-documento]') ? nuevo : nuevo.querySelector('[data-documento]');
        if (documento) actualizarDocumento(documento, false);
        resumen(formulario);
    }

    document.addEventListener('click', evento => {
        const boton = evento.target.closest('button');
        if (!boton) return;
        const formulario = boton.closest('[data-partida-form]');
        const documento = boton.closest('[data-documento]');
        if (boton.matches('[data-ver-preview]')) {
            const panel = boton.closest('[data-preview-panel]');
            if (boton.getAttribute('aria-expanded') === 'true') {
                limpiar(panel);
                abrir(panel, false);
            } else vista(panel, true);
        } else if (boton.matches('[data-quitar-archivo]')) {
            documento.querySelector('[data-archivo]').value = '';
            actualizarDocumento(documento);
        } else if (boton.matches('[data-agregar-movimiento], [data-agregar-documento]')) {
            agregar(formulario, boton.hasAttribute('data-agregar-movimiento') ? 'movimiento' : 'documento');
        } else if (boton.matches('[data-quitar-documento], [data-quitar-movimiento]')) {
            const tipo = boton.hasAttribute('data-quitar-documento') ? 'documento' : 'movimiento';
            const elemento = tipo === 'documento' ? documento : boton.closest('[data-movimiento]');
            elemento.querySelectorAll('[data-preview-panel]').forEach(limpiar);
            elemento.remove();
            formulario.querySelector('[data-agregar-' + tipo + ']')?.focus();
            resumen(formulario);
        }
    });

    document.addEventListener('input', evento => {
        const control = evento.target;
        if (control.matches('[data-importe]') && centavos(control.value) > 0n) {
            const lado = control.dataset.importe === 'debe' ? 'haber' : 'debe';
            const otro = control.closest('[data-movimiento]').querySelector('[data-importe="' + lado + '"]');
            if (centavos(otro.value) > 0n) {
                const aviso = control.closest('[data-partida-form]').querySelector('[data-cambio-lado]');
                aviso.textContent = 'Se puso en cero el ' + (lado === 'debe' ? 'Debe' : 'Haber') + ' de este movimiento.';
            }
            otro.value = '0.00';
        }
        resumen(control.closest('[data-partida-form]'));
    });

    document.addEventListener('change', evento => {
        const control = evento.target;
        if (control.matches('[data-modo], [data-existente], [data-archivo]')) {
            actualizarDocumento(control.closest('[data-documento]'));
        } else if (control.matches('[data-importe]')) {
            const importe = centavos(control.value);
            if (importe !== null) control.value = String(importe / 100n) + '.' + String(importe % 100n).padStart(2, '0');
        } else if (control.matches('.cuenta')) {
            const descripcion = control.closest('[data-movimiento]').querySelector('.descripcion');
            if (!descripcion.value) descripcion.value = control.selectedOptions[0]?.dataset.nombre || '';
        }
        resumen(control.closest('[data-partida-form]'));
    });

    document.querySelectorAll('[data-documento]').forEach(documento => actualizarDocumento(documento, false));
    document.querySelectorAll('[data-partida-form]').forEach(formulario => {
        resumen(formulario);
        formulario.addEventListener('submit', evento => {
            if (formulario.dataset.enviando) evento.preventDefault();
            formulario.dataset.enviando = '1';
        });
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('[data-preview-auto]').forEach(panel => vista(panel, true));
        document.querySelectorAll('[data-partida-form]').forEach(formulario => delete formulario.dataset.enviando);
    });
    window.addEventListener('pagehide', () => {
        document.querySelectorAll('[data-preview-panel]').forEach(panel => {
            limpiar(panel);
            abrir(panel, false);
        });
    });
})();
