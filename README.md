# EVO Connect

Plataforma educacional da EVO Pharma em WordPress. É um repositório de aulas em vídeo (Panda Video) no estilo streaming, com conteúdo científico, filtros por produto, região do corpo, formato e categoria, tabela de aplicação, tempo assistido e acesso segmentado por público.

O projeto tem duas peças, e as duas precisam estar instaladas:

| Pasta | O que é | Responsável por |
|---|---|---|
| `evo-connect-core/` | Plugin | Aulas, palestrantes, taxonomias, tabela de aplicação, Panda Video, tempo assistido, Minha lista, catálogo, busca, controle de acesso |
| `evo-connect/` | Tema | Visual: barra azul institucional, tema claro/escuro, página inicial, página da aula, catálogo, compatibilidade com Elementor |

Com essa separação, trocar o visual no futuro não apaga nenhum conteúdo.

## Instalação (Cloudways)

1. Crie uma aplicação WordPress nova e limpa no Cloudways.
2. Gere os arquivos `.zip`:
   - pela aba **Actions** do GitHub: abra a execução mais recente de "Build" e baixe o artefato `evo-connect-zips`, ou
   - na sua máquina, rode `bin/build.sh`. Os arquivos ficam em `dist/`.
3. No WordPress, envie e ative:
   - **Plugins → Adicionar novo → Enviar plugin**: `evo-connect-core.zip`
   - **Aparência → Temas → Adicionar novo → Enviar tema**: `evo-connect.zip`
4. Em **Configurações → Links permanentes**, escolha "Nome do post" e salve.
5. Coloque a chave da API do Panda no `wp-config.php` (no Cloudways: **Application → File Manager** ou SFTP):

   ```php
   define( 'EVO_PANDA_API_KEY', 'sua-chave-aqui' );
   ```

   A chave nunca deve ir para o GitHub nem para mensagens.
6. Em **EVO Connect → Configurações**:
   - cole o **domínio do player** do Panda (aparece no código de incorporação de qualquer vídeo, algo como `player-vz-xxxxxxxx-xxx.tv.pandavideo.com.br`);
   - crie uma página "Aulas" com o shortcode `[evo_catalogo]` e selecione-a como **Página do catálogo**.
7. Em **Configurações → Geral**, o "Título do site" aparece ao lado do logo (ex.: `Connect`) e a "Descrição" logo abaixo (ex.: `Educação científica`).

### Requisitos do servidor

PHP 8.1+, MySQL 8 ou MariaDB 10.6+, HTTPS. Recomendado no Cloudways: ativar **Redis** (cache de objetos) e o **Breeze** ou **Varnish** desativado para usuários logados (a plataforma inteira é logada).

## Cadastro de conteúdo

Tudo fica no menu **EVO Connect** do painel:

- **Aulas**: título, resumo, texto, imagem destacada (opcional) e:
  - **Vídeo (Panda Video)**: cole o código de incorporação, o link do player ou só o ID. O plugin identifica o vídeo, e a duração e a thumbnail vêm da API do Panda.
  - **Produtos e quantidades**: tabela com Região · Plano · Produto · Esquerdo · Direito · Unidade. O total é calculado sozinho. Produtos e regiões usados aqui também passam a valer nos filtros do catálogo.
  - **Referências e materiais**: uma referência por linha (DOIs e links viram links clicáveis) e PDFs da biblioteca de mídia.
  - **Público**: Todos, Médicos ou HOF. Sem marcação, a aula vale para todos.
  - **Destaque**: marca a aula para o topo da página inicial.
- **Categorias, Produtos, Regiões do corpo, Formatos, Planos de aplicação**: listas editáveis, com subníveis (ex.: Face → Lábios; EvoFill → EvoFill Derm). Filtrar por "Face" traz também as aulas de "Lábios".
- **Palestrantes**: nome, foto, mini-bio, registro profissional, especialidade e instituição.

## Público e perfis de usuário

| Perfil (função no WordPress) | Vê |
|---|---|
| Médico (`evo_medico`) | Aulas de "Todos" e "Médicos" |
| HOF (`evo_hof`) | Aulas de "Todos" e "HOF" |
| Colaborador (`evo_colaborador`) | Tudo |
| Administrador | Tudo |

Quem tenta abrir uma aula de outro público vê uma mensagem amigável (HTTP 403). Os trilhos, a busca e os filtros nunca mostram o que o usuário não pode abrir.

A plataforma exige login em todas as páginas (dá para desligar em Configurações). A validação pelo Mercos, a validade de 3 meses e o cadastro automático de colaboradores entram na etapa 2.

## Elementor

O tema funciona com e sem Elementor:

- **Sem Elementor**: a página inicial já mostra destaque + trilhos, e a página da aula e o catálogo têm layout próprio.
- **Com Elementor**: monte qualquer página e use o widget **Shortcode** com:

| Shortcode | O que mostra |
|---|---|
| `[evo_home]` | Destaque e todos os trilhos padrão |
| `[evo_destaque]` | Só o destaque |
| `[evo_trilho tipo="novidades"]` | Um trilho. `tipo`: `novidades`, `populares`, `continuar`, `minha-lista`, `categoria`, `produto`, `regiao`, `formato` (com `termo="slug"`). Opcional: `titulo="..."`, `limite="12"` |
| `[evo_catalogo]` | Busca, filtros e grade |
| `[evo_aula]` | Página completa da aula (para um template "Single" de aulas no Elementor Pro) |

- **Elementor Pro (Theme Builder)**: cabeçalho, rodapé, single e arquivo criados no Theme Builder substituem os do tema automaticamente.
- Template de página **Tela cheia (sem título)** para páginas que ocupam a largura toda.

Os widgets nativos do Elementor (com controles visuais em vez de shortcode) entram na etapa 3.

## Tempo assistido

O player do Panda avisa a página do tempo atual (`panda_timeupdate`). O plugin:

- grava a posição a cada 15 segundos, ao pausar, ao terminar e ao sair da página;
- conta só o tempo realmente assistido (pular trechos não conta);
- marca a aula como concluída a partir de 90% (configurável);
- alimenta "Continue assistindo", a barra de progresso dos cards e "Mais assistidas";
- oferece "Continuar de onde parei" ao voltar para a aula.

Os dados ficam na tabela `wp_evo_progress` (usuário, aula, posição, duração, segundos assistidos, %, concluída, datas), pronta para relatórios.

**A validar com um vídeo real do Panda:** o formato exato das mensagens do player e o comando para pular até a posição salva (`{ type: 'currentTime', parameter: segundos }`). Isso fica em `evo-connect-core/assets/js/player.js`, que já aceita variações de nome dos campos.

## Endpoints (REST)

Todos sob `/wp-json/evo/v1/` e exigem login:

- `GET aulas?q=&produto=&regiao=&formato=&categoria=&pagina=`: catálogo filtrado
- `POST progresso` `{ aula, posicao, duracao, assistido }`
- `POST minha-lista` `{ aula }`: adiciona ou remove

## Etapas

1. **Base** (esta versão): plugin, tema, aulas, taxonomias, tabela de aplicação, Panda, tempo assistido, catálogo, controle por público.
2. **Usuários**: cadastro com validação no Mercos (via repositório EVO), validade de 3 meses com renovação automática por recompra, colaboradores automáticos por e-mail `@evopharma` / `@lmglasers` com confirmação, login próprio, página de perfil.
3. **Elementor**: widgets nativos (destaque, trilho, catálogo, aula).
4. **Migração** do Connect atual e ajustes de desempenho.
5. **Extras**: relatórios, certificados, trilhas de aprendizagem.

## Desenvolvimento local

Qualquer WordPress local serve (LocalWP, wp-env, DDEV). Crie links simbólicos de `evo-connect-core` em `wp-content/plugins/` e de `evo-connect` em `wp-content/themes/`.
