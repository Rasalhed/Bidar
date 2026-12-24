# Manage My Garden — product strategy and first release

> **Development update.** This paper records the original V1 scope. See [the six-stage implementation and pilot guide](garden-operations.md) for the new programme, forecast, analysis, map and controller features, their limits and the remaining field checks.

Manage My Garden is Bidar's fifth advisory destination, alongside Community,
Marketplace, Heal Your Plant and Daleeluk. Its purpose is to turn general
horticultural information into an owner-controlled garden management workflow.

## Three pillars

1. **Watering:** biological needs vs. physical irrigation groups; plant age,
   water and soil information, observed rain and root-zone moisture. Recheck
   before irrigation when conditions change. Controller runtimes are not
   calculated without verified emitter flows, root-zone and water-balance data.
2. **Pruning:** species, age, phenological stage, climate, purpose and local
   expertise. Preserve plans and schedule only owner-approved work.
3. **Minerals, fertiliser and pest control:** test-informed nutrition, organic
   amendments, records of product/formulation and actual work, prevention,
   observation and integrated pest management. Unconfirmed doses are not generated;
   expert review and applicable Oman rules/labels remain necessary.

## First release (implemented)

- Public introduction and new bilingual navigation destination; private
  account-scoped garden profile, inventory, irrigation group labels and records.
- Record names in English, Arabic and Bengali, age, quantity, reference ID and
  optional existing crop guide. Shared outlets can be represented by a common
  group label. No location or inventory is prepopulated.
- Record rain and moisture manually; a standing-water or saturated-soil record
  prompts a fresh check, not an automatic controller instruction.
- Dated, editable tasks in three categories; standard planning checks with
  translations, optional custom translated titles, owner-supplied notes,
  completion and reopening. Task sheets have a date range and three selectable
  languages, printable from the browser. Custom notes are preserved verbatim.
- Reuse Bidar's current crop pages, care calendar, alerts, soil explainer,
  diagnosis, community, experts and marketplace, rather than duplicating them.
- Private records are authenticated, scoped to the account and CSRF-protected;
  they are removed on normal account deletion. No new outside data transfer.

## Subsequent releases (subject to approval and validation)

- Field-tested species/age/location decision rules and a yearly plan generator;
  separate biological groups from physical valves, shared outlets and capacities.
- A versioned source register: official Oman weather, validated agronomy,
  public regional soil and water studies distinguished from site measurements,
  verified local farmer and expert observations, uncertainty and freshness.
- Location-aware forecasts and alerts, soil/water test uploads and interpretation,
  explicit opt-in for external providers, human approval gates for adjustments.
  Do not present historical climate normals as forecasts or regional soil/water
  results as actual garden measurements.
- Reviewable AI-assisted suggestions that cite evidence, do not fabricate
  missing values, preserve owner decisions and support multiple garden types.
  No unsupervised pesticide prescriptions or automatic irrigation control.
- Multiple gardens, mapped positions, application/harvest logs, historical change
  tracking and multi-user gardener roles; fully translated instructions and export.
- A pilot with consenting varied gardens (mountain, coastal, container and
  household), verify translation quality and agronomic safety, mobile usability,
  privacy and operational results before wider rollout.

## Review and rollout

Owner approval and successful CI are required before merging to main, which
triggers the Bidar production deployment. Verify migration on a copy of the
production database, use test rather than live private garden data, and validate
the mobile/desktop layouts in both site languages plus all three printed task sheets.
