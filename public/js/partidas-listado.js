(() => {
    const filtros = document.querySelector('[data-partidas-filtros]');
    const resultados = document.querySelector('[data-partidas-resultados]');
    const estado = document.querySelector('[data-partidas-estado]');
    let temporizador;
    let peticion;

    async function actualizar(control) {
        const url = new URL(filtros.action);
        const texto = filtros.elements.q.value.trim();
        if (texto) url.searchParams.set('q', texto);

        estado.textContent = 'Buscando…';
        resultados.setAttribute('aria-busy', 'true');

        try {
            const respuesta = await fetch(url, { signal: control.signal });
            if (!respuesta.ok) throw new Error();
            const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            const coincidencias = pagina.querySelector('[data-partidas-resultados]');
            if (control.signal.aborted) return;
            if (!coincidencias) throw new Error();
            resultados.replaceChildren(...coincidencias.childNodes);
            window.history.replaceState(null, '', url);
            estado.textContent = 'Resultados actualizados.';
        } catch {
            if (!control.signal.aborted) estado.textContent = 'No se pudo actualizar la búsqueda. Presiona Enter para reintentar.';
        } finally {
            if (!control.signal.aborted) resultados.removeAttribute('aria-busy');
        }
    }

    function programar(demora) {
        clearTimeout(temporizador);
        peticion?.abort();
        peticion = new AbortController();
        const control = peticion;
        temporizador = setTimeout(() => actualizar(control), demora);
    }

    filtros.elements.q.addEventListener('input', () => programar(250));
    filtros.addEventListener('submit', evento => {
        evento.preventDefault();
        programar(0);
    });
})();
