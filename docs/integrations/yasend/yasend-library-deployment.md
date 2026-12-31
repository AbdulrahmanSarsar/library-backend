# YaSend — Library integration deployment notes

**Not deployed or linked to a WhatsApp account.** This is the original MIT-licensed
upstream repository https://github.com/yamenhawari/yasend at
`364e1cece43c12731a1b07d8027bf9746fe1308d`. It is a Python/FastAPI REST
service whose per-session Node worker uses Baileys. It is not an official
WhatsApp Business Platform connection. A disconnected or restricted number
can make OTP recovery unavailable. Do not weaken provider limits, automate
pairing, or work around a provider restriction.

## Installation (dedicated private service; not on shared PHP hosting)

Only after the operator selects a suitable private host and a dedicated
WhatsApp number. Install Python 3.12 (upstream requires 3.11+) and a supported
Node.js runtime. Node 24.24.0 / Python 3.12.16 were used in isolated tests.
Keep all files and secrets outside any web root. In a clean checkout:
```sh
git clone https://github.com/yamenhawari/yasend.git
cd yasend
git checkout --detach 364e1cece43c12731a1b07d8027bf9746fe1308d
git apply --check ../yasend-library-otp.patch
git apply ../yasend-library-otp.patch
git apply --check ../yasend-private-surface.patch
git apply ../yasend-private-surface.patch
python3 -m venv .venv
.venv/bin/python -m pip install -r ../yasend-library-python-lock.txt
npm ci --ignore-scripts --no-audit --no-fund
.venv/bin/python -m pip check
node --test tests/message_worker.test.cjs
```
Python's lock captures tested versions, not a full transitive supply-chain
hash audit; scan and verify dependencies before deployment. npm uses
upstream's exact lock (a public libsignal Git dependency may need normal
HTTPS Git access). Baileys import worked after the above install, but native
phone pairing and a real worker session remain untested. Do not run package
lifecycle scripts blindly.

Run local tests with a fresh, separate database and no real sessions, never
against production. The patched test suite uses fake bridges. For runtime,
use a non-root dedicated service account, a protected secret/env file, a private
data directory (owner only, file creation umask 077), a random stable
`YASEND_MASTER_KEY`, no debug logging, and no outbound webhook or fallback
provider unless explicitly designed and approved. Use a supervisor for the
persistent Python API and its Node worker; keep worker ports private to the
service. Bind to loopback with Uvicorn access logging off:
```sh
# Source a root/operator-protected environment in the service supervisor.
# Service runtime must contain the YASEND_MASTER_KEY and isolated data paths.
.venv/bin/python -m uvicorn main:app --host 127.0.0.1 --port 8000 --no-access-log
```
The stock Docker Compose publishes port 8000 on all interfaces; do **not**
deploy it unchanged. If Laravel is remote, use a trusted private connection
or TLS reverse proxy with valid certificate, allow only exact
`POST /api/send-message` and only the authorized backend; require
authentication and keep all other routes (including docs, health/metrics,
dashboard, session management and worker TCP ports) private.
Do not expose dashboard URLs containing keys; access the operator dashboard
only via a secured local/tunneled session. The service has a master key and
a session API key; session key is not send-only and includes message/session
operations. Laravel receives only the session API key via protected server
configuration. Never place a key in Flutter code, git, a query string, or
client output. Turn off request/response body and query-string logging.
Keep the service disabled in Laravel until explicitly configured and tested.

## REST and failure semantics

`POST /api/send-message` with `X-Api-Key` and JSON `to` (international digits,
no plus), `text`, and `templateKey` beginning `otp_` for OTP messages.
Require HTTP 200 **and** nonempty `id`, `status: "sent"` to record provider
acceptance. This is **not** a delivery/read receipt. Provider may return 409
SESSION_NOT_CONNECTED, 429 restricted/rate errors, 504 WORKER_TIMEOUT or
other failures. A timeout/missing acknowledgement can be ambiguous;
do not automatically resubmit. Do not run a fallback provider not requested.
Customer-order messages require explicit, verified consent, including
withdrawal at send time. An alternative verified support/recovery path
should exist so an unavailable WhatsApp number cannot lock customers out.

## Privacy fixes and residual risks

The OTP patch uses an explicit `otp_` template convention to redact stored
content; outbound echoes have no template marker and are stored only as
metadata to prevent a race/overwrite. It strips outbound bodies from worker
events and media cache, sanitizes sensitive dispatch errors, suppresses the
provider SDK's verbose logger, and extracts the actual
Baileys `WAMessage.key.id` without returning the nested body. It also fixes
only an upstream test's stale hard-coded date; no provider safety setting,
connection behavior, or delivery limit is altered. The private-surface patch
removes master-key startup logging, suppresses the native URL access logger,
requires an explicit key, and prevents dashboard static-file traversal.
Never expose real historical data or edit/replay OTP messages. Keep protected
short-retention logs/data, restricted DB access/backups, and document that
WhatsApp messages can still remain on linked devices and recipients' phones;
the patch cannot guarantee remote deletion, secrecy of a compromised
linked device, upstream library internals or delivery. A fresh dedicated
sender is preferable. Avoid storing OTP body or provider errors in Laravel.

## Local verification

- Pinned Python dependency install and `pip check` passed; npm lock install
  with lifecycle scripts disabled completed. Baileys imported successfully
  without connecting a phone.
- OTP/store/error hardening confirmed with fake bridges, including an
  outbound OTP echo before and after the send response, missing provider ID,
  and a simulated error containing the OTP.
- Both Node fake-worker tests passed.
- Private local HTTP smoke: `GET /api/health` 200 (workers 0), creation of
  an isolated unpaired test session 201 pending, authenticated send preflight
  refused 409 SESSION_NOT_CONNECTED, unauthenticated send refused 401.
  No QR generated, no worker started, no credentials or actual sends made.
- Actual OTP/notification delivery, stable linked session, and hosting
  capability remain unverified until a permitted host and dedicated number
  are chosen and connected by the account owner.
