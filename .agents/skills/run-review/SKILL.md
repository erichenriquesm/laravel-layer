---
name: run-review
description: Revise e estabilize a implementação de uma funcionalidade SDD quanto às regras do projeto, spec.md, contratos compartilhados e integração dos slices, com testes e relatório de código. Use quando o usuário pedir revisão de código ou verificação de aderência técnica à especificação.
---

Use `--spec [slug]` para selecionar `specs/[slug]/`. Sem argumento, identifique a funcionalidade no contexto; esclareça apenas ambiguidades relevantes. Leia os cinco documentos para entender produto, arquitetura, comportamento, testes e experiências esperadas. Grave `codereview.md` na mesma pasta. Use `orchestration.md`, quando existente, apenas como registro de coordenação e evidências a conferir.

## Definir o escopo

Leia o `AGENTS.md`, as rules existentes e as skills aplicáveis. Identifique alterações e slices incluídos no pedido e registre branch/revisão. Compare as mudanças com os contratos e decisões da parte 2 de `spec.md`, os critérios de `user_stories.md`, os casos de `tests.md` e as interfaces descritas em DX e UI/UX. Não use uma lista de tarefas como definição de completude.

## Revisar conformidade e integração

Confira as regras aplicáveis e registre cada violação com sua origem e o trecho afetado. Verifique componentes, modelos de dados, persistência, integrações, erros, segurança e observabilidade segundo a especificação e as versões instaladas.

Para cada slice avaliado, confira se o comportamento está representado no código, se os requisitos e critérios estão rastreados e se os testes aplicáveis existem. Verifique a compatibilidade de produtores, consumidores, mocks e fixtures com o contrato e sua versão. Dê atenção a arquivos compartilhados, pontos de composição e alterações incompatíveis introduzidas por frentes diferentes. Uma frente isolada ou funcionando apenas com mocks não comprova a integração do slice.

Confira se exemplos de DX e fluxos de UI/UX permanecem compatíveis com a implementação, sem duplicar a validação funcional detalhada do QA. Ausência de uma interface que não faz parte do escopo não é defeito.

## Validar, corrigir e revalidar

Execute os comandos de teste, validação, build e cobertura aplicáveis definidos no projeto, incluindo casos dos contratos e slices afetados. Não presuma ferramentas ou comandos inexistentes. Respeite restrições sobre provedores reais e consumo. Registre comandos, resultados, testes ignorados e bloqueios.

Se precisar executar serviços, isole a worktree usando portas disponíveis em `3000–3099` para back-end e `5100–5199` para front-end, salvo restrição explícita do projeto, e uma faixa própria para serviços adicionais. Verifique as portas, configure URLs e registre recursos criados.

Corrija causas raiz no escopo da revisão e repita as verificações afetadas. Crie regressões quando o defeito justificar e mantenha `tests.md` coerente. Se a correção exigir mudar produto, contrato incompatível ou escopo, registre o bloqueio e solicite decisão, sem paralisar a revisão independente. Não reescreva a especificação apenas para legitimar uma divergência.

## Emitir parecer e limpar

Leia [o template de revisão](references/TEMPLATE.md) e gere `codereview.md` com achados, localização, impacto, correções, aderência técnica e evidências por slice. Use:

- **APROVADO**: escopo avaliado conforme a spec e as rules, sem problemas pendentes e com todas as verificações aplicáveis passando.
- **APROVADO COM RESSALVAS**: verificações aplicáveis passando e apenas recomendações não bloqueantes, com impacto explícito.
- **REPROVADO**: falha de teste ou problema bloqueante de implementação, contrato, segurança ou conformidade.
- **BLOQUEADO**: faltam condições ou decisões para concluir verificações necessárias, sem atribuir sucesso ao que não foi executado. Se já houver falha comprovada, registre também a reprovação correspondente.

Limite o parecer aos slices e à revisão efetivamente avaliados. Não gere tarefas de implementação. Ao concluir, falhar ou interromper, encerre graciosamente apenas serviços e recursos iniciados por esta execução e confirme a liberação das portas. Informe o parecer, as correções e as limitações.
