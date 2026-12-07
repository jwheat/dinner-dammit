# What the Hell's for Dinner? — Design specification

Status: approved visual direction; implementation guidelines proposed. Companion to PRODUCT.md, MVP.md, DATA_MODEL.md and RECIPE_ENGINE.md. This document does not expand MVP scope.

## Brand

Green Mohawk Labs. Product name: What the Hell's for Dinner? Tagline: Dinner. Figured out.

Modern Kitchen with Retro Diner humor: warm, welcoming, editorial, practical and lightly irreverent. Sophisticated design, unsophisticated sense of humor. Avoid generic SaaS dashboards, excessive gradients, decorative clutter and compulsory food photography.

## Design tokens

| Token | Light | Dark (proposed) | Usage |
|---|---|---|---|
| background | #F8F5ED | #202822 | Page |
| surface | #FFFFFF | #2C362E | Cards and forms |
| linen | #E8DFD0 | #424C43 | Decorative separators |
| sage | #788B70 | #A9B99D | Decorative accents |
| text | #29372E | #F8F5ED | Primary text |
| muted-text | #52664B | #C0CDB7 | Secondary text |
| primary | #A64B35 | #F0A58D | Primary action |
| terracotta | #B85C42 | #E79A80 | Brand accents |
| mustard | #EAB648 | #EAB648 | Occasional playful accents |
| on-primary | #FFFFFF | #29372E | Primary action text |
| border | #9B9589 | #849081 | Essential control outlines |
| danger | #A32D32 | #FFB0B0 | Errors and destructive actions |

Use semantic CSS custom properties and Tailwind mappings. Do not use raw palette colors throughout components. Mustard uses dark text. Sage is decorative, not default small text on cream. Verify all actual foreground/background combinations against WCAG 2.2 AA (4.5:1 normal text, 3:1 large text and relevant non-text controls). Dark palette is a proposed starting point, not an audited theme; prioritize light mode for MVP and add dark mode only if scope permits.

## Typography and components

Fraunces headings (600–700); DM Sans interface (400–600), with system serif/sans fallbacks. Prefer locally hosted licensed font assets. Base 16px, line height 1.5; labels 14px; page titles 28–36px; section titles 20–24px. Use sentence case. Spacing scale 4, 8, 12, 16, 24, 32, 48px. Cards 12–16px radius, buttons 8–12px, subtle borders and minimal shadows. Primary buttons solid; secondary outlined; tertiary text. Use consistent Lucide-style line icons with labels for ambiguous actions. Minimum 44px touch targets where practical; visible keyboard focus; no color-only statuses. Respect reduced motion.

## Navigation and layouts

Mobile-first responsive PWA. Today, Planner, The Menu, History, Kitchen. Mobile bottom navigation with safe-area spacing; desktop compact header or sidebar with same destinations. Today is a calendar-derived landing view, not a new data model. Planner is the primary workflow. Keep navigation labels stable. At narrow widths use day cards; desktop week grid; two-week and month views can use compact day cells and drill-down. Never require drag-and-drop: provide accessible move/swap actions. Show date range, today, previous/next and planning duration. Keep breakfast/lunch/brunch optional, dinner default.

## Screen requirements

- Today: date, planned dinner and dishes, status, quick swap and plan actions. No photo required.
- Planner: date range, meal cards, empty days, locked days, leftovers/eating-out status, add/edit, generate preview, confirm/cancel. Never silently overwrite plans.
- Menu: searchable list, category filters, favorites, last eaten, quick add. Name required; other fields optional. Text-only cards must feel complete. Archive rather than destroy history.
- Meal editor: date, meal type, reusable dishes grouped by course; support multiple mains. Clear save/cancel and validation.
- Generator: duration, repeat preferences, variety, preview, replace individual suggestions, preserve locks; explain insufficient variety rather than silently breaking restrictions. Each generated preview entry has a lock/unlock toggle and an individual reroll action; entries are unlocked by default, locked entries are preserved during regeneration, reroll is disabled for locked entries, locked entries participate in repeat-window and variety calculations, and locks are temporary frontend state with no database column. Use clear lock/unlock icons, accessible labels and visual indications consistent with DESIGN.md; previews are read-only until explicitly confirmed.
- History: completed meals, dates, "Have it again" action; distinguish planned from eaten. The "Have it again" action opens a date and meal-slot selector prepopulated with the historical meal's dishes; users may modify the proposed selection before saving; saving creates a new planned occurrence from the historical snapshot without modifying the original completed meal; occupied destination requires explicit confirmation before replacement; completed destination slots remain protected.
- Kitchen: household name, members, invitations, permissions and preferences. Clear access and destructive-action language.

## Voice and microcopy

Use humor sparingly in welcome screens, empty states and successful low-stakes actions. Never obscure an action, shame a user, or joke about allergies, errors, privacy or destructive actions. Examples:

| Context | Copy |
|---|---|
| Empty planner | Seven days. Zero plans. Bold strategy. |
| Empty menu | Apparently, we eat nothing. |
| Generate | Figure it out for me |
| Replace suggestion | Nah, something else. |
| Leftovers | Previously on Dinner... |
| Eating out | Not our kitchen. Not our problem. |
| Favorite saved | That's a keeper. |
| Plan completed | Look at you, functioning like an adult. |
| Have it again | "Have it again" — opens a date and meal-slot picker, prefilled with that meal's dishes. |
| 404 | Whatever you're looking for isn't in the fridge either. |

Pair humorous empty states with an obvious next action. Use plain labels and accessible names for controls. Keep confirmations factual.

## Imagery and future recipes

Optional natural-light food photography, warm neutral backgrounds, simple line illustrations. Never show broken image placeholders or force photo uploads. Use text-first cards. Future recipe grid: cream preparation bands, readable ingredient rows, restrained forest/sage borders, clear operation cells and accessible sequential fallback on mobile. Render from structured recipe dependencies, not hardcoded layout data. Print-friendly version. See RECIPE_ENGINE.md; do not implement recipe features in MVP.

## Implementation checks

Test at 320, 375, 768 and 1280px widths, keyboard-only navigation, screen reader labels, zoom, long meal names, empty/loading/error states and text-only menus. Confirm contrast, focus order, household permissions, calendar usability and generator preview. No final logo artwork or production screen mockups are specified; use a typographic wordmark and utensil icon provisionally. Do not add features merely because they appear in a design example.
