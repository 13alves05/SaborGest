(function () {
    const code = document.getElementById('turno_codigo');
    const camposTrabalho = document.getElementById('camposTrabalho');
    const campoData = document.getElementById('campoData');
    const campoFolga = document.getElementById('campoFolga');
    const dataFolga = document.getElementById('data_folga');
    const dataTurno = document.getElementById('turno_data');
    const start = document.getElementById('inicio_em');
    const end = document.getElementById('fim_em');
    const pausaInicio = document.getElementById('pausa_inicio_hora');
    const pausaFim = document.getElementById('pausa_fim_hora');
    const editing = document.currentScript.dataset.editing === '1';

    function definirPredefinicao(force) {
        if (!code || editing) return;
        const selected = code.value;
        const date = dataTurno.value || new Date().toLocaleDateString('en-CA');
        dataFolga.value = dataFolga.value || date;
        const eFolga = selected === 'F';
        camposTrabalho.style.display = eFolga ? 'none' : 'block';
        campoData.style.display = eFolga ? 'none' : 'block';
        campoFolga.style.display = eFolga ? 'block' : 'none';
        start.required = !eFolga;
        end.required = !eFolga;
        if (eFolga) return;
        const diaSemana = new Date(date + 'T12:00:00').getDay();
        const presets = {
            M: diaSemana === 0 ? ['08:00', '14:00'] : ['07:00', '14:00'],
            M2: ['09:00', '15:00'],
            T: ['14:00', '20:00']
        };
        if (presets[selected]) {
            if (force || !start.value) start.value = date + 'T' + presets[selected][0];
            if (force || !end.value) end.value = date + 'T' + presets[selected][1];
        } else if (force) {
            if (selected === 'P' || selected === 'CUSTOM') {
                start.value = '';
                end.value = '';
            }
        }
        if (start.value) {
            dataTurno.value = start.value.substring(0, 10);
            dataFolga.value = dataTurno.value;
        }
    }
    if (code) code.addEventListener('change', () => definirPredefinicao(true));
    if (dataTurno) dataTurno.addEventListener('change', () => definirPredefinicao(true));
    if (start) start.addEventListener('change', () => { if (start.value) { dataTurno.value = start.value.substring(0, 10); dataFolga.value = dataTurno.value; } });
    if (dataFolga) dataFolga.addEventListener('change', () => { if (dataTurno && dataFolga.value) dataTurno.value = dataFolga.value; });
    if (code && !editing) definirPredefinicao(false);
})();
