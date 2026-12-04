# Activating e-mail codes (sign-up verification + password reset)

State today: **e-mail sending is OFF in production** (`BIMYOU_EMAIL_ENABLED` is false by default
when `APP_ENV=production`). While it is off:

* "Forgot password" (API and website) answers *"We could not send your verification code right
  now…"* (HTTP 503) for every contact, existing or not. No code is created, nothing is claimed sent.
* App sign-up needing a code answers the same 503 and **creates no account** (one transaction).
* Website sign-up needs no code (signed in immediately) and is unaffected.
* If e-mail is ON but the SMTP server rejects a message, the code is deleted, the failure is logged
  (`storage/logs`, message `Could not send a verification email.` with the reason, never the
  password) and the caller gets the error. For "forgot password" the public answer stays the generic
  *"If an account exists…"* so the response never reveals which addresses have an account.

## Switch-on checklist (once a real mailbox exists)

1. Create the mailbox (e.g. `contact@bimyou.ma`) and note its password.
2. On the server `.env` set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`
   (`smtps` for 465, `smtp` for 587), `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`
   (= the mailbox), `MAIL_FROM_NAME`. `scripts/set_mail_password.sh` does this and sends a test.
3. `bash scripts/test_mail.sh you@example.com` must print `SENT-OK` and the mail must arrive.
4. Only then set `BIMYOU_EMAIL_ENABLED=true` and run `php artisan optimize:clear`.
5. Test end to end: forgot password → code by e-mail → code screen → new password screen.

`BIMYOU_ADMIN_EMAIL` (private, never displayed) receives the contact-form notifications and other
administrative messages; `BIMYOU_SUPPORT_EMAIL` is the PUBLIC contact address shown on the pages.
