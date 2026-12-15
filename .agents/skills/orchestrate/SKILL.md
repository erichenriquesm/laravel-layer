---
name: orchestrate
description: Implemente uma funcionalidade SDD coordenando agentes em slices funcionais e frentes paralelas de front-end, back-end e testes a partir de spec.md e seus documentos de suporte. Use para iniciar ou continuar a implementação especificada e integrar as entregas por contrato.
---

Use `--spec [slug]` para selecionar `specs/[slug]/`. Sem argumento, identifique a funcionalidade no contexto; se houver mais de uma candidata, esclareça qual executar. Leia os cinco documentos: `spec.md`, `user_stories.md`, `tests.md`, `DX.md` e `UIUX.md`. Se faltar definição necessária, identifique a lacuna e atualize a especificação no escopo autorizado ou indique `create-spec`.

Um slice é um resultado funcional observável definido na spec. Front-end, back-end e testes são frentes que podem avançar juntas usando contratos compartilhados. Não gere `tasks.md`, arquivos individuais de tarefas, subtarefas numeradas ou um backlog sequencial com outro nome.

## Preparar a execução

Leia o `AGENTS.md`, as rules e as skills aplicáveis do projeto-alvo. Inspecione implementação e evidências existentes antes de decidir o que falta; não confunda um relato antigo de conclusão com validação atual. Consulte documentação e tipos da versão instalada das bibliotecas envolvidas.

Selecione os slices necessários ao objetivo solicitado e confira requisitos, critérios, contratos, versões e dependências reais. Pendências bloqueiam apenas as frentes afetadas. Se uma decisão de produto ou mudança incompatível de contrato for necessária, exponha o impacto e solicite a decisão, continuando o trabalho independente autorizado.

Use schemas e fixtures canônicos do `spec.md` para disponibilizar os mesmos exemplos a produtores e consumidores. Front-end e back-end podem iniciar simultaneamente: o front-end usa mocks compatíveis enquanto o back-end implementa o contrato real. Testes de contrato podem ser preparados em paralelo. Um slice sem interface visual não exige uma frente de front-end.

## Delegar e coordenar

Quando a ferramenta de delegação estiver disponível e seu uso for permitido no ambiente, inicie agentes para as frentes independentes, respeitando a capacidade de concorrência. Cada delegação deve incluir:

- Objetivo observável e ID do slice, RFs, USs, RNs e CAs relevantes.
- Links ou trechos necessários dos cinco documentos e dos contratos com sua versão.
- Diretórios/arquivos sob responsabilidade da frente, arquivos compartilhados e fronteiras que não pode alterar sem coordenação.
- Interfaces consumidas e produzidas, fixtures, testes aplicáveis e evidências esperadas.
- Dependências reais e como trabalhar com mocks enquanto outra frente avança.

Reserve um responsável por arquivo compartilhado, como composição da aplicação, schemas e configuração. Encaminhe alterações nesses pontos ao responsável, em vez de permitir edições concorrentes. Em worktrees separadas, atribua branches e integre alterações de forma explícita; no diretório compartilhado, delimite arquivos antes da escrita. Preserve alterações preexistentes do usuário.

O orquestrador acompanha bloqueios e resultados e mantém código e especificação coerentes. Mudanças em contratos devem atualizar a versão e reconciliar produtores, consumidores, mocks e testes afetados. Não aceite uma alteração unilateral de schema por um agente como nova fonte de verdade.

Se delegação não estiver disponível ou permitida, execute as frentes no mesmo agente e informe essa limitação. Preserve as fronteiras e os contratos, sem simular agentes ou alegar paralelismo que não ocorreu.

## Integrar e validar

Integre as frentes quando as interfaces estiverem compatíveis; a conclusão isolada de front-end ou back-end não significa que o slice está aceito. Substitua mocks pela implementação real na verificação de integração e execute os casos correspondentes em `tests.md`, além dos comandos de validação e build exigidos pelo projeto.

Quando precisar subir serviços, isole o ambiente da worktree. Use portas disponíveis em `3000–3099` para back-end e `5100–5199` para front-end, salvo restrição explícita do projeto, e uma faixa própria para serviços adicionais. Verifique disponibilidade, configure as URLs entre serviços e registre processos e recursos criados. Suba somente o necessário. Ao concluir, falhar ou interromper, encerre apenas os recursos desta execução de forma graciosa e confira a liberação das portas.

Registre em `specs/[slug]/orchestration.md` o estado observado por slice: `em execução`, `bloqueado`, `integrado` ou `validado`, os responsáveis e fronteiras atribuídas, revisão dos contratos, evidências de integração e pendências. Um slice só fica `validado` com seus critérios verificados e testes aplicáveis passando; execução bloqueada ou não realizada permanece explícita. Esse registro descreve resultados e coordenação, sem listar tarefas ou passos futuros de implementação.

Ao continuar uma execução, reconcilie esse registro com o código e os testes atuais. Ao entregar, informe slices integrados/validados, contratos alterados, verificações executadas e limitações. Não publique, implante ou execute integrações externas além do escopo autorizado.
