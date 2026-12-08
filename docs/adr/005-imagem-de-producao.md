# ADR 005 — Empacotar nginx e PHP-FPM em uma imagem de produção

## Status

Aceita e implementada.

## Contexto

O ambiente de desenvolvimento usa Docker Compose para montar o código e iniciar o nginx separadamente do PHP-FPM. O commit `24888cd` registra a necessidade de uma imagem executável em um orquestrador como ECS. [Imagem de produção](../../README.md#imagem-de-produção)

## Problema

Fornecer um artefato de produção que sirva HTTP com o código da aplicação e funcione sem os volumes e contêineres do ambiente de desenvolvimento.

## Alternativas consideradas

O histórico registra a imagem PHP-FPM dependente do Compose e a imagem de produção autocontida. Não foi encontrada uma comparação histórica entre essa imagem e outras topologias de produção com nginx e PHP-FPM separados.

## Decisão

Usar o alvo `production` com código, nginx e PHP-FPM no mesmo contêiner. Gerar caches com a configuração recebida na inicialização. O entrypoint coordena os dois processos no serviço web, e a imagem permite executar comandos separados para worker ou migrações. [Dockerfile](../../Dockerfile) · [Entrypoint](../../docker/production/entrypoint.sh)

## Justificativa

`24888cd` registra que a imagem anterior dependia de tarefas que o Compose realizava no desenvolvimento. O artefato autocontido permite que o orquestrador execute o serviço web a partir da própria imagem. [Imagem de produção](../../README.md#imagem-de-produção)

## Consequências positivas

O mesmo artefato pode servir HTTP, executar um worker ou rodar migrações com comandos distintos. O CI verifica a inicialização, a resposta HTTP e a parada do serviço web. [Verificação no CI](../../.github/workflows/ci.yml)

## Consequências negativas

O entrypoint precisa supervisionar os dois processos e coordenar seu desligamento. A queda de qualquer um encerra o contêiner web.

## Trade-offs

Uma unidade de implantação simplifica o empacotamento, com escala e reinício conjuntos de nginx e PHP-FPM.

## Condições para reconsiderar a decisão

Como critério de revisão futura, propõe-se reavaliar o empacotamento se nginx e PHP-FPM precisarem de ciclos de atualização, escala ou isolamento independentes.
