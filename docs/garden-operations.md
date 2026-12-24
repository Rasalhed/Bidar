# Manage My Garden | إدارة حديقتي

Development build for a controlled pilot. The [V1 strategy](manage-my-garden.md) explains the product goals. All garden tools are under **Manage My Garden**. The public homepage and menu link to /garden. All garden pages and printable sheets require an active Bidar account session. After login Bidar returns the member to the requested page. The HTTPS device endpoint uses a separate per-zone credential issued by a signed-in owner. Owner records stay private. Development tests use synthetic records.

## Owner walkthrough

| Stage | What the owner can do |
| --- | --- |
| 1 | Complete the garden profile and add a plant or group with its own reference, species, quantity, age and water needs. |
| 2 | Log rain and soil conditions. Plan and complete watering, pruning, nutrition and pest checks. Print a dated English, Arabic or Bengali sheet. Enter translations for custom instructions. |
| 3 | Open **Programmes**, pick an inventory record, a start date and either three or twelve calendar months. Choose Daleeluk or OpenAI. Select the checks to add to the calendar. Changes to underlying inputs require a new draft. |
| 4 | In **Weather**, opt in with a nearby town's coordinates. Rain can suggest moving an open custom watering task to the next fully covered dry day. Review the new date. Approved changes leave a history. Inspection dates stay in place. |
| 5 | In **Lab & fertiliser**, enter a dated sample or transcribe a report with OpenAI. Verify every value before saving. Read Daleeluk's interpretation and record a product calculation using an adviser-approved target. In **Irrigation zones**, enter measured flow and locally checked settings. |
| 6 | On **Garden map**, place each inventory record in a cell and assign its physical valve independently of its water needs. Pair a sensor or controller in **Irrigation zones**. Review short-term schedules there or in the calendar. |

The 12 × 8 map shows relative positions. It has no geographic scale. Site and sample dates use Asia/Muscat. Standard checks carry three translations. The application interface remains Arabic and English.

## Existing OpenAI connection

The server reads the OpenAI credential already saved by Bidar's temporary /API page, or the existing private `openai_api_key` setting. Keep the data directory outside the web root with private permissions. No new key entry page is needed. Use PHP 8.3 with cURL, sodium, mbstring and the configured PDO driver. Server settings `openai_text_model` and `openai_vision_model` select the planning and report models. Defaults match Bidar's existing OpenAI client, GPT-6 Luna and GPT-6.1 Terra respectively. Keep `ai_mock` off outside testing.

The garden uses [OpenAI Responses with structured outputs](https://developers.openai.com/api/docs/guides/structured-outputs?api-mode=responses) and requests `store: false`. Members explicitly opt in per AI request. The planner sends crop or plant name, age, count, town, elevation, last rain and moisture observation, latest lab numbers, dates and monthly guide tags. The server checks month order, completeness, duplicate checks and a list of approved check types. Owners decide what becomes a task. Only valid results count towards Bidar's member quota. Provider charges may apply even if a result is rejected.

For lab extraction only, OpenAI receives the submitted PDF, JPEG, PNG or WebP (up to 5 MB). Remove identifying details first. Bidar uses the temporary upload, shows extracted values for review and saves only confirmed sample data. Programme records retain a snapshot of their inputs. Delete the programme separately to remove that snapshot. A manual workflow is available for both tools.

## Forecast source and refresh

[MET Norway Locationforecast](https://api.met.no/weatherapi/locationforecast/2.0/documentation) provides global forecasts, including Oman. Bidar summarises hourly precipitation and temperature in local time under [CC BY 4.0](https://api.met.no/doc/License). See [service terms](https://api.met.no/doc/TermsOfService). Check [Oman Meteorology](https://met.caa.gov.om/en/weather-map/) separately for local warnings. Bidar does not ingest CAA warnings.

Only opted-in coordinates rounded to two decimals are sent. A shared grid cache limits requests to one refresh per three hours under normal operation. Connecting and manual refresh work without cron. For periodic refresh on Krystal, schedule the following after release with the account's actual CLI PHP path and home directory.

```cron
17 */3 * * * /usr/local/bin/php /home/ACCOUNT/bidar_app/bin/garden-weather.php
```

Disconnect removes the owner's grid association. The refresh job discards cache rows older than a day. Forecasts fetched over six hours ago or issued over twelve hours ago are ineligible for planning. Missing hours never count as dry.

## Calculation limits and field validation

- Record soil and water pH, electrical conductivity in dS/m and soil organic matter in percent. Check test method and crop sensitivity with an adviser. Unknown values stay blank.
- For a single nutrient on the same label basis (N, P₂O₅ or K₂O), product grams equal approved nutrient grams divided by the label mass fraction. The worksheet rejects amounts beyond the confirmed product ceiling. Check the other components of blends separately. See [Penn State Extension's fertiliser conversion guidance](https://extension.psu.edu/how-to-tailor-fertilizer-recommendations-to-the-fertilizers-you-have).
- For a representative calibrated root-zone measurement, net depth in mm equals the difference between target and measured volumetric water content as a fraction times root depth in mm. Gross litres equal depth times wetted square metres divided by application efficiency as a fraction. Seconds equal gross litres times 3,600 divided by total measured L/h, rounded down. The calculation uses the measured deficit and avoids counting past rain twice. See [FAO 56, chapter 8](https://www.fao.org/4/X0490E/x0490e0e.htm) for the underlying root-zone water balance.
- The application requires a trigger below the target and a target at or below field capacity. It withholds a schedule for moisture at or above the trigger, rain, standing water, excessive runtime, incomplete forecast coverage through three hours after the run, or a measurement over two hours old at start. New readings invalidate the prior approval. Start times are within one hour. Current conditions are checked again at polling.
- For a Saiq pilot, calibrate each valve's flow and sensor against field measurements. Have a local specialist review thresholds, root depths, irrigation efficiency, infiltration, salinity and nutrient limits. Compare predicted volumes with measured water delivery and check post-run soil conditions on supervised trials before expanding use. The software checks inputs and arithmetic. Local agronomic validation remains outstanding.

## Sensor and controller protocol

Create one zone per valve. Select **Pair** and copy the one-time token to that zone's gateway. Re-pairing rotates it. Revoke it to stop access. Bidar stores a hash. Send HTTPS POST requests to `/garden/device` with `Content-Type: application/json` and the token in `X-Bidar-Device`. A staging site behind cPanel Directory Privacy also needs its ordinary HTTP Basic authorization. Never put secrets in the URL. Keep requests below 2 KB and 12 requests per minute per zone.

1. Post a reading using current Unix seconds, calibrated root-zone VWC percent, rainfall in mm over the last 24 hours and a boolean for standing water or saturation. Replace the example timestamp. Stale, repeated and future readings are rejected.

```json
{"action":"reading","measured_at":1798110000,"vwc":18.2,"rain_mm":0,"standing":false}
```

2. Poll with `{"action":"schedule"}`. An approved response has the shape below. The server returns `"schedule":null` if nothing is eligible.

```json
{"schedule":{"id":41,"start_at":1798110600,"seconds":120,"litres":5,"expires_at":1798110900},"local_confirmation_required":true}
```

3. Confirm locally and poll again immediately before the start. Discard a missing, changed, expired or previously used schedule. Stop on network, clock, sensor or safety faults. Keep local shutoffs and runtime limits active. The response is an advisory. Bidar does not actuate a valve.
4. Report the outcome once with `{"action":"report","id":41,"status":"completed"}` or `"skipped"`. A completed report requires the scheduled start to have arrived. A missing success response is never permission to repeat irrigation. Non-2xx responses are failures.

The integration requires a gateway that implements this protocol. Bench test the actual controller with outputs disconnected before any supervised field run.

### Python gateway client

The [reference client](../ops/garden_bridge.py) runs on a local gateway with Python 3.9+ and the standard library. It never opens a valve. Use the device's secret store to supply `BIDAR_DEVICE_TOKEN`. The optional `BIDAR_DIRECTORY_AUTH` holds the separate cPanel Directory Privacy credentials in `username:password` format while that protection is active. The default HTTPS origin is thebidar.com. For a pilot, set `BIDAR_SITE` to the trusted HTTPS staging origin and use only its test credentials.

A sensor adapter writes one JSON record containing the four measurement fields above, without the action field. The adapter must preserve the original observation time. Replace 41 with the ID from the reviewed response.

```sh
python3 ops/garden_bridge.py reading < observation.json
python3 ops/garden_bridge.py schedule
python3 ops/garden_bridge.py report 41 skipped
```

Use `completed` only after independently confirming actual delivery. A null schedule or a nonzero exit means hold irrigation. The client checks response type, duration and expiry, verifies the server certificate, and rejects redirects. It makes one request per invocation.

Run `python3 -B tests/garden_bridge_https.py` with PHP, SQLite and OpenSSL available to exercise the client over loopback TLS against a disposable Bidar server. This test does not contact the development website or an irrigation device.

## Release checks

The additive schema migration targets version 5. Back up the production database and rehearse on a private restored copy before merging. Check account, inventory, task and observation counts, multilingual values and repeated startup. A code rollback alone cannot restore database contents. See [Krystal release operations](krystal-releases.md).

The HTTP suites include `tests/garden_checks.py` and `tests/garden_advanced.py` through `tests/stage4.py`. Run `php tests/garden_contract.php` for isolated SQLite tests. CI also runs the contracts on an empty MySQL database. Provider tests simulate OpenAI and device data. Verify one consented draft and one non-sensitive report with the configured project on a protected staging site, check the forecast refresh job, and verify hardware separately. Never copy private farm data, credentials or production databases into source control.
