# Deploy — osreviteiros.com.br (antes homologação em osreviteiros.zivit.com.br)

Pré-requisito: leia `/root/web/edge/NOVO-SITE.md` (receita "App em container próprio").

## Arquivos de deploy neste repositório
| Arquivo | Função |
|---|---|
| `Dockerfile` | Imagem multi-stage (composer → vite → FrankenPHP/PHP 8.5, escuta em `:8080`) |
| `compose.prod.yaml` | `app` (rede `proxy`, alias `osreviteiros-app`) + `mysql` (rede interna) |
| `.env.production.example` | Modelo do `.env` da VPS |
| `deploy/osreviteiros.caddy` | Copiar para `/root/web/edge/sites/osreviteiros.caddy` |
| `deploy/entrypoint.sh` | migrate + seeders de planos/taxonomias + caches, a cada start |

## Passos na VPS
1. `cd /root/web && git clone <repo> osreviteiros && cd osreviteiros`
2. `cp .env.production.example .env` e preencher senhas do banco; gerar `APP_KEY`:
   `docker compose -f compose.prod.yaml run --rm --no-deps -e RUN_MIGRATIONS=false app php artisan key:generate --show`
3. `docker compose -f compose.prod.yaml up -d --build` (o app espera o MySQL e roda as migrations sozinho).
4. `cp deploy/osreviteiros.caddy /root/web/edge/sites/` e então, em `/root/web/edge`:
   `docker compose exec caddy caddy validate --config /etc/caddy/Caddyfile` e `... caddy reload ...`
   (não precisa recriar o Caddy: nenhum volume novo).
5. DNS `osreviteiros.com.br` (e `www`) → VPS (Cloudflare em Full/Full strict).
6. Testar: `curl -sI https://osreviteiros.com.br/up` e `/acessar-familias-revit-bim`.

## Dados
- O banco nasce só com planos e taxonomias. Para dados de demonstração (usuários demo, itens):
  `docker compose -f compose.prod.yaml exec app php artisan db:seed --class=DemoSeeder --force`
  (o `DatabaseSeeder` só chama o demo em ambiente local; o DemoSeeder pode ser rodado direto).
- Primeiro administrador: criar via `php artisan tinker` (campo `users.funcao = 'administrador'`; confira os valores em `app/Models/User.php`).
- **Importar do WordPress** (detalhes: `docs/specs/importacao-wp.md`). Os arquivos de `import/` não vão no git (nem na imagem): enviar e copiar para o volume.
  1. `scp -r import vps:/root/web/osreviteiros/import` e
     `docker compose -f compose.prod.yaml cp import app:/app/import` (como root; depois `docker compose -f compose.prod.yaml exec -u root app chown -R www-data /app/import`)
  2. Ensaio: `docker compose -f compose.prod.yaml exec app php artisan reviteiros:import-wp --file=import/texturas.2026-11-11.xml --tipo=textura --post-type=texturas --dry-run | tail`
  3. Real, em segundo plano (baixa as imagens do WP em `WP_URL` — depois que o DNS de osreviteiros.com.br aponta para o Laravel, `WP_URL` precisa ser um endereço alternativo do WP: a VPS precisa de saída para a internet; famílias levam de 15 a 30 min). Comece por texturas e projetos (rápidos), depois famílias:
     ```
     docker compose -f compose.prod.yaml exec -d app sh -c '
       php artisan reviteiros:import-wp --file=import/projetos-2126-11-11.xml --tipo=projeto --post-type=projetos-prontos --ativar &&
       php artisan reviteiros:import-wp --file=import/texturas.2026-11-11.xml --tipo=textura --post-type=texturas --ativar &&
       php artisan reviteiros:import-wp --file="import/familias.2026-11-11(2).xml" --ativar
     ' > /dev/null
     ```
     (para registrar a saída, redirecione dentro do `sh -c` para `storage/logs/import.log`)
  4. Usuários, por último: `... exec app php artisan reviteiros:import-usuarios --users=import/wp_users.sql --meta=import/wp_usermeta.sql` (use `--dry-run` antes).
  5. Conferir no painel e testar login com uma conta antiga de cada plano (a senha do WP vira bcrypt no 1º login).
  6. **Apagar `import/`** da VPS e do container (`rm -rf import`): contém hashes de senha.
  7. Mídia de rascunhos exige `WP_API_USER` e `WP_API_APP_PASSWORD` no `.env` (recriar o container após editar).
- Arquivos de download (zips): `link_download` mantém a URL do WP. Para subir os zips reais, enviar por `rsync` ao volume `app-storage` (`/app/storage/app/private`, dono `www-data`) ou pelo painel.

## Instalador do plugin
O `.exe` não vai no git. Antes do build (e a cada versão nova), enviar para a pasta do repositório na VPS:
`scp public/OsReviteiros_Installer_3.0.exe vps:/root/web/osreviteiros/public/` e então `up -d --build` (ele entra na imagem).

## Central de ajuda (faq.osreviteiros.com.br)
Mesmo container e banco do site; o Laravel separa pelo host.
1. Cloudflare: registro DNS `faq` apontando para a VPS (mesmo modo SSL do domínio principal).
2. Atualizar o código e `docker compose -f compose.prod.yaml up -d --build` (a migration e o conteúdo inicial entram sozinhos).
3. Copiar `deploy/osreviteiros.caddy` para `/root/web/edge/sites/` e recarregar o Caddy da borda.
4. `.env`: nada a fazer se `APP_URL=https://osreviteiros.com.br` (o subdomínio vira `faq.<host>`); para outro endereço, `FAQ_DOMAIN=`.

## Atualizar
`git pull && docker compose -f compose.prod.yaml up -d --build`

## Regras
Sem `down -v`; não publicar 80/443; MySQL fora da rede `proxy`; não imprimir segredos.

---
## Prompt para o Claude Code na VPS
````
Leia /root/web/edge/NOVO-SITE.md e /root/web/osreviteiros/deploy/DEPLOY-VPS.md e siga-os para publicar a homologação osreviteiros.zivit.com.br (app Laravel em container, FrankenPHP, porta interna 8080, alias osreviteiros-app, upload até 520MB). O repositório já está clonado em /root/web/osreviteiros.

Faça, nesta ordem, parando para me avisar se algo fugir do roteiro:
1. Verifique `docker ps`, `docker logs --tail 20 caddy` e `dig +short osreviteiros.zivit.com.br` (deve apontar para esta VPS).
2. Crie o .env a partir de .env.production.example: gere senhas fortes para o banco e a APP_KEY (comando no DEPLOY-VPS.md). Não imprima segredos.
3. `docker compose -f compose.prod.yaml up -d --build` e confirme que o app subiu e as migrations rodaram (`docker logs osreviteiros-app`).
4. Copie deploy/osreviteiros.caddy para /root/web/edge/sites/, rode `caddy validate` e só então `caddy reload` (sem recriar o Caddy).
5. Teste `curl -sI https://osreviteiros.zivit.com.br/up` (e com --resolve) e me diga status e se o certificado foi emitido.
6. NÃO rode as importações ainda. Eu vou enviar a pasta import/ (contém hashes de senha) e então peço a importação; quando eu pedir, siga a seção "Importar do WordPress" do DEPLOY-VPS.md (primeiro --dry-run, depois projetos, texturas, famílias e, por último, usuários) e, ao terminar, apague a pasta import/.
Regras: não derrube os outros sites, sem `down -v`, não mexa no código de outros sites, não publique portas 80/443 neste projeto.
````

---
## Migração para o domínio principal (osreviteiros.zivit.com.br → osreviteiros.com.br)
Antes do DNS: terminar as importações que dependem do WP (`WP_URL` padrão é `https://osreviteiros.com.br`; após a troca ele passa a ser o Laravel) e fazer o deploy do commit com a URL `/acessar-familias-revit-bim` (a antiga `/familias-revit` redireciona 301).
Depois: webhooks Hotmart/Eduzz, URLs de checkout/retorno e remetente do Brevo devem usar o domínio novo. Quem estava logado na homologação perde a sessão (domínio muda).
````
Leia /root/web/edge/NOVO-SITE.md e /root/web/osreviteiros/deploy/DEPLOY-VPS.md (seções "Atualizar", "Regras" e "Migração para o domínio principal") e migre o site osreviteiros.zivit.com.br (publicado em /root/web/osreviteiros) para responder em osreviteiros.com.br. Pare e me avise se algo fugir do roteiro; não imprima segredos.

Contexto: o DNS de osreviteiros.com.br (e www) será apontado para esta VPS por mim, no Cloudflare (SSL/TLS Full ou Full strict). O osreviteiros.zivit.com.br passa a redirecionar 301 para o domínio principal.

1. Estado atual: `cd /root/web/osreviteiros && git status --short && git log -1 --oneline` (não descarte alterações locais; me avise), `docker ps`, `docker logs --tail 20 caddy`, e `dig +short osreviteiros.com.br www.osreviteiros.com.br osreviteiros.zivit.com.br` (me diga para onde cada um aponta; se osreviteiros.com.br ainda não apontar para esta VPS, continue só até o passo 5 e me avise).
2. Backup do banco: `docker compose -f compose.prod.yaml exec mysql sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --databases "$MYSQL_DATABASE"' | gzip > /root/backups/osreviteiros-$(date +%F-%H%M).sql.gz` (crie /root/backups se faltar).
3. Código: `git pull --ff-only`. Confirme que o commit traz `acessar-familias-revit-bim` (`grep -rn acessar-familias-revit-bim app/Enums/TipoItem.php`).
4. `.env` (sem imprimir segredos):
   - `APP_URL=https://osreviteiros.com.br`
   - `WP_URL`: se ainda existir importação pendente do WP, me pergunte o endereço alternativo do WP; se não, deixe como está e me avise que o importador passa a apontar para si mesmo.
   - Confirme `APP_FALLBACK_LOCALE=pt_BR`, `SESSION_SECURE_COOKIE=true` e me diga se CHECKOUT_BASIC_URL, CHECKOUT_PREMIUM_URL e as variáveis MAIL_* (Brevo: smtp-relay.brevo.com:587, remetente @osreviteiros.com.br) estão preenchidas.
5. Suba o app para reler o .env e recriar os caches: `docker compose -f compose.prod.yaml up -d --build`. Veja `docker logs --tail 60 osreviteiros-app` (migrations sem erro).
6. Caddy: copie deploy/osreviteiros.caddy para /root/web/edge/sites/osreviteiros.caddy (guarde cópia do arquivo anterior), rode `docker compose exec caddy caddy validate --config /etc/caddy/Caddyfile` e só então `caddy reload` (não recrie o Caddy). Acompanhe `docker logs --tail 50 caddy` até o certificado de osreviteiros.com.br (e www) ser emitido; se o DNS ainda não propagou, isso é esperado: me avise e aguarde.
7. Testes (status e uma linha relevante, não o HTML todo; use `--resolve osreviteiros.com.br:443:127.0.0.1` se o DNS ainda não propagou):
   - `curl -sI https://osreviteiros.com.br/up` → 200
   - `/`, `/en`, `/acessar-familias-revit-bim`, `/acessar-familias-revit-bim/page/2/` → 200, e os links/canonical/assets saem com `https://osreviteiros.com.br` (`curl -s URL | grep -o -E '(canonical|og:url)[^>]*'`)
   - `/familias-revit` e `/familias-revit/page/2/` → 301 para `/acessar-familias-revit-bim…`
   - `/minha-conta` sem login → 302 para /login
   - `https://www.osreviteiros.com.br/qualquer?x=1` e `https://osreviteiros.zivit.com.br/acessar-familias-revit-bim` → 301 para o domínio principal, mantendo caminho e query
   - Nenhum link/asset da página ainda aponta para osreviteiros.zivit.com.br (`curl -s URL | grep -c 'zivit.com.br'` deve ser 0)
8. `docker logs --tail 100 osreviteiros-app | grep -i -E "error|exception"` — me diga se apareceu algo.
9. Relate: commit publicado, arquivo do Caddy aplicado, certificados emitidos, resultados dos testes e pendências (checkout URLs, WP_URL, webhooks Hotmart/Eduzz para eu atualizar nos painéis deles).
Regras: não derrube os outros sites, sem `down -v`, não rode importações, não publique 80/443 neste projeto, não mexa no código de outros sites. Se algo quebrar, não faça rollback do banco sozinho: me avise com o log (o backup do passo 2 serve de base).
````

---
## Prompt de atualização (site já publicado)
Usar quando o site já está no ar e só falta subir uma versão nova (ex.: idiomas, favoritos, área do aluno).
````
Atualize o site osreviteiros.zivit.com.br (já publicado em /root/web/osreviteiros) para a versão mais recente da branch master. Leia /root/web/osreviteiros/deploy/DEPLOY-VPS.md (seções "Atualizar" e "Regras"). Pare e me avise se algo fugir do roteiro.

Esta versão traz: site em 4 idiomas (URLs /en, /fr, /es; português sem prefixo), filtros Recurso/Fabricantes/Avançado, favoritos, área do aluno (/minha-conta) e ajustes de UI. Há 2 migrations novas (favoritos e solicitacoes_cancelamento).

1. Antes de mexer: `cd /root/web/osreviteiros && git status --short && git log -1 --oneline`. Se houver alterações locais não commitadas, não as descarte: me avise.
2. Faça backup do banco: `docker compose -f compose.prod.yaml exec mysql sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --databases "$MYSQL_DATABASE"' | gzip > /root/backups/osreviteiros-$(date +%F-%H%M).sql.gz` (crie /root/backups se não existir; confira os nomes das variáveis no .env/compose sem imprimir segredos).
3. Edite o .env (sem imprimir segredos): garanta `APP_FALLBACK_LOCALE=pt_BR` (era `en`; com `en` o português aparece em inglês quando faltar tradução). Se já existirem, mantenha CHECKOUT_BASIC_URL e CHECKOUT_PREMIUM_URL (os botões de upgrade da área do aluno usam esses links) e me diga se estiverem vazios.
4. `git pull --ff-only` e `docker compose -f compose.prod.yaml up -d --build`. O entrypoint roda migrate + seeders de planos/taxonomias e recria os caches sozinho. Confirme em `docker logs --tail 60 osreviteiros-app` que as migrations `create_favoritos_table` e `create_solicitacoes_cancelamento_table` rodaram sem erro.
5. Caddy: o osreviteiros.caddy não mudou; não precisa recarregar. Confirme só que os prefixos /en, /fr e /es chegam ao app (sem redirecionamento que remova a barra final de /page/N/).
6. Teste (mostre status e uma linha relevante, não o HTML todo):
   - `curl -sI https://osreviteiros.com.br/up`
   - `/`, `/en`, `/fr`, `/es`, `/familias-revit`, `/en/familias-revit/page/2/` → 200 e `<html lang=...>` correto (`curl -s URL | grep -o '<html[^>]*>'`)
   - `/familias-revit/page/1/` → 301 para `/familias-revit`
   - `/minha-conta` e `/favoritos` sem login → 302 para /login
   - `/en/fabricantes` e `/es/login` → 200
   - Se o `curl /en/familias-revit` trouxer links com `/en/en/` ou assets (`/build/assets/...`) com prefixo /en, avise.
7. `docker logs --tail 100 osreviteiros-app | grep -i -E "error|exception"` — me diga se apareceu algo.
8. Relate: commit publicado, migrations aplicadas, resultado dos testes acima e pendências (checkout URLs vazios, etc.).
Regras: não derrube os outros sites, sem `down -v`, não rode importações, não publique 80/443 neste projeto, não imprima segredos. Se algo quebrar, não faça rollback do banco sozinho: me avise com o log (o backup do passo 2 serve de base).
````
