---
name: engineering-guidelines
description: Project guidance for changes involving queued listeners, migrations, sensitive data, or code review. Read alongside module-architecture and module-testing where applicable.
---

# Engineering guidelines

These guidelines apply to new or changed behavior. They do not assert that existing code already satisfies them. Follow the project's architecture and testing skills; do not add infrastructure without a concrete need.

## Queued listeners

- Keep event payloads minimal: identifiers and values needed to describe the fact. Do not put passwords, tokens, or unnecessary personal data in events, logs, or failed jobs. Decide whether the listener needs the state at the time of the event or current state before choosing what to include.
- Account for retries and redelivery. Make effects idempotent where duplicates would be harmful, and do not assume messages arrive in order. For external effects, define how the external provider handles idempotency; a local database transaction alone cannot guarantee it.
- When work depends on committed database state, dispatch the queued work after commit. If losing the event between commit and publication is unacceptable, consider a transactional outbox as an explicit design decision.
- Bound retries and backoff, distinguish permanent from transient failures, and set appropriate timeouts for external calls. Make failures observable using the queue facilities actually configured for the deployment.

## Database changes

- Use a new migration to correct one already applied in a shared environment. Keep changes focused and document any irreversible data transformation or rollback limitation.
- Consider existing data, indexes, constraints, and compatibility with the running application before altering a schema. For changes deployed while old and new code coexist, use an expand-and-contract sequence when necessary.
- Use database constraints for invariants that must survive concurrent writes. Add indexes for actual access patterns rather than guessing.

## Sensitive data

- Collect and expose only fields needed by the use case. Output DTOs should explicitly control their fields and authorization should govern access to another user's data.
- Never log passwords, bearer tokens, API keys, or complete request and response payloads containing secrets. Avoid personal data in logs; use an identifier when sufficient.
- Use fictional or properly anonymized data in development and tests. Do not assume masking alone makes a production dataset anonymous.

## Code review

- Trace changed behavior across callers, contracts, persistence, and tests. For each finding, cite the relevant file and line, explain a concrete failure scenario and impact, and identify the applicable project rule when relevant.
- Check plausible counterexamples and existing handling before reporting an issue. Separate defects introduced or worsened by the change from pre-existing issues, and state what was not reviewed or verified.
- Prioritize behavior, security, data integrity, and integration. Avoid speculative findings and style preferences without a project rule or demonstrable impact.

Adapted from [eng-kit](https://github.com/GuDemori/eng-kit), revision `228b5c24228b76c24fda318708d36d6c8d4ec0c2`.
