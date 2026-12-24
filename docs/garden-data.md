# Reviewed garden imports

Open My plants → Import a list or garden description. One reference per kind per account. Use distinct references across sites. The field guide on the screen is generated from gd_fields(). Names in English, Arabic and Bengali use name_en, name_ar and name_bn. An omitted quantity stays unknown (the existing inventory stores this as 0).

## Example for a synthetic garden

Paste this CSV, preview it, check the position and all related entries, then approve them together.

    kind,ref,name,name_en,position,qty,season,batch
    position,Plot-A,West bed,,,,,
    plant,Tree-A,,Lime,Plot-A,1,,
    plant,Herbs-A,,Mint,Plot-A,3,,
    outlet,Tap-A,,,Plot-A,,,
    batch,Crop-A,Beans,,,,Spring,
    occupancy,Use-A,,,Plot-A,,,Crop-A

The inventory gains four plants in two entries. The layout register shows a shared position, a single outlet and seasonal use. The quick sketch and controller configuration stay separate. One seasonal batch can span several positions via multiple occupancy rows. Add site → area → row → position links for terraces. Record relative levels in level_m. Add a group separately from a valve. An outlet can reference a valve, whose optional zone_id must belong to the current user.

## Exchange and review

- CSV is UTF-8 with header names in English. A missing kind column defaults to plant. JSON accepts an array of sparse row objects. Split large jobs at 250 records or 200 KB, parents first. The JSON download covers the register and inventory fields shown here. It excludes login data, credentials, task history, photos and controller settings.
- Text and document extraction use the existing OpenAI client, consent, quota and strict schema. Use short inputs. Check every count and missing field against the original. A plausible result can still omit facts. Simulation only uses synthetic data.
- A submitted reference identifies an update when it matches an existing entry. Empty values preserve existing fields. Correct values in the row editor. To change an identity, discard and re-submit with corrected references. Selected rows validate together. Unselected items are excluded from the saved audit payload. Pending jobs expire after a day and are cleaned on subsequent preview.
- Stored job source, digest, original candidate, before/after values and approval timestamps support review. Import revisions cover this workflow only. Normal native edits remain separate. Download current data before major imports.
- Extended records are validated, account-scoped JSON in relational tables. References between extended records are checked at approval. These are not independent farm accounts. Some reference values, e.g. an old harvest’s plant label after removal, can be historical. The native inventory is authoritative for plant quantities and names. A plant’s shared position, outlet count and site elevation inform draft planning. Account-wide lab and observation inputs are withheld from plans tagged to a distinct site.
- Imported readings, products and analyses are evidence for review. They never grant controller access, trigger a run, set a lab target or authorize treatment. Use the existing dedicated workflows for verified settings and weather. No private example data belongs in this repository.

Single records can be entered using the type selector. CSV downloads escape formula-like text for spreadsheet display. Use JSON for exact text exchange. Native XLSX files need conversion to UTF-8 CSV before upload.
