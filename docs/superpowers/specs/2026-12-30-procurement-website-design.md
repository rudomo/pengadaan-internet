# Ponorogo internet procurement website: design

## Intent
Open, public information about the procurement of internet services for the Ponorogo Regency Government, run by Dinas Kominfo, plus a place for participants to submit market sounding documents. Wanted as soon as possible.

The site does **not** replace the official process on Inaproc, and says so visibly.

## Goals
- Anyone can read about the procurement, see both packages, their office locations, official PDFs and the timeline.
- Participants sign in by email link and submit market sounding documents.
- Admins manage all content and read submissions.

## Non-goals
- Bidding, evaluation, award or anything else that belongs on Inaproc.
- Passwords stored for anyone.
- More than the two packages' needs: no general multi-project system.

## Constraints
- Own server with WHM/cPanel (root, SSH and Composer available), PHP 8.3 or 8.4, MySQL.
- Existing Keycloak and SMTP server.
- Maintainer knows Laravel and Svelte.
- Site text in Indonesian. Works on phones. Keyboard usable, readable contrast.

## Approaches
1. **Laravel + Inertia + Svelte, Filament admin** (chosen): the sketched design in Svelte for public and participant pages, generated admin screens. Cost: two frontend styles in one project.
2. Laravel + Svelte everywhere: admin matches the sketch, every admin screen written by hand.
3. Laravel Blade + Filament: quickest, but no Svelte.

Next.js + Auth.js was considered earlier and dropped once the hosting (cPanel, PHP) was known. Chosen: 1, for the participant design in the maintainer's own stack without hand-building the admin.

## Look ("Reog")
Black `#120A0A`, red `#E5231B`, gold `#F2B705`, cream `#FFF4E0`, green `#0E8F6E` (done states). Font Bricolage Grotesque, self-hosted. A fan motif inspired by the Reog *dadak merak*, drawn as inline SVG, on the home page hero. Filament takes the same colours and keeps its own layout.

## Pages
- **Beranda** (public): hero, short description, Inaproc notice with link, two package blocks, nearest timeline items.
- **Paket pengadaan** (public): two tabs, each linkable by URL. Each has a map with numbered pins, a table of offices with coordinates, and PDF downloads.
- **Jadwal kegiatan** (public): vertical timeline: done, next (highlighted), later. Each item with a link opens it; external links open in a new tab.
- **Masuk peserta**: email only, then "check your email".
- **Market sounding** (signed in): three steps: company data (company name, contact person, phone), document (choose one package, upload one PDF), review with a truth declaration and send. Back and edit before sending.
- **Admin** (Filament): packages, offices, documents, timeline items, home page text, submissions (view and download).

## Behaviour
- **Participant sign-in:** any email may request a link; first use creates the account. Link is single-use and expires after 15 minutes. Only a hash of the token is stored. Requests are rate limited. The link opens a confirm button, so mail scanners that prefetch links do not use it up.
- **Admin sign-in:** Keycloak only (Socialite Keycloak provider). Access requires a specific Keycloak role. No local admin passwords.
- Participants and admins are separate: a participant account can never reach the admin panel.
- **Uploads:** PDF only, checked by content type as well as extension, stored outside the public web root, downloadable by the owner and admins only.
- Official package PDFs are public downloads.
- Submissions cannot be edited after sending. Each submission is one package and one PDF; a participant may submit for both packages separately.
- **Deadline:** admins set one closing date and time. After it, the server refuses new submissions and the pages show "closed". Unsent drafts and their files are deleted.
- Participant data and files are never public. They are kept with no time limit.
- A confirmation email goes to the participant after sending.
- The declaration and the collected personal data carry a short privacy notice.

## Data (MySQL)
participants, login_tokens, packages, offices (package, name, address, latitude, longitude), package_documents, timeline_items (title, start date, end date, link, status derived from date), submissions (participant, package, company fields, file, sent time), settings (home page text, closing date). The submission row holds its one file.

## Deployment
- Document root points to `public/`.
- Assets built off the server; no Node on the server, no server-side rendering.
- One cron entry for the Laravel scheduler, which also works the mail queue.
- `intl` extension on; PHP upload limits raised to the file limit.
- Secrets only in `.env`.

## Left to the builder
Package versions, map library (Leaflet with OpenStreetMap tiles is the default), component structure, local development setup.

## Defaults chosen by the builder, open to change
- Upload limit: 10 MB.
- Sending again for the same package before the deadline is allowed; admins see all, the newest is marked.
- One closing date for both packages, Asia/Jakarta time.
- The builder drafts the privacy notice and declaration; Dinas Kominfo reviews them.
- One admin role. Its name and whether it is a realm or client role are set in `.env`.
- Timeline items have a start date and an optional end date; an item counts as done after its last day.
