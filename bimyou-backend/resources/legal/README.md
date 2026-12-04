# Legal pages

BIMYON does not ship legal text. To publish the pages, add lawyer-approved HTML
fragments here (no <html>/<body> wrapper). Each page can exist per language and/or
as one language-neutral file:

| Page             | Per language (tried first)                               | Any language (tried second) | URL        |
|------------------|----------------------------------------------------------|-----------------------------|------------|
| Privacy policy   | `privacy.ar.html`, `privacy.fr.html`, `privacy.en.html`  | `privacy.html`              | `/privacy` |
| Terms of service | `terms.ar.html`, `terms.fr.html`, `terms.en.html`        | `terms.html`                | `/terms`   |

Lookup for a visitor browsing in language `L`:

1. `{page}.L.html`
2. `{page}.html`
3. any other language file that exists (the default language, Arabic, first)

So a page is published as soon as ANY of its files exists, and a visitor never gets a
404 just because the text was only supplied in another language. When the text served
is in another language than the page, it is wrapped with the matching `lang` / `dir`
attributes. Supply all three languages when you can.

The footer links to a page only when at least one of its files exists. Use these URLs for
the App Store / Google Play privacy-policy fields and for the mobile apps'
`--dart-define=PRIVACY_POLICY_URL=...` / `TERMS_URL=...` build flags.

For developers: the lookup lives in `App\Support\LegalPage` (`exists($page)`,
`path($page, $locale)`, `resolve($page, $locale)`). The folder can be overridden with
`config('bimyou.legal_path')` (used by the tests); it defaults to this directory.
