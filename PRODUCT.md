# What the Hell's for Dinner?

**Dinner. Figured out.**

A Green Mohawk Labs project.

## Vision
Help households remember what they eat, decide what to eat next, and coordinate meals without requiring recipes. Dinner is the primary use case; breakfast, brunch and lunch are supported without creating separate workflows.

## Problem
Meal planning is recurring cognitive work. Households forget past meals, repeat favorites unintentionally, and struggle to coordinate decisions. Recipe-first products impose unnecessary entry work when a simple idea is enough.

## Product principles
- A meal idea needs only a name. Recipes are optional future enrichment.
- Capture ideas while planning; the household's collection grows naturally.
- Shared household data, individual identities.
- Distinguish planned meals from meals actually eaten; skipped meals retain their planned entry without contributing to consumption history.
- Prefer useful defaults, mobile-first interaction and minimal entry friction.
- Automation suggests; humans decide. Never silently overwrite plans or relax restrictions.

## Vocabulary
| Term | Meaning |
|---|---|
| The Kitchen | Household and its members |
| The Menu | Reusable private meal and dish ideas |
| The Calendar | Upcoming plans and past meals |
| Plan It for Me | Generate a proposed plan from the Menu |
| The Cookbook | Future detailed recipes |
| The Shopping List | Future consolidated ingredients |
| The Specials Board | Future community discovery |

## Implementation terminology mapping (resolved)

The following resolved mappings are authoritative for implementation:

- The Kitchen = the household and its membership.
- The Menu = reusable private meal and dish ideas (`menu_items`).
- The Calendar = upcoming plans and past meals (`meal_plans` and `meal_plan_items`).
- History = a derived view of meal plans marked as eaten.
- The Cookbook = future detailed recipes.

## Primary users
Couples, families and individuals who repeatedly decide what to eat. A household may have one or many members. Each member signs in independently.

## Core journey
Create a Kitchen; add ideas or select starter ideas; schedule dinner; optionally generate a week or more; adjust and confirm the plan; mark meals eaten or skipped; rediscover ideas using history.

## Roadmap
1. MVP: shared kitchens, Menu, calendar, meal history, deterministic planning, starter ideas.
2. How the Hell Do I Make It?: structured recipes, visual recipe grid, cooking mode and serving scaling.
3. What the Hell Do We Need?: ingredient normalization, grocery aggregation, shared shopping checklist.
4. What the Hell Is Everyone Else Eating?: opt-in community publishing, simple ideas and full recipes, importing into private menus, moderation.

Future ideas: Dinner Roulette, seasonal menus, household requests, rediscovery of neglected favorites, leftovers linked to prior meals, saved meal combinations.

## Success measures
Time to first planned meal; time to create an idea; households completing a weekly plan; repeat weekly planning; percentage of generated suggestions accepted; history completion rate. Collect only privacy-conscious telemetry if implemented; no analytics integration required for MVP.

## Proposed implementation
Laravel, React, Inertia, TypeScript, Tailwind, MySQL and Fortify-based authentication. Responsive web app first; installable PWA is optional after core functionality. No LLM or external recipe API required for MVP. Exact versions and hosting remain open.
