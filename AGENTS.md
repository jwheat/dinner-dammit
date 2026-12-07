# Project Kickoff: What the Hell's for Dinner?

We are building **What the Hell's for Dinner?**, a Green Mohawk Labs project.

**Tagline:** Dinner. Figured out.

## Project Documentation

Before writing any application code, read the following documents in their entirety:

- `PRODUCT.md` — Product vision, philosophy, terminology and roadmap.
- `MVP.md` — Authoritative functional requirements, scope and acceptance criteria.
- `DATA_MODEL.md` — Proposed database architecture, relationships, constraints and data integrity.
- `DESIGN.md` — Authoritative visual identity, design system, component guidelines, responsive behavior and brand personality.
- `RECIPE_ENGINE.md` — Future recipe architecture and functionality. Reference only during MVP development.
- `PROGRESS.md` - Current progress made by the various agents work on this application.
- `DECISIONS.md` - A record of decisions made after conversation with a human.
- `IMPLEMENTATION_PLAN.md` - containing the approved implementation phases, dependencies, deliverables, acceptance criteria and testing requirements.
- `PROGRESS.md` Current project state, completed planning activities, outstanding decisions and the next actionable task.
- `DECISIONS.md` - captures the approved decisions and their rationale.

If any specifications conflict, identify the conflict and request clarification rather than silently making assumptions.

## Session Continuity and Model Handoffs

This project may be developed using multiple AI coding agents and language models. Do not assume previous conversation context is available.

At the beginning of each session:

- Review the project specifications.
- Read PROGRESS.md and DECISIONS.md.
- Inspect the current Git status and recent commits.
- Verify the actual implementation before assuming documented tasks are complete.
- Resume from the current implementation milestone.

## Throughout implementation:

- Update PROGRESS.md after completing meaningful tasks or milestones.
- Record approved architectural and product decisions in DECISIONS.md, including the reasoning behind them.
- Record unresolved issues, failing tests and incomplete functionality.
- Keep documentation synchronized with the actual implementation.
- Never record credentials, secrets or sensitive configuration values.

The repository must contain sufficient context for another developer or AI coding agent to continue development without access to previous conversations.

## Technology Stack

- Laravel
- React
- Inertia.js
- TypeScript
- Tailwind CSS
- MySQL
- Laravel Fortify for authentication

Use current, stable, mutually compatible versions of these technologies.

## Product Philosophy

This is a meal planning application first, not a recipe management application.

Users should be able to capture meal ideas, organize their household menu, plan upcoming meals and rediscover previous meals with minimal effort.

Prioritize reducing decision fatigue and minimizing data entry.

## Design Direction

Follow DESIGN.md throughout implementation.

The visual identity combines the warmth of a modern kitchen with the playful personality of a retro diner.

**Brand principle: Sophisticated design. Unsophisticated sense of humor.**

- Establish centralized design tokens before building application screens.
- Use the specified color palette and typography.
- Create reusable, consistent UI components.
- Design mobile-first while providing an intentional desktop experience.
- Avoid generic SaaS dashboard aesthetics.
- Make food photography optional.
- Ensure the application looks polished even when menu items contain only text.
- Incorporate the documented brand personality and humorous microcopy where appropriate.
- Keep navigation, validation, accessibility and destructive actions clear and predictable.
- Prioritize light mode for the MVP.

Do not introduce alternative color palettes, typography or visual conventions without approval.

## Engineering Principles

- Prioritize simplicity, maintainability and readability.
- Enforce household-level data isolation throughout the application.
- Implement authorization and validation on the server.
- Use reusable components without introducing unnecessary abstractions.
- Maintain a clear separation between reusable menu items and scheduled meals.
- Preserve historical meal information.
- Support multiple dishes within a scheduled meal.
- Implement automated meal planning using deterministic rules and weighted selection rather than an LLM.
- Write automated tests for critical business logic, authorization and data integrity.
- Include appropriate loading, empty, success and error states.
- Avoid premature optimization and unnecessary dependencies.

## Scope Boundaries

Do not implement the following during the MVP:

- Full recipe management
- Recipe grid rendering
- Ingredient management
- Grocery list generation
- Community meal sharing
- Public recipe discovery
- AI integrations
- Subscription billing

These are potential future capabilities, not current implementation requirements.

The architecture should accommodate future expansion without prematurely implementing it.

## Initial Review

Before writing application code:

1. Review all five specification documents.
2. Identify inconsistencies, ambiguities and missing requirements.
3. Identify architectural or security concerns.
4. Recommend any necessary changes to the specifications.
5. Present the proposed application structure.
6. Present a phased implementation plan with dependencies and milestones.
7. Identify decisions that require product owner approval.

Do not begin implementation until the plan has been reviewed and approved.

## Implementation Approach

Once approved, proceed incrementally.

Establish the application foundation, design system, authentication and household architecture before implementing the core meal planning features.

For each implementation phase:

- Identify the requirements being addressed.
- Implement the necessary functionality.
- Write and execute relevant automated tests.
- Verify responsive behavior and consistency with DESIGN.md.
- Report completed functionality, outstanding issues and any deviations from the specifications.
- Update relevant documentation when approved architectural decisions change.

Do not silently expand the scope.

The objective is a polished, functional, deployable MVP that real households can begin using immediately.

Build something useful, delightful and uncomplicated.

Let's figure out what the hell we're having for dinner.