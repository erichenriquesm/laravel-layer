# Relatório de QA — [Nome da funcionalidade]

## Contexto e parecer

- Data e revisão: [data, branch/commit].
- Escopo: [funcionalidade inteira ou slices e critérios específicos].
- Contratos: [IDs e versões].
- Ambiente: [URLs/portas, dados e dependências reais ou simuladas, sem segredos].
- Parecer: [APROVADO / REPROVADO / BLOQUEADO].
- Critérios: [total no escopo, atendidos, falhos e bloqueados].

## Critérios e integração dos slices

| Critério | Slice | Casos | Resultado | Evidência |
| --- | --- | --- | --- | --- |
| [CA-*] | [SL-*] | [TU-*, TI-*, E2E-*] | [PASSOU/FALHOU/BLOQUEADO] | [link em evidences/ ou saída de comando] |

| Slice/contrato | Frentes integradas | Integração real ou simulada | Resultado e limitação |
| --- | --- | --- | --- |
| [SL-*/CT-*] | [produtor/consumidor] | [como foi verificado] | [resultado] |

## Casos executados e cobertura

| Caso/camada | Comando ou procedimento | Resultado | Evidência e limitações |
| --- | --- | --- | --- |
| [TU-*/TI-*/E2E-*] | [comando real ou referência a tests.md] | [PASSOU/FALHOU/NÃO EXECUTADO/NÃO APLICÁVEL] | [saída/captura/motivo] |

- Cobertura: [valor, meta aplicável, comando e resultado ou não aplicável com justificativa].
- Casos necessários não executados: [IDs e bloqueios; se não houver, declare isso].

## Experiência de uso e DX

[Resultados dos fluxos de UIUX.md, estados, acessibilidade, responsividade e exemplos de DX.md aplicáveis. Inclua links para evidências e justifique áreas não aplicáveis.]

## Bugs, correções e regressões

| ID | Critério/slice | Descrição e severidade | Situação | Correção | Regressão | Evidência |
| --- | --- | --- | --- | --- | --- | --- |
| BUG-[id] | [CA-*/SL-*] | [problema] | [corrigido/aberto/bloqueado] | [arquivo e mudança] | [caso em tests.md e resultado] | [link] |

## Pendências e encerramento

[Limites do parecer, decisões necessárias e critérios fora do escopo. Registre a limpeza dos recursos criados. Uma validação parcial não aprova o restante da funcionalidade.]
