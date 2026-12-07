# Recipe engine

**FUTURE DEVELOPMENT ONLY. Not part of MVP.**

## Vision
A recipe is a structured process, not a wall of prose. The supplied Classic Cocoa Brownies reference uses a grid read left to right and top to bottom: preparation instructions span the full width; ingredients occupy left-hand rows; operation cells span the ingredients or mixtures they consume; the final operation occupies the rightmost region. Preserve this visual grammar while supporting traditional and mobile views.

## Canonical model
Store semantic recipe data, not HTML, merged cells or presentation coordinates. A directed acyclic graph (DAG) models ingredients, operations and intermediate outputs. Preparation tasks can have dependencies without consuming ingredients. Independent branches can execute in parallel. Explicit ordering hints provide a stable display order among otherwise independent nodes.

Proposed entities: recipes (menu item association), recipe_versions (immutable published revisions, title, yield, base servings, notes), recipe_ingredients (display name, normalized ingredient reference optional, exact decimal/rational quantity, unit, preparation note, optional flag, order), recipe_operations (instruction, action type, duration range, temperature and unit, order hint), recipe_outputs (named intermediate or final output), recipe_operation_inputs (ingredient or output reference, quantity allocation optional), recipe_operation_dependencies (non-material prerequisites). All references must belong to the same version. A menu item may have no recipe or multiple variants; planned meals later pin a version and servings.

## Example graph
The supplied brownie card implies the following process. This is a structural transcription, not a validated recipe or a correction of its measurements.

```mermaid
flowchart LR
 B[Butter] --> M[Melt]
 M --> X[Mix]
 S[Sugar] --> X
 V[Vanilla] --> X
 C[Coffee] --> X
 X --> Y[Mix]
 E[Eggs] --> Y
 Y --> F[Fold in]
 D[Flour, cocoa, baking soda, salt] --> F
 F --> O[Bake]
 P[Prepare pan] --> O
 H[Preheat oven] --> O
```

Reference card specifies an 8x8-inch pan, 350°F (170°C as printed), and 30–40 minutes baking. Preserve original source text on import; flag inconsistent conversions for human review rather than silently fixing them. The example image contains questionable volume/weight equivalents, so do not treat it as verified culinary data.

## Example semantic payload (partial graph)
```json
{
  "title": "Classic Cocoa Brownies",
  "ingredients": [{"id":"butter","name":"unsalted butter","quantity":"4","unit":"oz"}],
  "operations": [{"id":"melt","instruction":"Melt butter","inputs":[{"ingredient":"butter"}],"outputs":["melted_butter"]}],
  "preparation": [{"id":"pan","instruction":"Butter and flour an 8x8-in pan"}]
}
```
This fragment illustrates shape only; a complete recipe requires all ingredients and steps.

## Grid rendering
1. Validate references, units, output producers and graph acyclicity; topologically sort with stable order hints.
2. Assign ingredient rows and operation columns based on dependencies. Render prep tasks as full-width bands where appropriate.
3. For each operation compute the row interval of its inputs. Merge contiguous rows when doing so does not imply false dependencies or overlap unrelated operations. Use CSS Grid or accessible HTML table as a derived presentation.
4. Allocate columns for independent branches; render intermediate outputs clearly. Noncontiguous or crossing dependencies may require explicit branch labels/connectors or fallback to step view. Not every DAG can be represented faithfully as a simple merged-cell grid.
5. Preserve reading order, keyboard access and screen-reader equivalents. On narrow screens offer stacked steps with ingredients inline; print layout should avoid clipping and splitting critical groups.

## Cooking mode
Tap ingredients and steps to complete; support timers, keep-awake where browser permits, and show prerequisites. Allow reset. Serving scaling derives quantities from base yield; do not automatically scale temperatures, cook times or pan sizes. Distinguish mass and volume; convert only compatible units unless verified ingredient density exists. Preserve fractions and original display units. Flag rounding and non-scalable quantities.

## Grocery integration
Aggregate ingredients across selected recipe versions and serving counts. Normalize ingredient identity and compatible units, distinguish preparations and optional ingredients, allow manual edits and pantry exclusions. For ideas without recipes, surface a missing-ingredients prompt rather than inventing quantities. Multiple dishes per meal are already supported by MVP data model.

## AI import (future)
Extract structured ingredients, operations, outputs and dependencies from user-provided recipes. Validate schema and graph, retain source provenance, highlight ambiguous quantities/conversions and require user confirmation before saving. Do not fabricate missing ingredients or instructions. Respect source rights; private import is not permission to publish.

## Acceptance criteria for future implementation
- Brownie example renders recognizable merged-cell sequence without losing dependencies.
- Separate sauce and main branches can be represented without misleading grouping.
- Cycles, missing inputs and cross-version references are rejected.
- Traditional, grid, mobile and print views share one canonical recipe version.
- Scaling and grocery aggregation are tested for fractions, incompatible units and optional ingredients.
- Recipe-less menu items remain fully functional.

## Open decisions
Recipe editor UX, graph layout algorithm, licensing/provenance policy, unit dictionary, recipe sharing and versioning UX. Validate grid rendering with several real recipes before committing to a universal layout. No implementation or migrations until explicitly scheduled after MVP.
