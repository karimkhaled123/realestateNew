# How it is built and why

## Search engines on Cloudways

Angular draws pages in the browser, but search engines and link previews read a page best when its text is already in the HTML. Three ways were considered:

1. **Run Angular on a Node server.** Cloudways sells Node hosting as a separate product from its PHP servers, so this means a second thing to pay for and maintain.
2. **Build every page as a file in advance.** Prices change often, and each change would need a new build.
3. **Let PHP put the text into the page.** Chosen. PHP takes the `index.html` that Angular built, adds the title, description, language links, structured data and readable content from the database, and sends it. Angular then takes over. It needs one PHP server and is always up to date.

The code is in `PageController` and `PageShell`. Everyone gets the same HTML, so this is not cloaking.

`SITE_INDEXABLE=false` tells search engines to stay away until launch. Sample shops are always kept out.

## Security

| Risk | What protects against it |
| --- | --- |
| SQL injection | Queries use bound values. The one number placed directly in SQL is the exchange rate, which comes from the settings file and is printed as a number. |
| Script injection (XSS) | Angular and Blade escape all text. Map labels are set as text. Links must start with `http` or `https`. The Content Security Policy blocks inline scripts and scripts from other sites. |
| Forged requests from other sites (CSRF) | Admin requests need a token in a header, which browsers never add by themselves. The three routes that use a cookie also require a `SameSite=Strict` cookie, a matching origin and a custom header. |
| Stolen logins | The access token lasts 15 minutes and is kept only in memory. The refresh token is in a cookie that scripts cannot read, works once, and ends the login if an old copy is used. The database holds only hashes of both. |
| Password guessing | Limits per email and address, and the same answer for an unknown email and a wrong password. |
| Other sites framing the page | `frame-ancestors 'none'`. |

Styles must stay in `frontend/src/styles.css`, because the policy blocks the inline styles that Angular components would add. The build fails if a component adds its own.

## Privacy

There are no visitor accounts and no visitor cookies, and the application does not store IP addresses. To limit abuse it counts requests under a keyed hash of the address, which is deleted within about a day. The hosting company's own server logs do record IP addresses; keep their retention short in the hosting settings.

Correction and removal requests contain contact details. They are encrypted with `APP_KEY` and deleted 90 days after they are handled.

## Prices

- A price keeps its original currency. The rate in `USD_LBP_RATE` is used only to sort and filter.
- Prices not checked for 90 days are hidden (`MAX_PRICE_AGE_DAYS`).
- "Owner asked to be left out" on a shop hides it everywhere. **Any future price reader must skip shops where `is_opted_out` is true.**

## Leaving room for later

- **More kinds of shop:** add a row to `categories`. The filter appears once a second kind has a shop on the site.
- **Restaurant sign-up:** users already have a `role`. Add an `owner` role, an owner column on `shops`, and a check that owners edit only their own shop.
- **Visitor accounts and ratings:** encrypt personal fields with Laravel's `encrypted` cast, as `OwnerRequest` does. To look someone up by an encrypted email, store a keyed hash beside it.
- **Reading prices from websites:** save them as items with `source_url` and `price_checked_at`.
- **Ads:** `<app-ad-slot>` marks the places and `SHOW_AD_PLACEHOLDERS=true` shows them. No ad code is included. Real ads need AdSense approval, a Google-certified consent tool, an updated privacy page, and a wider policy in `SecurityHeaders.php`.
- **Map pictures:** OpenStreetMap's free tile server gives no guarantee and may block busy commercial sites. Before real traffic, choose a paid provider and change `MAP_TILE_URL` and `MAP_ATTRIBUTION`.
