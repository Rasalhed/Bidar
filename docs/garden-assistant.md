# Bidar Assistant

Members open **Bidar Assistant** from Today, My plants or the garden menu. **Import a farm plan** on the map opens the same assistant with the file picker expanded. The address is `/garden/chat`.

## Using it

- Start a conversation in Arabic or English. Each reply can use the last six exchanges in this thread and the latest pending draft. A new chat starts without this history.
- Tick the garden option to share up to 60 recent inventory groups, crop positions on the grid, seasonal check categories, the last five watering observations and the dates and categories of up to ten open tasks. The structured context excludes names, notes, contact information, street addresses, GPS data and sensor credentials. Messages and uploaded documents may contain anything the grower includes.
- Choose **Plan** to attach a drawing as JPEG, PNG, WebP or PDF up to 5 MB. Use a clear drawing with short labels and crop counts. Remove private information first. Images are decoded, rotated and re-encoded. PDF content is sent as supplied.
- A proposed map can contain up to 24 approximate markers on the existing 12 by 8 grid. Upload one section at a time for a busy farm. A marker can represent a bed, a group, an individual plant or a landmark. Check coordinates and counts against the drawing. This grid does not give survey measurements or irrigation designs.
- Ask for changes with **Revise the latest proposed map** or directly edit the cells, names, types and counts in the review form. A new request uses the last AI draft, excluding unsaved edits to the form. Uncertain items start unchecked. Selecting an existing unmapped plant preserves its inventory data. A blank quantity means unknown.
- Confirm the selected items to write them to My plants and the garden map. Conflicting cells reject the entire save. No existing plants are moved. No valve is assigned or opened.
- Choose **Speak** on HTTPS in a browser with microphone access, or select a supported audio file. Stop to transcribe, or cancel to discard the recording. Recording stops after 60 seconds and submits for transcription. The file limit is 4 MB. Edit the transcript before sending.
- Open **Chat history** to revisit or delete a conversation. Deleting a thread removes the saved messages and draft data. Positions already added to the garden remain.

## Hosting and checks

The feature uses the existing server-side OpenAI credential reader, text and vision model configuration and monthly AI quota. The optional configuration entry `openai_transcription_model` defaults to `gpt-transcribe`. The existing member default is five successful AI answers per month across Bidar. Transcription has its own throttle of five attempts per five minutes and twenty per day, requires available AI quota and does not deduct a second answer. Each conversation allows 24 exchanges.

The first authenticated chat visit creates `garden_chat_turns` and `garden_landmarks` with the existing CREATE grant. There is no change to the global schema version. Deploy after the schema 6 repair and back up the database as part of the release. Verify PHP cURL, GD, fileinfo, mbstring and sodium, an upload limit of at least 5 MB and a larger POST limit. The app sends the selected inputs to OpenAI. Responses requests set `store=false`. Bidar does not persist uploaded plan files or recordings in its own storage.

CI exercises the application with synthetic accounts and provider fixtures in `tests/chat_checks.py` and database checks in `tests/garden_contract.php`. Before general use, compare a known drawing against the draft on real devices and check an Arabic and an English recording in a private test account.
