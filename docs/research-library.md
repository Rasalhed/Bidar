# Bidar research library

Daleeluk links to study notes at `/research`, the SQU bibliography at `/research?view=papers`, the symptom library at `/library` and practical checks at `/protocols`. Editors use **Admin → Knowledge & protocols**. Guide articles remain a separate editorial collection.

## How evidence reaches a grower

1. An indexed paper has a title, journal, year and DOI. At least one listed author has a Sultan Qaboos University affiliation in the metadata. Study locations vary. The index carries no full text, abstracts or model instructions.
2. Open **SQU papers** to follow the DOI and check the publication. Use **Write a note** to record the finding, crop, site, conditions, uncertainty and a practical check in Arabic and English. An existing DOI or matching original citation opens its current entry. A draft stays private. Hiding a citation affects only the index.
3. The editor chooses publication and assistant access independently. Research notes require a source to publish. The assistant receives only source-linked entries enabled for AI. The seed collection includes editorial summaries with this option enabled. A note can be available for context before specialist review.
4. After a specialist reviews the actual published text and agrees to a public credit, use **Record a specialist review**. Changing the text, publication state or link starts a new edition. The previous review stays with the older revision. The reviewer’s name is excluded from AI inputs.
5. Chat, photo assessment, garden plans and irrigation proposals select up to six relevant excerpts. The bibliography appears separately as further reading when requested. Source links are rebuilt on the server. Withdrawal or changes to the source text remove stale links. Review findings locally before turning them into farm decisions. No automated controller settings or chemical rates are derived from these papers.

Examples include the [SQU comparison of Omani pomegranate varieties at different elevations](https://jams.squ.edu.om/home/vol26/iss2/1/) and [SQU research on mountain terraces](https://squ.elsevierpure.com/en/publications/terrace-agriculture-in-a-mountainous-arid-environment-a-study-of-/). Check crop, elevation and study design before applying findings elsewhere.

## Updating the bibliography

The checked-in snapshot uses [OpenAlex institution I47818738](https://openalex.org/I47818738) and [work filters](https://help.openalex.org/api/filtering/). The generator selects non-retracted articles with DOIs in five agricultural subfields, filters for relevant titles and deduplicates normalized titles and DOI strings. Automatic topic labels are discovery aids. A listing does not constitute peer review by Bidar or endorsement by SQU.

To refresh, run `python3 ops/squ_index.py /private/tmp/bidar-openalex --year 2026 --fetch` with the current year and a local working directory outside Git. Review the generated changes in `app/squ_index.php` before publishing. Omit `--fetch` to work from the same source snapshot. Only the PHP index ships. The production site never queries OpenAlex or fetches articles at request time.

New curated seed releases increment `KNOWLEDGE_VERSION`. Existing entries retain their edits, drafts, archived state and AI preferences. Run `php tests/garden_contract.php` with disposable SQLite to exercise the data and access rules.
