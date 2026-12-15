# Especificação — [Nome da funcionalidade]

- Identificador: [slug]
- Revisão da especificação: [versão/data]
- Estado: [rascunho / pronto para orquestração / em evolução]

## Documentos de suporte

| Documento | Conteúdo |
| --- | --- |
| [Histórias e regras](user_stories.md) | Histórias, regras de negócio e critérios de aceitação detalhados. |
| [Testes](tests.md) | Casos de teste e resultados esperados por camada. |
| [DX](DX.md) | Consumo de APIs, SDKs, CLI e operação pelo desenvolvedor. |
| [UI/UX](UIUX.md) | Telas, componentes, estados e fluxos para protótipos. |

## Parte 1 — Definições de produto

### Overview

[Problema, público, contexto e valor esperado. Preserve a visão geral existente e diferencie a situação atual do comportamento desejado.]

### Objetivos e resultados mensuráveis

| Objetivo | Indicador | Critério de sucesso |
| --- | --- | --- |
| [objetivo] | [indicador observável] | [meta ou decisão pendente] |

### Escopo e requisitos

| ID | Capacidade | Resultado esperado | Critérios detalhados |
| --- | --- | --- | --- |
| RF1 | [capacidade de produto] | [resultado em alto nível] | [CA-01](user_stories.md#ca-01) |

### Restrições e premissas de produto

[Protocolos obrigatórios, privacidade, metas de escala e desempenho, integrações impostas, limites de domínio e premissas ainda não comprovadas. Referencie regras detalhadas em user_stories.md.]

### Fora do escopo

[Exclusões explícitas e limites da funcionalidade.]

## Parte 2 — Definições técnicas

### Arquitetura e fluxo de dados

[Descreva o fluxo completo, reaproveitamento da solução atual e fronteiras entre componentes. Inclua diagrama quando esclarecer a integração.]

| Componente | Responsabilidade | Local no projeto | Interfaces e dependências |
| --- | --- | --- | --- |
| [componente] | [responsabilidade] | [caminho existente ou proposto] | [contratos consumidos/produzidos] |

### Contratos compartilhados

#### CT-[nome] — [propósito]

- Versão: [versão do contrato]
- Produtor e consumidores: [componentes e frentes]
- Interface: [método/rota/evento/assinatura, autenticação e autorização]
- Regras relacionadas: [links para RN-* em user_stories.md]

| Campo | Tipo | Obrigatório | Validação, unidade ou semântica de ausência |
| --- | --- | --- | --- |
| [campo] | [tipo] | [sim/não] | [limites, nulos, defaults e formato] |

[Inclua entrada e saída representativas no formato do projeto; referencie esquemas versionados existentes quando aplicável. Cubra sucesso, vazio, dados parciais e erros aplicáveis sem repetir payloads já definidos.]

| Erro | Status ou sinalização | Condição | Comportamento esperado do consumidor |
| --- | --- | --- | --- |
| [código] | [HTTP/evento/retorno] | [condição] | [tratamento] |

[Defina ordenação, paginação, idempotência, concorrência, cancelamento e compatibilidade quando aplicáveis. Indique onde estarão schemas e fixtures compartilhados e como verificar sua conformidade. DX.md documenta o uso, tests.md detalha a verificação e UIUX.md descreve os estados visuais associados. Repita este bloco para cada contrato.]

### Modelos internos e persistência

[Entidades, campos, relacionamentos, migrações, retenção, endereçamento e isolamento. Inclua tabelas e exemplos apenas onde não houver contrato canônico equivalente acima.]

### Integrações e resiliência

| Dependência | Dados enviados/recebidos | Autenticação | Falhas e mitigação |
| --- | --- | --- | --- |
| [serviço] | [dados e mapeamentos] | [referência à configuração] | [timeout, orçamento, repetição e degradação] |

[Documente parâmetros fixos, normalização, limites externos e compatibilidade com as versões instaladas.]

### Segurança e observabilidade

[Fronteiras de confiança, segredos, dados sensíveis, acesso, logs, traces, métricas, correlação e uso da infraestrutura existente.]

### Decisões de design

| ID | Decisão | Justificativa | Alternativas e trade-offs |
| --- | --- | --- | --- |
| DEC-[nome] | [decisão] | [evidência ou restrição] | [alternativas avaliadas e motivos] |

### Explorações, riscos e questões abertas

| ID | Exploração ou questão | Evidência e conclusão atual | Impacto e slices afetados |
| --- | --- | --- | --- |
| EXP-[nome] | [hipótese, spike, risco ou dúvida] | [fonte, resultado ou pendência explícita] | [impacto e condição de resolução] |

### Slices para orquestração

Os slices agrupam resultados funcionais. A posição no documento não indica ordem de execução. Frentes de front-end, back-end e testes podem avançar simultaneamente a partir dos contratos.

| Slice | Resultado observável | RFs | USs, RNs e CAs | Contratos | Frentes aplicáveis | Dependências reais |
| --- | --- | --- | --- | --- | --- | --- |
| SL-[nome] | [resultado completo para o usuário/integrador] | [RFs] | [IDs com links para user_stories.md] | [CT-* e versão] | [front-end/back-end/testes/outras ou não aplicável] | [contrato, infraestrutura ou dados; indique se permite mock] |

#### SL-[nome]

- Fronteiras: [componentes e diretórios de cada frente; pontos de composição compartilhados].
- Execução paralela: [o que cada frente consegue produzir usando o contrato e as mesmas fixtures, sem aguardar outra implementação].
- Referências: [links para casos em tests.md, uso em DX.md e telas/fluxos em UIUX.md].
- Integração: [compatibilidade observável entre produtor e consumidor e condição de aceite do slice completo].

[Repita para cada slice. Não transforme camadas técnicas em tarefas ordenadas. A atribuição de agentes, as reservas de arquivos e os resultados de execução pertencem ao registro de orquestração.]

### Restrições do projeto e referências

[AGENTS.md, rules e skills aplicáveis; versões consultadas e caminhos de código relevantes. Registre desvios justificados.]

### Proveniência e migração

[Se houver migração: fontes legadas, revisão Git, mapeamento de IDs preservados e conflitos. Link para evidências transferidas a tests.md. Para especificação nova, informe que não há fontes legadas.]
