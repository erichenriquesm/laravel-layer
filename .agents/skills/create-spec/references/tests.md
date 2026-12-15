# Testes — [Nome da funcionalidade]

Referências: [especificação e contratos](spec.md), [histórias, regras e aceitação](user_stories.md), [DX](DX.md) e [UI/UX](UIUX.md).

## Estratégia e ambiente

[Comandos reais do projeto, camadas aplicáveis, metas de cobertura já definidas, preparação de dados, isolamento, limpeza e dependências. Justifique camadas não aplicáveis. Use fakes nas fronteiras externas e fixtures compatíveis com os contratos. Distinga validação determinística de verificações com serviços reais; preserve restrições de execução e consumo existentes.]

## Fixtures e contratos

| Contrato e versão | Schema/fixture canônica | Cenários | Verificação de conformidade |
| --- | --- | --- | --- |
| [CT-*] | [caminho definido na spec] | [sucesso, vazio, parcial e erro aplicáveis] | [como produtor, consumidor e mocks usam o mesmo esquema] |

## Testes unitários

| ID | Caso | RFs/RNs/CAs | Slice | Entrada e precondição | Resultado esperado | Arquivo existente ou proposto |
| --- | --- | --- | --- | --- | --- | --- |
| TU-01 | [caso] | [IDs] | [SL-*] | [dados e limites] | [asserção observável] | [caminho] |

[Inclua todos os casos unitários aplicáveis, incluindo limites e falhas.]

## Testes de integração

| ID | Caso e fronteira integrada | CAs | Slice/contrato | Preparação | Resultado esperado | Arquivo existente ou proposto |
| --- | --- | --- | --- | --- | --- | --- |
| TI-01 | [componentes reais integrados] | [CA-*] | [SL-*/CT-*] | [servidor, dados, dependências simuladas] | [asserção de integração] | [caminho] |

[Cubra contratos produtor/consumidor, persistência, isolamento, falhas, concorrência e cancelamento conforme aplicável.]

## Testes ponta a ponta

| ID | Jornada | CAs | Slice | Interface e ambiente | Resultado esperado | Automação/evidência prevista |
| --- | --- | --- | --- | --- | --- | --- |
| E2E-01 | [jornada completa] | [CA-*] | [SL-*] | [navegador, HTTP ou CLI e dependências] | [resultado para o usuário] | [caminho/comando e restrições] |

[Inclua acessibilidade e responsividade quando houver interface visual. Especifique jornadas por HTTP ou CLI quando apropriado, sem exigir navegador para APIs.]

## Cobertura dos critérios

| Critério | Casos unitários | Casos de integração | Casos E2E | Lacunas ou justificativa |
| --- | --- | --- | --- | --- |
| [CA-*] | [TU-* ou não aplicável] | [TI-* ou não aplicável] | [E2E-* ou não aplicável] | [cobertura ou pendência] |

## Evidências existentes e pendências

| Caso ou validação | Resultado registrado | Data/revisão/ambiente | Origem da evidência | Limitação ou pendência |
| --- | --- | --- | --- | --- |
| [ID/comando] | [passou/falhou/não executado/bloqueado/relato legado sem evidência] | [contexto conhecido] | [link ou referência Git] | [limitação] |

[Separe evidência histórica de execução atual. Resultados de QA ficam em qa.md; não atribua aprovação a casos apenas planejados ou marcados como concluídos nos documentos legados.]
