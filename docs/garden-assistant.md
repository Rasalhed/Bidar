# AI Advice

Open **Expert Advice** to book an expert, start an **AI Advice** chat or browse **Guides & Resources**. A question entered here goes to a private, one-use session draft for up to 20 minutes while the grower signs in. It stays out of the URL. The grower can review and edit it before sharing it with OpenAI. Today and My plants also link directly to the chat at `/garden/chat`.

## Using it

- Ask a question in Arabic or English, or choose a suggested question to edit. The grower must agree to share the inputs before sending. Replies appear in place, with links to relevant sources when available. Use **Next step**, **Make a checklist** or **Other causes** to follow up. On desktop, Enter sends and Shift+Enter adds a line break.
- Select **Use my garden details** to include inventory grouped by crop, age bands, irrigation methods and water sources, crop positions, seasonal checks, the last five watering observations and up to ten open tasks. For text advice with a saved location, Bidar can include local terrain, elevation and available weather. This structured summary excludes personal names, labels, notes, contact details, street addresses, GPS coordinates and device credentials. Messages and attachments contain whatever the grower includes.
- Choose **Plan** to attach a drawing as JPEG, PNG, WebP or PDF up to 5 MB. Use a clear drawing with short labels and crop counts. Remove private information first. Images are decoded, rotated and re-encoded. PDF content is sent as supplied.
- A proposed map can contain up to 24 approximate markers on the existing 12 by 8 grid. Upload one section at a time for a busy farm. A marker can represent a bed, a group, an individual plant or a landmark. Check coordinates and counts against the drawing. This grid does not give survey measurements or irrigation designs.
- Ask for changes with **Revise the latest proposed map** or directly edit the cells, names, types and counts in the review form. A new request uses the last AI draft, excluding unsaved edits to the form. Uncertain items start unchecked. Selecting an existing unmapped plant preserves its inventory data. A blank quantity means unknown.
- Confirm the selected items to write them to My plants and the garden map. Conflicting cells reject the entire save. No existing plants are moved. No valve is assigned or opened.
- Choose **Speak** on HTTPS in a browser with microphone access, or select a supported audio file. Stop to transcribe, or cancel to discard the recording. Recording stops after 60 seconds and submits for transcription. The file limit is 4 MB. Edit the transcript before sending.
- Open **Chat history** to search conversation titles in the selected garden, return to a conversation or delete it. **Copy reply** copies the answer on supported browsers. Deleting a thread removes its messages and drafts. Positions already added to the garden remain.

## Hosting and checks

Bidar keeps up to 100 exchanges in each thread. A reply can use the latest pending map draft and the last 12 exchanges, with the newest two in full and older exchanges shortened. **New chat** starts without this history. Sharing choices carry over during inline follow-ups and reset when opening another chat.

The feature uses the existing server-side OpenAI credential reader and configured text and vision models. In the admin switches, `ai_limit_chat_daily` defaults to 20 saved text replies per regular member across all their gardens. The other AI tools, including diagnoses, map drafts and revisions, share five uses per member per day by default (`ai_limit_tools_daily`). Both allowances reset at midnight in Oman. Setting chat replies to zero disables text chat and dictation. Setting tool uses to zero disables all AI tools for regular members. Until the first daily tool setting is saved, an explicit zero under the previous monthly setting keeps those tools disabled. Existing role exemptions and the garden service throttle of eight attempts in five minutes still apply.

Transcription uses the optional `openai_transcription_model` setting, which defaults to `gpt-transcribe`. It requires available chat replies and has its own limit of five attempts per five minutes and twenty per day. Only a saved reply consumes a chat allowance.

The first authenticated chat visit creates `garden_chat_turns` and `garden_landmarks` with the existing CREATE grant. There is no change to the global schema version. Deploy after the schema 6 repair and back up the database as part of the release. Verify PHP cURL, GD, fileinfo, mbstring and sodium, an upload limit of at least 5 MB and a larger POST limit. The app sends the selected inputs to OpenAI. Responses requests set `store=false`. Bidar does not persist uploaded plan files or recordings in its own storage.

CI exercises the application with synthetic accounts and provider fixtures in `tests/chat_checks.py` and database checks in `tests/garden_contract.php`. Before general use, compare a known drawing against the draft on real devices and check an Arabic and an English recording in a private test account.
