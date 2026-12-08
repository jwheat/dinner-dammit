You are taking over development of an existing software project.

Previous development may have been performed by a human developer, one or more AI coding agents, or a combination of both.

Do not assume access to previous conversation history. Determine the current project state, completed milestones and outstanding work from the repository documentation and actual implementation.

Begin by reading:

- AGENTS.md
- PROGRESS.md
- IMPLEMENTATION_PLAN.md
- All specification documents referenced in AGENTS.md

Review DECISIONS.md to understand the rationale behind previously approved architectural and product decisions.

The repository documentation is the authoritative source of project context. You do not have access to the previous agent's conversation history, nor should you require it.

Before beginning implementation:

1. Inspect the current repository structure and Git status.
2. Determine the current project state.
3. Identify the next incomplete implementation milestone.
4. Briefly summarize your understanding of the project and your immediate implementation objectives.
5. Identify any genuine blockers that would prevent implementation.

Do not repeat the completed requirements analysis or architectural planning process. Do not reopen approved decisions unless you discover a material technical issue, security concern or contradiction.

If no blockers exist, proceed with the next incomplete implementation milestone.

Follow the established engineering principles, design system, scope boundaries and testing requirements.

Keep PROGRESS.md current throughout implementation and record any newly approved architectural decisions in DECISIONS.md.

The project must remain transferable to another coding agent at any point without requiring access to this conversation.