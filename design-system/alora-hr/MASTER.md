# Design System Master: ALORA HR

Generated via `ui-ux-pro-max` (`--density 7 --variance 4 --motion 3`, Light Mode Enterprise HR SaaS Operations Dashboard).

## Architecture & Visual Direction
- **Pattern:** App Shell (Collapsible Sidebar + Sticky Header + Filterable Data Table + Detail Cards)
- **Style:** Flat Modern Enterprise Light — crisp 1px borders (`#E2E8F0`), high-contrast slate typography (`#0F172A` / `#1E293B`), subtle tinted surfaces (`#F8FAFC`, `#E9EFF8`), zero heavy drop-shadows, fast 150–200ms transitions.
- **Typography:** `Plus Jakarta Sans` (UI & headings) + `JetBrains Mono` (tabular metrics, RM currency, fuzzy rule IDs, timestamps).

## Semantic Tokens
- Primary: `#2563EB` (`--color-primary`), On Primary: `#FFFFFF`
- Accent / CTA: `#EA580C` (`--color-accent`)
- Canvas Background: `#F8FAFC` (`--color-background`)
- Surface Card: `#FFFFFF` (`--color-card`), Border: `#E2E8F0` (`--color-border`)
- Text Primary: `#0F172A` / `#1E293B`, Text Muted: `#475569`
- Tier 1 Autonomous: Emerald (`#059669` / `#ECFDF5` / `#A7F3D0`)
- Tier 2 Draft for Approval: Amber (`#D97706` / `#FFFBEB` / `#FDE68A`)
- Tier 3 HITL / RBAC Blocked: Rose (`#E11D48` / `#FFF1F2` / `#FECDD3`)

## Accessibility & UX Standards
- All badges & chips use `whitespace-nowrap shrink-0` inside `flex-wrap` containers (never wrap pill text across lines).
- Every form control has an explicit `<label>` and visible `focus-visible:ring-2` state.
- Decorative SVGs carry `aria-hidden="true"`; interactive controls use `cursor-pointer`.
- Live async status regions (Fuzzy Simulator) use `role="status" aria-atomic="true"`.
- `@media (prefers-reduced-motion: reduce)` disables non-essential animations.
