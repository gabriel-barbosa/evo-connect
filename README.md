# EVO Connect

Plataforma educacional da EVO Pharma em WordPress. É um repositório de aulas em vídeo (Panda Video) no estilo streaming, com conteúdo científico, filtros por produto, região do corpo, formato e categoria, tabela de aplicação, tempo assistido e acesso segmentado por público.

O projeto tem duas peças, e as duas precisam estar instaladas:

| Pasta | O que é | Responsável por |
|---|---|---|
| `evo-connect-core/` | Plugin | Aulas, taxonomias, tabela de aplicação, Panda Video, tempo assistido, Minha lista, catálogo, busca, controle de acesso |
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
   - confira as páginas criadas automaticamente: **Entrar**, **Primeiro acesso**, **Meu perfil** e **Aulas**.
7. Em **Configurações → Geral**, o "Título do site" aparece ao lado do logo (ex.: `Connect`) e a "Descrição" logo abaixo (ex.: `Educação científica`).

### Requisitos do servidor

PHP 8.1+, MySQL 8 ou MariaDB 10.6+, HTTPS. Recomendado no Cloudways: ativar **Redis** (cache de objetos) e o **Breeze** ou **Varnish** desativado para usuários logados (a plataforma inteira é logada).

## Cadastro de conteúdo

Tudo fica no menu **EVO Connect** do painel:

- **Aulas**: título, resumo, texto, imagem destacada (opcional) e:
  - **Vídeo (Panda Video)**: cole o código de incorporação, o link do player ou só o ID. O plugin identifica o vídeo, e a duração e a thumbnail vêm da API do Panda.
  - **Produtos e quantidades**: tabela com Região · Plano · Produto · Diluição · Esquerdo · Direito · Unidade. Região e plano são **texto livre** (com sugestões ao digitar), porque o nome anatômico usado numa aula nem sempre serve como categoria. As colunas **Plano** e **Diluição** são opcionais: ligue ou desligue por aula. A Diluição liga sozinha quando um produto EvoSculpt é escolhido. Regiões sem lado (ex.: prócero, mento) usam a opção **Sem lado** na linha: uma quantidade só, ocupando as colunas Esquerdo e Direito. O total é calculado sozinho, os produtos usados também passam a valer nos filtros, e o texto da tabela entra na busca.
  - **Chart do procedimento** (opcional, caixa lateral): imagem com a marcação do procedimento. Aparece ao lado da tabela e amplia ao clicar.
  - **Passo a passo** (opcional): etapas com o nome que fizer sentido (ou uma etapa só, sem título), um passo por linha. Numeração contínua entre etapas ou recomeçando em cada uma. "Rótulo: texto" deixa o rótulo em negrito. Vazio, a seção não aparece.
  - **Referências e materiais**: uma referência por linha (DOIs e links viram links clicáveis) e PDFs da biblioteca de mídia.
  - **Regiões do corpo** (caixa lateral): as regiões usadas nos filtros e nas etiquetas dos cards.
  - **Público**: Todos, Médicos ou HOF. Sem marcação, a aula vale para todos.
  - **Destaque**: coloca a aula no slider da home.
- **Categorias, Produtos, Formatos**: listas editáveis, com subníveis (ex.: EvoFill → EvoFill Derm). Formatos padrão: Protocolos, Aulas, Webinar e Eventos.
- **Regiões do corpo**: lista única (sem grupos), pensada para todo o portfólio: Full face, Hemiface, Terço superior, Terço médio, Terço inferior, Fronte, Glabela, Supercílios, Têmporas, Região orbital, Malar e zigoma, Nariz, Sulco nasolabial, Lábios e região perioral, Sulco lábio-mentual, Mento, Mandíbula, Submento, Cervical, Colo, Abdômen, Flancos, Braços, Mãos, Glúteos, Coxas, Joelhos, Panturrilhas, Peitoral, Couro cabeludo, Região íntima.
- **Cor do produto**: em **EVO Connect → Produtos**, cada produto tem uma cor (a da embalagem). Ela aparece na etiqueta do produto nos cards, no destaque, na página da aula e na tabela. Subprodutos sem cor usam a do produto pai.

## Usuários e acesso (etapa 2)

### Perfis

| Perfil (função no WordPress) | Como entra | Vê |
|---|---|---|
| Médico (`evo_medico`) | Cadastro + cliente do Mercos com segmento Médico | Aulas de "Todos" e "Médicos" |
| HOF (`evo_hof`) | Cadastro + cliente do Mercos com segmento HOF | Aulas de "Todos" e "HOF" |
| Profissional (`evo_profissional`) | Cliente de outro segmento do Mercos | Só aulas de "Todos", até alguém reclassificar (aparece um aviso no painel) |
| Colaborador (`evo_colaborador`) | Cadastro com e-mail dos domínios configurados | Tudo |
| Administrador / Editor | Interno | Tudo, sem validade |

### Regras

- **Cadastro** (página "Primeiro acesso"): nome, e-mail, telefone, CPF/CNPJ da compra, senha e aceite de privacidade. O CPF/CNPJ é validado (dígitos) e consultado no Mercos pelo intermediário da EVO. Sem compra válida, o cadastro é recusado com uma mensagem que orienta a falar com o consultor.
- **Confirmação por e-mail** obrigatória para todos. O link vale 48 horas; quem tenta entrar sem confirmar recebe a opção de reenviar.
- **Validade:** 3 meses a partir do cadastro (configurável). Cada compra nova estende para 3 meses a partir da data do pedido, e nunca encurta o acesso.
- **Renovação automática:** uma rotina de hora em hora consulta o Mercos para quem vence nos próximos dias ou venceu nos últimos 90 dias (uma vez por dia por pessoa). Quem estiver vencido também é verificado na hora do login, e a tela de acesso vencido tem o botão "Já fiz uma nova compra: verificar agora".
- **Aviso de vencimento** por e-mail (padrão: 7 dias antes).
- **Colaboradores:** e-mails `@evopharma.com.br` e `@lmglasers.com.br` (configurável) não passam pelo Mercos e precisam reconfirmar o e-mail a cada 6 meses.
- **Proteção:** limite de tentativas de cadastro e de login por conexão, e nenhuma informação do Mercos é exibida na tela.
- **Painel:** em Usuários, a coluna "Acesso EVO Connect" mostra a situação. No perfil de cada usuário dá para mudar a situação, a data de validade e o CPF/CNPJ, verificar compras no Mercos na hora, reenviar a confirmação e ver o histórico.

### Configuração no servidor

No `wp-config.php`:

```php
// Chave do intermediário do Mercos (quando ele passar a exigir).
// Enviada como "Authorization: Bearer <chave>".
define( 'EVO_MERCOS_API_KEY', '...' );

// Opcional: outro endereço para o intermediário.
// define( 'EVO_MERCOS_BASE_URL', 'https://repositorio.evopharma.com.br' );
```

Para os e-mails chegarem, configure SMTP (por exemplo com o plugin WP Mail SMTP ou o add-on de e-mail do Cloudways).

Para a renovação rodar no horário certo mesmo sem visitas, no Cloudways ative o cron do servidor (**Application → Cron Job Management**) chamando `wp-cron.php` a cada 15 minutos e acrescente `define( 'DISABLE_WP_CRON', true );` no `wp-config.php`.

### Aulas por público

Quem tenta abrir uma aula de outro público vê uma mensagem amigável (HTTP 403). Os trilhos, a busca e os filtros nunca mostram o que o usuário não pode abrir.

## Página inicial

Em **EVO Connect → Página inicial**, escolha e ordene as linhas que aparecem abaixo do slider de destaques. Cada linha pode ser:

- automática: Continue assistindo, Novidades, Mais assistidas, Minha lista, Séries, ou uma linha para cada categoria;
- de um conteúdo específico: uma categoria, um produto, uma região, um formato ou uma série.

Cada linha aceita um título próprio e um limite de aulas. Linhas sem aulas para a pessoa não aparecem. "Voltar ao padrão" restaura a configuração inicial.

## Etiqueta "Novo"

Aulas publicadas nos últimos 30 dias (configurável em Configurações) ganham a etiqueta **Novo** nos cards da busca, do catálogo e das linhas da home, menos na linha "Novidades", onde seria repetitiva.

## Séries

Uma série agrupa aulas em sequência (ex.: as gravações de um evento, um curso em módulos). A aula continua sendo uma aula normal, com formato, produto, região e categoria; a série só agrupa e dá a ordem.

- **EVO Connect → Séries**: nome, descrição e capa (imagem 16:9; sem capa, usa a da primeira aula).
- Na tela da aula, caixa **Série**: escolha a série e o número do episódio (sem número, segue a data de publicação).
- **Página da série** (`/aulas/serie/nome-da-serie`): capa, descrição, total de aulas e de tempo, progresso da pessoa, botão "Começar a série" ou "Continuar: episódio N" e a lista de episódios.
- **Na aula**: "Série X · Episódio 2 de 8" no topo, botão "Próximo episódio" e a lista de episódios logo abaixo do vídeo.
- **Na home**: linha "Séries" com cards em pilha; ou uma linha com os episódios de uma série específica.
- Cards de aulas que fazem parte de série mostram "Nome da série · Ep. N".

## Destaques da home

Em **EVO Connect → Destaques**, escolha até 10 aulas e arraste para definir a ordem. A caixa "Destaque" na tela de cada aula também adiciona ou remove. Com mais de uma aula, o topo da home vira um slider: troca sozinho (7 segundos, configurável, e pausa quando o mouse está em cima), tem setas, indicadores, botão de pausa e deslizar no celular. Cada pessoa vê só os destaques do seu público. Se a aula tiver imagem destacada (ou thumbnail do Panda), ela aparece à direita do slide.

## Elementor

O tema funciona com e sem Elementor:

- **Sem Elementor**: a página inicial já mostra destaque + trilhos, e a página da aula (topo escuro com as informações ao lado do vídeo, navegação fixa pelas seções, chart ao lado da tabela, passo a passo em etapas) e o catálogo têm layout próprio.
- **Com Elementor**: monte qualquer página e use o widget **Shortcode** com:

| Shortcode | O que mostra |
|---|---|
| `[evo_home]` | Destaque e todos os trilhos padrão |
| `[evo_destaque]` | Só o slider de destaques (ou `ids="12,34"` para escolher) |
| `[evo_trilho tipo="novidades"]` | Um trilho. `tipo`: `novidades`, `populares`, `continuar`, `minha-lista`, `categoria`, `produto`, `regiao`, `formato` (com `termo="slug"`). Opcional: `titulo="..."`, `limite="12"` |
| `[evo_catalogo]` | Busca, filtros e grade |
| `[evo_series]` | Linha de séries (`titulo="..."`, `limite="12"`) |
| `[evo_aula]` | Página completa da aula (para um template "Single" de aulas no Elementor Pro) |
| `[evo_login]` | Login e situação do acesso (vencido, reconfirmar) |
| `[evo_cadastro]` | Primeiro acesso |
| `[evo_perfil]` | Perfil: dados, senha, progresso, Minha lista |

- Template de página **Tela de acesso (login e cadastro)**: painel azul da marca ao lado do formulário. Já vem aplicado nas páginas Entrar e Primeiro acesso.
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

Todos sob `/wp-json/evo/v1/`:

- `GET aulas?q=&produto=&regiao=&formato=&categoria=&pagina=`: catálogo filtrado
- `POST progresso` `{ aula, posicao, duracao, assistido }`
- `POST minha-lista` `{ aula }`: adiciona ou remove

Todos exigem acesso ativo (respondem 403 para quem está vencido).

## Etapas

1. **Base** (pronta): plugin, tema, aulas, taxonomias, tabela de aplicação, Panda, tempo assistido, catálogo, controle por público.
2. **Usuários** (pronta, v0.3 com novas taxonomias e tabela flexível): cadastro com validação no Mercos, validade com renovação automática por recompra, colaboradores por domínio de e-mail, login próprio, perfil. Também: slider de destaques.
3. **Elementor**: widgets nativos (destaque, trilho, catálogo, aula).
4. **Migração** do Connect atual e ajustes de desempenho.
5. **Extras**: relatórios, certificados, trilhas de aprendizagem.

## Desenvolvimento local

Qualquer WordPress local serve (LocalWP, wp-env, DDEV). Crie links simbólicos de `evo-connect-core` em `wp-content/plugins/` e de `evo-connect` em `wp-content/themes/`.
