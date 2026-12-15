# Developer Experience — [Nome da funcionalidade]

Referências: [especificação e contratos canônicos](spec.md), [regras de negócio](user_stories.md) e [testes](tests.md).

## Público e primeiro uso

[Quem integra ou opera a funcionalidade e qual resultado deve obter no primeiro uso. Declare APIs, SDKs e CLI não aplicáveis com justificativa. Não crie superfícies novas apenas para preencher este documento.]

## Preparação do ambiente

[Pré-requisitos e comandos existentes para instalar, configurar, executar e validar. Liste nomes e finalidade das variáveis, sem valores secretos. Diferencie desenvolvimento, teste e produção.]

## APIs de alto nível

### [Nome da operação]

- Contrato: [link para CT-* e versão no spec.md].
- Objetivo: [resultado para o integrador].
- Uso mínimo: [exemplo executável ou representativo usando o contrato canônico].
- Resultado e próximos passos: [o que consumir e como continuar o fluxo].
- Diagnóstico: [erros, correlação e recuperação; referencie os códigos da spec].

[Cubra autenticação, sequência de uso, paginação, limites, concorrência e repetição quando aplicáveis. Não duplique a definição de schemas.]

## SDKs

[SDKs existentes ou explicitamente previstos no escopo, linguagens, instalação, inicialização, operação principal, tratamento de erros e compatibilidade. Caso contrário, registre não aplicável.]

## CLI

[Comandos existentes ou previstos, argumentos, entrada/saída, códigos de saída e exemplos. Inclua modo não interativo quando fizer parte do contrato. Caso contrário, registre não aplicável.]

## Desenvolvimento em paralelo

[Como subir mocks e consumir fixtures canônicas por contrato/versão, apontar o cliente para mocks ou implementação real e executar a verificação de compatibilidade. Indique comandos existentes ou propostos como tal.]

## Operação e diagnóstico

[Logs, traces, métricas, acesso operacional, mensagens de erro úteis, cuidados com dados sensíveis e procedimentos de limpeza.]

## Compatibilidade e evolução

[Versões suportadas, alterações incompatíveis, deprecações e migração de consumidores, quando aplicável.]
