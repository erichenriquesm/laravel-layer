---
name: run-qa
description: Valide e estabilize uma funcionalidade SDD contra spec.md, histórias, regras e casos de teste, com evidências de integração dos slices, correções de bugs e relatório de QA. Use quando o usuário pedir QA ou validação funcional da implementação.
---

Use `--spec [slug]` para selecionar `specs/[slug]/`. Sem argumento, identifique a funcionalidade no contexto; esclareça apenas ambiguidades relevantes. Leia `spec.md`, `user_stories.md`, `tests.md`, `DX.md` e `UIUX.md`. Mantenha `qa.md` na mesma pasta e evidências em `evidences/`. Registros de orquestração ajudam a localizar entregas, mas não comprovam aceitação.

QA só está **APROVADO** quando todos os critérios aplicáveis ao escopo avaliado foram verificados e atendidos, com os casos de teste correspondentes passando. Não declare a funcionalidade inteira aprovada a partir de alguns slices: identifique o escopo do parecer e os critérios restantes. Casos necessários não executados tornam o parecer bloqueado; falhas observadas tornam o parecer reprovado. Uma área sem aplicação deve ter justificativa, não resultado de sucesso fictício.

## Analisar e preparar

Leia o `AGENTS.md`, as rules existentes e as skills aplicáveis. Mapeie cada critério de `user_stories.md` aos casos de `tests.md`, aos contratos e ao slice correspondente. Verifique regras de negócio e fluxos alternativos. Se faltarem casos de um critério, detalhe-os em `tests.md` antes da validação, sem ampliar o comportamento especificado.

Prepare somente os serviços e os dados necessários. Isole o ambiente da worktree: verifique portas disponíveis em `3000–3099` para back-end e `5100–5199` para front-end, salvo restrição explícita do projeto; reserve uma faixa própria para serviços adicionais. Configure URLs e registre processos e recursos criados. Em APIs ou CLI, use o cliente apropriado; abra navegador somente quando houver interface visual.

## Verificar comportamento e integração

Execute os casos unitários, de integração e E2E de `tests.md` e os comandos de validação e cobertura exigidos pelo projeto. Preserve restrições existentes quanto a serviços reais, credenciais e consumo. Registre os comandos, ambiente, revisão e resultados; não trate um teste ignorado como aprovado.

Nos testes de integração dos slices, verifique produtores e consumidores reais contra os contratos compartilhados. Mocks compatíveis servem ao desenvolvimento paralelo, mas não comprovam que as frentes foram integradas. Confira autenticação, autorização, erros, dados parciais, isolamento e recuperação conforme a especificação. Exercite também os exemplos de DX aplicáveis.

Nos fluxos visuais definidos em `UIUX.md`, use a ferramenta de navegador disponível e verifique estados, navegação por teclado, foco, rótulos, semântica, contraste, mensagens de erro e responsividade nos tamanhos especificados. Investigue console, rede e logs quando houver comportamento inesperado. Capture evidências por critério, protegendo segredos e dados pessoais.

## Corrigir e revalidar

Corrija bugs na causa raiz dentro do escopo autorizado; acrescente regressões significativas e repita os casos afetados e suas integrações. Atualize o catálogo em `tests.md` quando incluir um caso novo. Se a solução exigir mudar produto, contrato incompatível ou escopo, registre o bloqueio e peça a decisão necessária, continuando verificações independentes.

Não altere critérios para fazer uma implementação divergente parecer correta. Encerre a validação com falhas ou bloqueios explícitos quando não puder resolvê-los no escopo disponível.

## Reportar e limpar

Leia [o template de QA](references/TEMPLATE.md) e gere `qa.md` com rastreabilidade por critério e slice, bugs, correções, regressões, evidências e parecer. Diferencie resultado atual de evidência histórica. Não crie arquivos de tarefas nem marque subtarefas como concluídas.

Ao concluir, falhar ou interromper, encerre graciosamente apenas os serviços e recursos iniciados por esta execução e confirme a liberação de portas e bancos temporários. Informe o parecer, o escopo validado e as pendências.
