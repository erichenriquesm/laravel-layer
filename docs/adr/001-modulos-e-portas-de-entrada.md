# ADR 001 — Organizar a aplicação em módulos verticais com portas de entrada

## Status

Aceita e implementada.

## Contexto

O Laravel Layer serve de base para APIs. `1afe697` introduziu contratos para as actions e providers por área. `7af9035` consolidou as fatias verticais em `modules/`, reunindo as camadas de cada módulo. [Arquitetura](../../README.md#arquitetura)

## Problema

Separar a entrada HTTP dos casos de uso e permitir que cada módulo componha as próprias dependências sem acrescentar abstrações de persistência que o CRUD ainda não exige.

## Alternativas consideradas

O histórico registra a organização anterior em `domain/`, com componentes de Auth em `app/`. O README da refatoração `1afe697` registra a discussão entre Eloquent direto e portas de saída para persistência.

## Decisão

Organizar cada capacidade em um módulo com actions, contratos de entrada e providers descobertos por convenção. O controller delega ao contrato, e a action usa Eloquent e os recursos de Laravel e Passport diretamente. [Descoberta de módulos](../../app/Providers/ModuleServiceProvider.php) · [Actions de Auth](../../modules/Auth/Actions)

## Justificativa

Os contratos deixam o consumidor independente da implementação da action. Manter Eloquent direto preserva a expressividade das consultas e evita o custo das abstrações intermediárias para operações de CRUD. O nome `modules/` reflete o conteúdo de cada fatia, que abrange várias camadas. [Arquitetura](../../README.md#arquitetura) · [Teste de substituição do contrato](../../modules/Auth/Tests/Feature/LoginBindingSwapTest.php)

## Consequências positivas

Cada módulo registra seus bindings e rotas no próprio provider. Um teste HTTP pode trocar a implementação de uma action pelo contêiner.

## Consequências negativas

A implementação dos casos de uso continua acoplada ao Laravel. Testes de persistência e autenticação precisam inicializar a aplicação.

## Trade-offs

A substituição das actions ocorre na entrada. Na persistência, a simplicidade das consultas vem com menor isolamento do framework.

## Condições para reconsiderar a decisão

A orientação registrada é considerar uma porta de saída quando aparecer uma segunda implementação real. [Orientação arquitetural](../../.claude/skills/module-architecture/SKILL.md#mental-model-driver-ports-yes-driven-ports-no)
