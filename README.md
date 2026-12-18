# LP — Playbook Treinamento Corporativo 4.0

Landing page de vendas do Instituto Axon, criada para Joe Weider.

## URL de produção

`https://produto.joeweider.com.br/playbook-treinamento-corporativo/`

## LP /playbook-set26

Nova versão da página com a copy de setembro/2026, em `playbook-set26/index.html`. Usa os mesmos `assets/` da raiz, o mesmo checkout Hotmart, GTM, GA4 e Clarity da LP principal. Os eventos no `dataLayer` são os mesmos de `RASTREAMENTO-GTM.md`, com `page_slug: playbook-set26`.

- GitHub Pages: `https://atende3ads-ux.github.io/lp-joeweider/playbook-set26/`
- O `.cpanel.yml` ainda publica somente a LP principal.

Pendências:

- O botão "Falar sobre o Playbook" usa o link de contato Spar da Fernanda.
- Garantia: o bloco da oferta e a pergunta "E se eu comprar e não gostar?" estão comentados no HTML até a validação com cliente/Hotmart.
- Rodapé: CNPJ, e-mail de suporte, telefone, WhatsApp e link de "Termos de Compra".

## LP /acelerador (versão anterior)

Página do Axon Acelerador de Negócios, em `acelerador/index.html`. Mesma diagramação da `/playbook-set26`, tema escuro com o rosa do Instituto (#E92063). Captação por formulário, sem checkout.

- GitHub Pages: `https://atende3ads-ux.github.io/lp-joeweider/acelerador/`
- Rastreamento: GTM e Clarity da LP principal; eventos `cta_form_click`, `lead_form_submit`, `whatsapp_click` e `faq_toggle` com `page_slug: acelerador`.
- Botões de contato usam o link Spar da Fernanda.

Pendências:

- Formulário: preencher `FORM_ENDPOINT` no script do final da página com a URL que vai receber o POST (Formspree, Make, n8n…). Sem endpoint, o protótipo só mostra a mensagem "Recebemos sua solicitação".
- Logos autorizados (seção Experiência), exemplos reais de painéis/processos/planos e casos com depoimento (seção "Como o trabalho ganha forma", hoje com espaços marcados "Exemplo ilustrativo").
- FAQ: "Os encontros são online ou presenciais?" e "Qual é a frequência dos encontros?" estão comentadas até confirmação comercial.
- Rodapé: link da Política de Privacidade, razão social, CNPJ e e-mail institucional.

## LP /acelerador

Axon Acelerador de Negócios para consultores, instrutores e mentores, mantida em `acelerador-consultores/index.html` e publicada pelo cPanel em `https://produto.joeweider.com.br/acelerador/`, com a página de obrigado em `/acelerador/obrigado/`. Copy do Google Doc "LP | Axon acelerador de negócios" (tarefa [JOE WEIDER] AXON ACELERADOR, 3ADS Flow). Direção visual do briefing (verde tecnológico: base off-white/branco, seções estratégicas em verde escuro `#071A14`, verde `#18C982` em CTAs, indicadores, linhas e ícones; títulos em Inter Tight de peso alto e números em Barlow Condensed). Formulário multi-step em 3 passos que termina na página de obrigado com botão para o WhatsApp.

- Mobile (≤ 960px) segue o "BRIEFING LP > MOBILE" como experiência própria: hero na ordem eyebrow → título → subtítulo → VSL → CTA → microprovas 2×2, só o logo no topo, CTA fixo no rodapé da tela (some no formulário e com o teclado aberto), 8 ativos em accordion, recap em lista, linha do tempo vertical, autoridade com foto → números → bio, FAQ com uma pergunta aberta por vez, campos em 16px e máscara de WhatsApp. A foto grande da hero não é baixada no celular. O bloco de texto da Seção 02 (VSL) fica oculto no mobile, porque o vídeo sobe para a hero.
- GitHub Pages: `https://atende3ads-ux.github.io/lp-joeweider/acelerador-consultores/`
- Produção: `https://produto.joeweider.com.br/acelerador/`
- Rastreamento: GTM e Clarity da LP principal; eventos `cta_form_click` (inclui `cta_location: sticky`), `form_start`, `form_step_view`, `form_step_complete`, `lead_form_submit`, `vsl_play`, `vsl_progress` (25/50/75/90), `whatsapp_click` e `faq_toggle` com `page_slug: acelerador` (`obrigado_view` na página de obrigado).

Pendências:

- VSL: arquivo `acelerador-consultores/vsl.mp4` (1080p, 78 MB, comprimido do original de 569 MB do Drive) tocado pelo player nativo. Para produção, o ideal é um player dedicado (Vimeo, YouTube não listado, Bunny ou Cloudflare Stream): basta trocar `VSL_URL` por uma URL de embed. Falta inserir a duração (4min54), se for exibida.
- O formulário faz POST JSON para `api/lead.php`. A página de obrigado e o evento `lead_form_submit` dependem da confirmação do Make. O GitHub Pages serve apenas a prévia estática, sem PHP.
- Logos da faixa "Experiência em organizações": versões monocromáticas (brancas) em `acelerador-consultores/logos/`, geradas a partir dos arquivos do Wikimedia Commons. Falta confirmar a autorização de uso das marcas com o cliente. Bloco de cases e depoimentos segue oculto até haver material aprovado.
- WhatsApp: os CTAs gerais usam o link Spar da Fernanda. Na página de obrigado, o botão mantém o `href` do Spar; quando existem respostas do formulário, o clique registra o acesso ao Spar em segundo plano e abre o WhatsApp do mesmo destino com as respostas preenchidas, pois o Spar não aceita substituir dinamicamente a mensagem.
- Rodapé: razão social, CNPJ, e-mail, telefone, Política de Privacidade e Termos marcados como [CONFIRMAR] na copy.

### Configuração do formulário Axon no cPanel

Use PHP 7.4 ou superior com cURL ou streams HTTP habilitados. A tarefa em `.cpanel.yml` copia `acelerador-consultores/.` para `acelerador/`, inclusive arquivos ocultos. Mantenha segredos e mocks fora da cópia de trabalho usada na publicação.

1. Defina `MAKE_AXON_WEBHOOK_URL` no ambiente do PHP ou via `SetEnv MAKE_AXON_WEBHOOK_URL "URL_DO_WEBHOOK"` em configuração privada do Apache. Confirme que o PHP recebe a variável. Como alternativa, copie `api/make-config.example.php` para `/home2/hg3ads37/produto.joeweider.com.br/acelerador/api/make-config.php` diretamente no servidor. Preencha a chave homônima no array e restrinja a leitura ao usuário do PHP. O ambiente tem precedência. Deixe `APPS_SCRIPT_URL` comentado em produção.
2. Permita que o PHP crie e grave em `/home2/hg3ads37/.axon-acelerador/`, acima da raiz pública. Se isso for inviável, garanta escrita em `acelerador/api/records/` e proteção por `.htaccess`. Confira que o Apache bloqueia acesso HTTP aos registros e à configuração. Preserve os registros entre publicações para manter a deduplicação.
3. O backend tenta a planilha uma vez por ID, em multipart com as cinco UTMs e o telefone como preenchido. Falhas ficam no log do PHP para conferência manual. O Make recebe JSON com telefone normalizado, UTMs, página e gclid. O visitante pode repetir um envio que falhou com o mesmo ID. O 2xx confirma o recebimento pelo Make. Confira a entrega do WhatsApp no histórico do cenário.

Para testes locais, configure **ambas** as URLs no arquivo ignorado para mocks locais e remova qualquer variável de ambiente que tenha precedência. Acesse `/?make_test=1` com a pasta da LP como raiz do servidor PHP. O parâmetro só marca o JSON. Usá-lo em produção pode gerar aviso real e linha na planilha.

## Publicação no cPanel

1. Abra o Gerenciador de Arquivos do cPanel.
2. Entre em `public_html` do subdomínio `produto.joeweider.com.br`.
3. Envie o arquivo `joe-weider-cpanel.zip`.
4. Extraia o ZIP diretamente dentro de `public_html`.
5. Confirme que `.htaccess`, `robots.txt`, `sitemap.xml`, `llms.txt`, `llm.txt` e a pasta `playbook-treinamento-corporativo` ficaram diretamente em `public_html`.
6. Apague somente o arquivo ZIP do servidor depois de confirmar a publicação.

A raiz do subdomínio redireciona para o slug final. O `.htaccess` também configura HTTPS, cache, compressão e cabeçalhos de segurança compatíveis com Apache/cPanel.

## Otimizações aplicadas

- Layout mobile-first com breakpoints para mobile, tablet, desktop, widescreen e telas 4K.
- Imagens AVIF com fallback JPEG e dimensões declaradas para evitar deslocamento de layout.
- Fade-in acionado por `IntersectionObserver`, com suporte a `prefers-reduced-motion`.
- SEO técnico, Open Graph, Twitter Card, canonical e dados estruturados Schema.org.
- Conteúdo orientado a respostas, FAQ e arquivos `llms.txt`/`llm.txt` para agentes de IA.
- Regras de cache, compressão, HTTPS e segurança no `.htaccess`.

## Pendência comercial

- Substituir o `href="#"` de "Termos de Compra" pelo documento jurídico definitivo.

## Rastreamento

Todos os CTAs de compra direcionam ao botão principal da oferta. Esse botão abre o checkout oficial da Hotmart e preserva os parâmetros de campanha recebidos pela LP. Consulte `RASTREAMENTO-GTM.md` para os seletores, eventos e parâmetros disponíveis aos gestores de tráfego.

## Auditoria local

Lighthouse: Performance 100, Acessibilidade 100, Boas Práticas 100 e SEO 100.
