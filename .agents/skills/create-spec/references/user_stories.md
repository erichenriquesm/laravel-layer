# Histórias de usuário e regras — [Nome da funcionalidade]

Referência: [especificação](spec.md). Este documento define os comportamentos detalhados; os casos que os verificam ficam em [tests.md](tests.md).

## Perfis e contexto

[Atores principais e secundários, permissões e necessidades.]

## Histórias de usuário

### US-[id] — [Título]

Como [ator], quero [ação] para [benefício].

- Requisitos: [RF-* da spec].
- Slice: [SL-* com link para spec.md].
- Precondições e gatilho: [contexto e ação inicial].
- Fluxo principal: [interações e resultados de uso; não são passos de implementação].
- Fluxos alternativos e casos de borda: [falhas, ausência, acesso e recuperação].
- Regras: [RN-*].
- Aceitação: [CA-*].

[Repita para cada história, preservando os IDs legados existentes.]

## Regras de negócio

### RN-[id] — [Nome]

[Condição, regra, exceções e resultado observável. Indique origem e decisões pendentes quando necessário.]

- Histórias e requisitos: [US-*, RF-*].
- Critérios: [CA-*].

[Repita para cada regra. Não confunda regras do negócio com escolhas internas de implementação.]

## Critérios de aceitação

### CA-01

Dado [contexto], quando [ação], então [resultado observável e verificável].

- Histórias, regras e requisitos: [US-*, RN-*, RF-*].
- Slice: [SL-*].
- Casos: [links para TU-*, TI-*, E2E-* em tests.md].

[Repita para cada critério. Cubra comportamento esperado, alternativo e limites relevantes sem fixar detalhes internos ou valores voláteis.]

## Matriz de rastreabilidade

| Requisito | História | Regras | Critérios | Slice |
| --- | --- | --- | --- | --- |
| RF1 | [US-*] | [RN-* ou não aplicável] | [CA-*] | [SL-*] |

## Questões de negócio pendentes

[Decisão necessária, fonte e impacto nos critérios e slices. Se não houver, declare isso.]
