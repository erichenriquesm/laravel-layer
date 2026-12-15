---
name: create-spec
description: Crie, atualize ou migre uma especificação SDD com produto e arquitetura em spec.md e detalhes em tests.md, user_stories.md, DX.md e UIUX.md. Use para definir uma funcionalidade ou substituir documentos legados de PRD, TechSpec e tarefas por slices preparados para orquestração.
---

Use `--spec [slug]` para indicar a funcionalidade em `specs/[slug]/`, com slug em kebab-case. Sem argumento, identifique a funcionalidade pela solicitação e pelos documentos existentes; pergunte somente se houver ambiguidade relevante. A criação ou migração dos documentos não autoriza implementar o produto.

## Fontes de verdade

- `spec.md`: produto na parte 1; arquitetura, contratos compartilhados, decisões de design, explorações e slices na parte 2.
- `user_stories.md`: histórias (`US-*`), regras de negócio (`RN-*`) e critérios de aceitação (`CA-*`) detalhados.
- `tests.md`: estratégia e lista completa de casos aplicáveis (`TU-*`, `TI-*`, `E2E-*`), com resultados esperados e rastreabilidade.
- `DX.md`: experiência de consumo das APIs, SDKs e CLI, configuração e diagnóstico.
- `UIUX.md`: telas, componentes, estados, acessibilidade e fluxos para protótipos.

Mantenha os cinco arquivos, justificando áreas não aplicáveis. Referencie detalhes por links e IDs em vez de duplicá-los no documento principal. Preserve os IDs existentes mesmo que usem outra grafia; crie novos IDs sem colisões. Não gere tarefas, subtarefas, checklists de implementação ou ordem sequencial de desenvolvimento.

## Explorar e esclarecer

Leia o `AGENTS.md` e as rules existentes do projeto-alvo, os documentos atuais e o código relacionado. Identifique componentes, consumidores, integrações, persistência, testes e infraestrutura. Consulte as skills aplicáveis e a documentação da versão instalada antes de definir APIs de bibliotecas. Explore o repositório com as ferramentas disponíveis, sem depender de um agente ou ferramenta com nome específico.

Conserve overview, decisões e explorações existentes. Distinga comportamento implementado, requisito desejado, hipótese e dúvida aberta. Não transforme uma escolha legada em requisito sem sua justificativa. Pergunte sobre decisões que alterem escopo ou contratos e que as fontes não resolvam; registre premissas de baixo impacto. Documentação pública esclarece tecnologia, mas não substitui decisões de negócio do usuário.

## Redigir o conjunto modular

Leia os templates correspondentes e preencha-os com informações da funcionalidade, removendo orientações entre colchetes:

- [spec.md](references/spec.md): estrutura principal, incluindo catálogo de contratos e slices.
- [user_stories.md](references/user_stories.md): comportamentos e critérios detalhados.
- [tests.md](references/tests.md): casos, ambiente e cobertura.
- [DX.md](references/DX.md): uso das interfaces por desenvolvedores.
- [UIUX.md](references/UIUX.md): experiência e insumos para protótipos.

Detalhe contratos compartilhados o suficiente para que produtores e consumidores possam ser implementados em paralelo: versão, esquema, validações, erros, exemplos de sucesso e degradação. Os contratos são canônicos no `spec.md`; exemplos de uso em DX e fixtures de testes devem referenciá-los.

Defina slices por resultado funcional observável, com IDs estáveis descritivos como `SL-consulta-clima`. Para cada slice, registre RFs, USs, RNs, CAs, contratos, frentes aplicáveis, fronteiras de arquivos, pontos compartilhados e evidência de integração. Front-end e back-end do mesmo slice podem começar juntos com mocks derivados do contrato. Declare dependências reais de contrato, dados ou infraestrutura e o que pode prosseguir simulado; não imponha dependência entre frentes apenas porque uma consome a API da outra. Não invente interface, SDK ou CLI para preencher o template.

## Migrar documentos legados

Quando houver PRD, TechSpec e arquivos de tarefas:

1. Inventarie requisitos, histórias, regras, critérios, contratos, testes, decisões, explorações, dúvidas e evidências, incluindo conteúdo exclusivo dos arquivos de tarefas.
2. Distribua o conteúdo entre os cinco documentos conforme suas fontes de verdade. Converta escopo funcional em slices, eliminando numeração de execução, subtarefas e dependências meramente sequenciais. Preserve dependências técnicas reais.
3. Preserve evidências verificáveis e pendências de testes no `tests.md`. Uma marca legada de conclusão não comprova validação atual: registre sua origem e data ou indique ausência de evidência. Não afirme que testes foram executados durante a migração.
4. Registre no `spec.md` os caminhos de origem e a revisão Git quando disponível, o mapeamento dos IDs e conflitos ou lacunas encontrados. Preserve diferenças não resolvidas como decisões pendentes, sem inventar consenso.
5. Confira a rastreabilidade e atualize os links e consumidores dos documentos antigos. Remova os PRDs, TechSpecs e arquivos de tarefas substituídos somente após preservar seu conteúdo útil. Se não houver histórico recuperável, preserve uma cópia externa ao conjunto ativo antes da remoção. Não mantenha duas especificações ativas concorrentes.

## Conferir e entregar

Verifique se todo requisito tem critério de aceitação e slice, e se todo critério tem caso de teste aplicável. Confira os links, os IDs e a compatibilidade dos exemplos e fixtures com os contratos. Confirme que a parte 1 trata produto, a parte 2 trata técnica e os detalhes de suporte estão nos arquivos dedicados. Pendências que impedem execução devem identificar os slices afetados.

Salve em `specs/[slug]/` e reporte os cinco caminhos, os slices e as decisões ainda pendentes. Não inicie implementação como efeito da criação da especificação.
