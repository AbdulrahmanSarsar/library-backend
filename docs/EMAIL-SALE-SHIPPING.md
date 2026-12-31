# Library account recovery, sales and-delivery setup

## Email and OTP (SMTP)

- New registrations require an email. Existing accounts retain their data and
  have a null email until their reader adds and verifies a real email in Profile.
- Phone/password remains the sign-in method. Only verified addresses are eligible
  for password recovery. Verification and replacement require the current password,
  and a successful password reset revokes old access tokens.
- Production OTP is disabled until the operator configures the library's own SMTP
  service and database queue. Never reuse another project's email credentials or
  commit them. Configure on the server, outside Git:
  ```dotenv
  MAIL_MAILER=smtp
  MAIL_HOST=
  MAIL_PORT=587
  MAIL_USERNAME=
  MAIL_PASSWORD=
  MAIL_FROM_ADDRESS=
  MAIL_FROM_NAME="Library"
  MAIL_REQUIRE_TLS=true
  EMAIL_OTP_ENABLED=true
  EMAIL_OTP_QUEUE=default
  ```
  Select the authenticated provider's documented port/TLS settings. For implicit
  TLS the provider may require port 465 and MAIL_SCHEME=smtps. Enable only after
  verifying the SMTP connection and the queue worker. OTPs use explicit SMTP,
  not the log transport, and never return the code to the app.
- Use a persistent queue worker or the existing Hostinger cron command
  `php artisan queue:work database --queue=default --stop-when-empty --max-time=50 --timeout=40`
  every minute with the correct server PHP binary. Keep `schedule:run` configured
  for reminder delivery and pruning expired email challenges.
- Refresh configuration via `php artisan config:cache` after updating .env.
  Verify only with a controlled test mailbox and never expose SMTP credentials or codes.

## Sell and rent

Each book has one transaction type (rent or sale). Existing catalog and historical
order items default to rent, without changing price, quantities or IDs. A new order
copies the authoritative catalog type into the order item at checkout. Rent requires
a valid return date; sales have no return date or library-return action. Mixed
orders work and stock is still deducted at dispatch via the existing stock logic.
Historical data is not rewritten if catalog type changes.

## Optional Babel Express carrier

Babel integration is disabled by default and does not automatically create a carrier
shipment or change order/payment/stock. It uses the documented authentication
method from the existing Mtjry integration: Basic authentication with a separate
library-specific username and password, not an assumed bearer token.

```dotenv
BABEL_ENABLED=false
BABEL_USERNAME=
BABEL_PASSWORD=
```

Only enable after the library has received its own authorized carrier credentials.
The admin confirms shipment details, measured weight, carrier-charge payer and
cash-on-delivery currency/amount before explicitly submitting. A successful carrier
registration saves the tracking number; it does not prove pickup or delivery.
Uncertain responses require carrier reconciliation before another attempt; never
repeat a potentially successful submission. The order owner sees only verified
tracking information, not credentials. Existing orders are not sent automatically.
Carrier operation is tested with HTTP fakes only; no real parcels or carrier
transactions are created during automated testing.
