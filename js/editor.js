const formulario = document.querySelector('#form-editor');
const estado = document.querySelector('#estado-rascunho');
const erros = document.querySelector('#erros-editor');

let edicao = 0;
let edicaoSalva = 0;
let salvamento = null;
let envioManual = false;
let conflito = false;
let publicado = false;

formulario.addEventListener('input', () => {
    edicao++;
    if (!conflito) {
        estado.textContent = 'Alterações pendentes.';
    }
});

function mostrarErros(mensagens) {
    erros.replaceChildren();
    for (const mensagem of mensagens) {
        const item = document.createElement('li');
        item.textContent = mensagem;
        erros.append(item);
    }
    erros.hidden = mensagens.length === 0;
}

async function enviar(acao) {
    const edicaoEnviada = edicao;
    const dados = new FormData(formulario);
    dados.set('acao', acao);
    estado.textContent = acao === 'publicar' ? 'Publicando…' : 'Salvando rascunho…';

    try {
        const resposta = await fetch(formulario.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: dados,
            signal: AbortSignal.timeout(15000),
        });
        const resultado = await resposta.json();

        if (!resposta.ok) {
            conflito = resposta.status === 409;
            mostrarErros(resultado.erros);
            estado.textContent = 'Alterações pendentes.';
            return;
        }

        mostrarErros([]);
        if (acao === 'publicar') {
            publicado = true;
            window.location.assign(resultado.url);
            return;
        }

        formulario.elements.id.value = resultado.id;
        formulario.elements.versao.value = resultado.versao;
        history.replaceState(null, '', resultado.url);
        edicaoSalva = edicaoEnviada;
        estado.textContent = edicao === edicaoSalva ? 'Rascunho salvo.' : 'Alterações pendentes.';
    } catch {
        estado.textContent = 'Falha ao enviar. Confira a conexão e tente novamente.';
    }
}

function salvarAutomaticamente() {
    if (!salvamento && !envioManual && !conflito && !publicado && edicao !== edicaoSalva) {
        salvamento = enviar('salvar').finally(() => {
            salvamento = null;
        });
    }
}

formulario.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    if (envioManual || publicado) {
        return;
    }

    envioManual = true;
    try {
        await salvamento;
        await enviar(evento.submitter?.value || 'salvar');
    } finally {
        envioManual = false;
    }
});

setInterval(salvarAutomaticamente, 10000);
window.addEventListener('online', salvarAutomaticamente);
window.addEventListener('beforeunload', (evento) => {
    if (!publicado && edicao !== edicaoSalva) {
        evento.preventDefault();
        evento.returnValue = '';
    }
});

