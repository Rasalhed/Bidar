# Bidar platform development baseline

Established 16 December 2026 from founder-supplied brand guide, MVP Feature Specification and Strategy and Design. These define the target product; existing code is the implementation baseline, not the specification.

## Brand
Use original approved C1 Seed ب v2 SVG assets, not recreated logos. Palm green #1E5B3A; terracotta #A8541F; date gold #E2B04A; sand #F5F0E6; ink #1F2A22. Almarai for interfaces; El Messiri Bold only in logos. Clear space: seed height on all sides. Minimum widths: stacked 80px, wide 130px, Daleeluk stacked 100px, icon 16px. No stretching, rotation, shadows, recolouring, English above Arabic, or green on terracotta (or vice versa). Use white on busy photos. Oman tagline: منصة المزارعين ومحبي الزراعة في عُمان / The platform for Oman's farmers and gardening lovers. Brand itself remains country-neutral. Daleeluk spelling is fixed.

## Product
Arabic-first, complete English, RTL, mobile-first PWA, public reading without registration. Desktop: Home, Daleeluk, Heal your plant, Community, Marketplace, My account. Mobile: Home, Community, central camera, Market, Account. Daleeluk includes crop pages, pest library, care calendar, lab report explanations, My crops and guide articles. Community includes photo Q&A, helpful votes, accepted answers, groups, experts, experienced growers, events and workshops. Marketplace includes free structured bilingual listings, verified-phone seller contact, call/WhatsApp, expiry after 30 days, and direct-payment Bidar Orders. Account includes My farm, saved content, listings, groups and notification controls.

Expert ladder: Member, Experienced grower (not verified), Field master (portfolio/references verified), Certified expert (credentials verified). Rank verified expert answers first; distinguish AI, community and expert answers. Experienced grower contact requires risk notice. Licensed chemical sellers require CR and permits. No pesticide doses, no pesticide commissions, no politics. Diagnosis sharing requires explicit consent. Natural and biological treatment options first. AI caps: visitors one monthly, members five monthly, moderators unlimited, subject to admin controls. On-demand translation. Monthly Care Programme level 1 free; levels 2–3 later. Weather alerts, expert confirmation, notification controls and moderation/verification queues are full MVP requirements.

## Release scope
December 12 strategy defines a closed test: bilingual Q&A with photos, growers' groups, free listings, crop guides and expert profiles; about 18 growers, four weeks. AI diagnosis, AI answers, payments, messaging and alerts off. Full MVP adds the specified AI, care, order and alert features. Payments, in-app messaging, live video and seller ratings remain deferred/disabled at launch. Ministry advisor functionality requires MOU. No public claim of Ministry partnership before MOU.

## Engineering
Portable open-source technology, Oman hosting target (Otech), PDPL-ready consent and deletion, OTP login, rate limits, logged admin actions, daily backups. Design for multiple countries/currencies without exposing regional expansion in Oman-facing screens. Home target under 3 seconds on 4G; compressed photos; 44px tap targets; Android 9+ and iPhone Safari. Track ten strategy KPIs. Audit all 52 MVP features against original specification before declaring completion.

## Open decisions
- Does GitHub supersede the Bubble closed-test plan?
- Brand guide prohibits fertiliser amounts, while care programme specifies ranges; resolve before implementation.
- Later October decision defers seller ratings despite earlier wording; use later decision provisionally.
- Obtain Daleeluk logo kit and separate rollout programme.
- Original uploaded source documents and assets still need archival upload/verification; this file is a summary, not a replacement.

## Development workflow
Audit current code against source documents; establish reusable design system; classify features complete/partial/missing/defective/deferred; implement via reviewed branches; test Arabic and English on mobile and desktop; validate security, accessibility, performance and acceptance criteria before launch.
