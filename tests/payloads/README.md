# Live payloads

Responses captured from the live Paystack API (2026-11-30) for endpoints that need
no secret key. They replay what Paystack actually returns, which has drifted ahead
of the OpenAPI spec (new countries, currencies and bank types; a dropped field).

- `live-banks.json` — one bank per (type, currency) pair from `GET /bank` for every
  country Paystack serves.
- `live-countries.json` — `GET /country`.

The SDK's enums follow Paystack's docs, not these payloads. Values the docs don't
list (the EGP and RWF currencies; the bceao, bnr and iban bank types) are kept here
on purpose: they check that such values load as `null` instead of crashing.

Refresh with `curl -s 'https://api.paystack.co/bank?country=<country>'` and
`curl -s https://api.paystack.co/country` (no Authorization header needed).
