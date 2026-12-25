# Garden location and local weather

Members can search in Arabic or English, choose a wilayat centre or pick a named place. The account city suggests an initial garden location. Saving a separate garden location keeps it independent of subsequent account edits. The original garden location text remains a private note. Weather bulletins in the app cover the account wilayat and, for named gardens, the garden wilayat.

In **My plants → Weather**, choose the city or village and check its wilayat. For a farm outside town, choose approximate coordinates and enter a label. The garden setting can override the broad geographic default. A centre is a representative point and can be many kilometres from an individual garden. Settlements can share a name. Spellings, coverage and terrain estimates may be incomplete.

## Location data

The 24 December 2026 build has 5,946 choices including centres for 63 wilayats in 11 governorates. Names and identifiers follow the [NCSI Statistical Year Book, issue 54](https://api.ncsi.gov.om/uploads/pdfs/statistical_year_book_2026___issue_54_1778134524.pdf#page=14). The generator assigns populated places to [Ministry of Interior wilayat boundaries published by NCSI](https://ncsigeostatportal.ncsi.gov.om/server/rest/services/NCSIData/WilayatB/FeatureServer/3) under the [Oman Open Government Licence](https://www.ncsi.gov.om/assets/docs/gov_license.pdf). Boundaries are simplified for matching. They are excluded from the application download.

Town names, aliases, elevations and coordinates are adapted from [GeoNames](https://www.geonames.org/export/) under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). The generator removes historical and abandoned places, matches points to wilayats, merges duplicates, rounds coordinates and derives broad terrain hints. Manually checked centres and common towns take priority. Entries without Arabic labels show their Latin name. Search runs in the browser against a static file. The server resolves the ID again and checks the wilayat before saving it.

### Town elevation

The final value in each directory row (index 7) is the estimated elevation in metres relative to sea level. It comes from the [GeoNames digital elevation model column](https://download.geonames.org/export/dump/readme.txt) for the settlement's original feature ID. The same source supplies the terrain hints. The generator keeps the original GeoNames IDs for the 63 wilayat centres and 47 named locations with curated labels. This lets two nearby places share a rounded weather grid and still retain their own heights.

Elevation describes the surrounding terrain, which can differ considerably from a garden on a hillside or terrace. A garden owner can enter a more precise measurement. Zero and negative heights are valid. Selecting a town uses the same local directory as search and requires no new external lookup.

### Rebuilding the directory

Use a scratch checkout of the repository. Fetch the two public inputs and export the curated entries from the repository root.

```sh
curl -fL 'https://download.geonames.org/export/dump/OM.zip' -o oman.zip
curl -fL 'https://ncsigeostatportal.ncsi.gov.om/server/rest/services/NCSIData/WilayatB/FeatureServer/3/query?where=1%3D1&outFields=NAMEAR,NAMEEN,WilayaID,GovernorateID&returnGeometry=true&outSR=4326&geometryPrecision=5&maxAllowableOffset=0.0005&f=geojson' -o boundaries.json
php -r 'require "app/oman_places.php"; echo json_encode([oman_wilayats(),oman_towns()], JSON_UNESCAPED_UNICODE);' > wilayats.json
python3 ops/oman_towns.py
php tests/garden_contract.php
```

Review the diff to public/assets/oman-towns.json, especially removed IDs, names that share a grid, terrain heights and boundary changes. When adding or relocating a curated place, check its source ID in `CURATED_IDS` in `ops/oman_towns.py`. The build stops if a height is missing or a source point no longer matches its curated location. Keep the intermediate downloads out of Git. Existing connected gardens retain their original grid if a directory entry moves.

## Forecast and consent

Forecasts are opt-in at signup, on the garden profile and under Weather. Verified signup stores the account town and only enables forecasts when selected. Each garden has one active weather grid. Bidar requests two-decimal latitude and longitude from [MET Norway Locationforecast](https://api.met.no/weatherapi/locationforecast/2.0/documentation) without an account ID or garden name. Manually entered coordinates are rounded before storage. Disconnect removes the garden's forecast link and any manually entered site. A saved directory town can remain as a private garden preference.

Hourly model forecasts are summarised by Bidar under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Local temperatures, rainfall and wind can vary across a [model grid](https://docs.api.met.no/doc/locationforecast/datamodel.html), especially near the coast or in mountains. See [Oman Meteorology](https://met.caa.gov.om/en/weather-map/) for official warnings.

The scheduled refresh and private page requests share a cache per grid, normally refreshed every three hours subject to provider expiry. Records over six hours since retrieval or twelve hours since issue are excluded. The next 24 hours include the current hour. Missing hours are labelled and cannot qualify a day as dry. A missing current hour leaves the hourly forecast values blank. Programme drafts starting today may use this forecast for the first check only. Optional assistant weather context can include an area category, a forecast summary and the nearby station temperature and time. It excludes town names, coordinates and raw provider responses.

## Station temperatures

For connected gardens, Bidar checks for hourly Omani land observations in the [NOAA relay](https://www.weather.gov/tg/engfiles). The OOMS [SNOM66](https://tgftp.nws.noaa.gov/data/raw/sn/snom66.ooms..txt), [SIOM66](https://tgftp.nws.noaa.gov/data/raw/si/siom66.ooms..txt) and [SMOM66](https://tgftp.nws.noaa.gov/data/raw/sm/smom66.ooms..txt) bulletins rotate by UTC hour. A source link opens the latest bulletin of that type and can change after the page loads. Bidar reads the SYNOP air temperature and shows its observation time in Oman. Look up station details in [WMO OSCAR](https://oscar.wmo.int/surface/). Saiq is 41254.

Station selection runs locally against the connected garden's rounded grid. No location or account information goes to the relay. Bidar uses the nearest reporting station within 10 km, reduced to 6 km for highland gardens and 3 km when either elevation is unknown. Known elevations must agree within 150 m. These conservative defaults cannot capture every microclimate.

One national cache serves all gardens. A missing report can be retried after ten minutes, with an earlier check at the next hour. Readings expire after 100 minutes to allow for publication delays. Without a matching recent report, the card labels the current hour's model estimate as a forecast. Rainfall, daily outlooks and irrigation checks still use forecast data.

## Advice and checks

The short checks prioritise exposure, rain, heat (35 °C or above), cold (3 °C or below), wind (8 m/s or higher), fog and humidity (80% or above, or 25% or below). These thresholds are prompts for observation. Species, soil and actual garden conditions still matter. Watering suggestions require review and do not control equipment.

Background reading includes [Arizona Extension on summer garden care](https://extension.arizona.edu/publication/june-monthly-gardening-guide-pima-county), [Minnesota Extension on leaf wetness](https://extension.umn.edu/about/our-stories/news/yard-and-garden-news/fungal-diseases-a-mid-summer-garden-challenge) and [Oman Meteorology on fog](https://met.caa.gov.om/en/publication/fog/).

The garden contract covers place resolution, consent, isolation, terrain, weather parsing, outages, cache revalidation, local advice, alerts and privacy using synthetic records. For a browser check, exercise both languages, choose two different towns without changing the account, then test a custom site and disconnect.
