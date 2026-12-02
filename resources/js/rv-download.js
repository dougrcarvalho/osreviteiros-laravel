/**
 * Botão de download (form[data-rv-download]). O link real nunca está no HTML:
 * o POST devolve a URL (JSON) só para quem tem permissão.
 *
 * - Dentro do plugin do Revit (window.revitApi): chama DownloadAndLoadFamily(url).
 * - No navegador comum: navega para a URL na mesma aba (sem target="_blank").
 * Em ambos os casos a URL vai para o console.
 * Sem JS, o form continua funcionando (POST normal com redirect).
 */
// O plugin do Revit identifica o tipo pelo "source" da mensagem do console (URL do script
// que chamou console.log). Um script avaliado com //# sourceURL faz o source ser esse nome.
const ORIGEM = {
    familia: 'acessar-familias-revit-bim',
    textura: 'acessar-texturas-revit-bim',
    projeto: 'acessar-projetos-prontos-revit-bim',
};

function logComOrigem(tipo, ...mensagens) {
    const origem = ORIGEM[tipo] ?? ORIGEM.familia;
    try {
        new Function('m', `m.forEach(x => console.log(x));\n//# sourceURL=${origem}`)(mensagens);
    } catch {
        mensagens.forEach((m) => console.log(m)); // CSP sem unsafe-eval
    }
}

export default () => {
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest?.('form[data-rv-download]');
        if (!form) return;

        e.preventDefault();
        if (form.dataset.carregando) return;
        form.dataset.carregando = '1';

        try {
            const resposta = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (resposta.status === 401 || resposta.status === 419) {
                form.dispatchEvent(new CustomEvent('abrir-popup', { bubbles: true }));
                return;
            }
            if (resposta.status === 403) {
                form.dispatchEvent(new CustomEvent('abrir-upgrade', { bubbles: true }));
                return;
            }
            if (!resposta.ok) throw new Error(resposta.status);

            const { url } = await resposta.json();

            logComOrigem(form.dataset.tipo, 'BAIXAR-FAMILIA', url);

            if (window.revitApi) {
                window.revitApi.DownloadAndLoadFamily(url);
            } else {
                window.location.assign(url);
            }
        } catch (erro) {
            console.error('Falha no download', erro);
            form.submit(); // fallback: POST tradicional
        } finally {
            delete form.dataset.carregando;
        }
    });
};
