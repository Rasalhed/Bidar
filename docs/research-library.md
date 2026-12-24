# Bidar research library

Daleeluk links to study notes at `/research`, the research index at `/research?view=papers`, the symptom library at `/library` and practical checks at `/protocols`. Editors use **Admin → Knowledge & protocols**. Guide articles remain a separate editorial collection.

## How evidence reaches a grower

1. An indexed paper has a title, journal, year and DOI. The collection shows one author affiliation recorded by OpenAlex. A study may have several affiliations or a field site elsewhere. The index carries no full text, abstracts or model instructions.
2. Open **Research papers** to follow the DOI and check the publication. Use **Write a note** to record the finding, crop, site, conditions, uncertainty and a practical check in Arabic and English. An existing DOI or matching original citation opens its current entry. A draft stays private. Hiding a citation affects only the index.
3. The editor chooses publication and assistant access independently. Research notes require a source to publish. The assistant receives only source-linked entries enabled for AI. The seed collection includes editorial summaries with this option enabled. A note can be available for context before specialist review.
4. After a specialist reviews the actual published text and agrees to a public credit, use **Record a specialist review**. Changing the text, publication state or link starts a new edition. The previous review stays with the older revision. The reviewer’s name is excluded from AI inputs.
5. Chat, photo assessment, garden plans and irrigation proposals select up to six relevant excerpts. The bibliography appears separately as further reading when requested. Source links are rebuilt on the server. Withdrawal or changes to the source text remove stale links. Review findings locally before turning them into farm decisions. No automated controller settings or chemical rates are derived from these papers.

Examples include the [SQU comparison of Omani pomegranate varieties at different elevations](https://jams.squ.edu.om/home/vol26/iss2/1/) and [SQU research on mountain terraces](https://squ.elsevierpure.com/en/publications/terrace-agriculture-in-a-mountainous-arid-environment-a-study-of-/). Check crop, elevation and study design before applying findings elsewhere.

## Sources and local applicability

* Use `scope=squ`, `scope=uae` or `scope=fao` on the research and protocol pages. The collection selector also appears in the administrative library. A study may be indexed under a different institution from the one hosting the summary’s source.
* FAO materials include [Crop evapotranspiration](https://www.fao.org/4/x0490e/x0490e00.htm), [Water quality for agriculture](https://www.fao.org/4/t0234e/T0234E00.htm) and [Date palm cultivation](https://www.fao.org/4/Y4360E/y4360e0c.htm). Each field check links to the relevant chapter. Obtain local observations and measurements before interpreting manual examples.
* The UAE collection includes institutional studies, field projects and public advisories. Examples include [ICBA’s quinoa project](https://www.biosaline.org/projects/quinoa-value-chain-development-uae) and [Abu Dhabi’s irrigation advisory service](https://adafsa.gov.ae/en/Pages/irrigationcalculator.aspx). Confirm the actual crop, variety, soil, water source, salinity, season, elevation and growing system against the Omani site. UAE equipment settings, regulatory decisions and pest reports do not establish appropriate rates, approvals or local occurrence in Oman.
* A question that explicitly names a collection narrows chat references and further reading. The assistant receives the collection tag, review status and a short extract. The model is never retrained by the import. If a source has no reliable year the display omits it. The review status belongs to the specific Bidar text, independently of the publisher.

## Date palm collection

Open `/research?crop=date` for field notes and `/research?crop=date&view=papers` for the bibliography. Links on Daleeluk and the palm profile open the same filtered collection. The country links use `oman`, `uae`, `saudi`, `kuwait`, `bahrain`, `qatar` and `iraq`. Oman includes SQU. The SQU and FAO filters remain separately available.

The index assigns one author affiliation per paper. A public note uses the source or regional field work documented in its citation. The two can differ. An edited note with a different URL loses the original citation. For cross-country publications, document the site and cultivar in both languages, and map only the exact source or chapter. Retain the difference between a trial result and a suggested local check.

The bilingual variety list in `app/knowledge_dates.php` helps searches match alternate spellings. Names do not establish genetic identity. The assistant uses the named cultivar and care topic to select excerpts, gives different requested regions a place in comparisons and distinguishes palm age and fruit stage. Indexed articles alone never supply a recommendation.

## Updating the bibliography

The snapshot uses [OpenAlex](https://openalex.org/) institution IDs and [work filters](https://help.openalex.org/api/filtering/). It includes Sultan Qaboos University, the International Center for Biosaline Agriculture, Abu Dhabi Agriculture and Food Safety Authority, United Arab Emirates University, Khalifa University, University of Sharjah, American University of Sharjah and FAO. The generator selects non-retracted article records with DOIs in five agricultural subfields, filters for relevant titles and deduplicates normalized titles and DOIs. When a work appears under several institutions the first match in that order supplies its label. After these collections, a second pass checks English and Arabic date palm titles from all seven countries, including the food science subfield. It skips existing records and assigns the first matching country in the order defined by `PALM_COUNTRIES`. Topic labels help discovery. A listing carries no quality guarantee or institutional endorsement.

Run `python3 ops/squ_index.py /private/tmp/bidar-openalex --year 2026 --partners /private/tmp/bidar-partners --palms /private/tmp/bidar-palms --fetch` with the current year and local working directories outside Git. Refresh all collections together to preserve deduplication. Omit `--fetch` to use the same source snapshot. Review `app/squ_index.php`, `app/partner_index.php` and `app/palm_index.php` before publishing. Only the PHP indexes ship. The production site never queries OpenAlex or fetches articles at request time.

New curated seed releases increment `KNOWLEDGE_VERSION`. Existing entries retain their edits, drafts, archived state and AI preferences. Run `php tests/garden_contract.php` with disposable SQLite to exercise the data and access rules.
