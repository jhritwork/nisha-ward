# Ward Member Digital Portfolio --- AI Agent Build Specification

**Document purpose:** This is the source-of-truth implementation brief
for an AI coding agent. Build the application described here without
expanding it into a multi-tenant SaaS, municipal ERP, or complex
ward-management platform.

## 1. Product overview

Build a simple, mobile-first website for **one elected ward member**.
The website is the member's digital portfolio and a lightweight digital
office for communicating with residents.

The product has two parts:

1.  **Public website:** Presents the ward member's profile, work,
    achievements, events, announcements, gallery, and contact details.
    It also lets citizens submit a complaint/request or suggestion.
2.  **Admin panel:** Lets the ward member or an assistant update the
    profile, publish activities and events, manage announcements and
    gallery content, and process citizen requests.

### Product principles

-   One installation represents one ward member and one ward profile.
-   No organization management, ward management module, tenant
    management, municipality dashboard, or multi-tenancy.
-   Keep workflows straightforward and usable by non-technical staff.
-   Do not build a separate mobile app. The website must work well on
    mobile.
-   Public pages must be fast, accessible, search-engine friendly, and
    easy to share.
-   Build only the features in this brief. Do not invent extra modules.

## 2. Users and roles

### Public visitors

-   Can view all published public content.
-   Can submit a citizen request/complaint or suggestion without
    creating an account.
-   Can contact the ward member through phone or WhatsApp.

### Admin / Ward Member

-   Full access to the admin panel.
-   Can manage profile, activities, events, announcements, gallery,
    citizen requests, and website settings.
-   Can create and manage admin/assistant accounts if that capability is
    enabled.

### Assistant / Staff

-   Can manage content and citizen requests.
-   Must not manage privileged account/security settings unless
    explicitly granted.
-   Start with a simple role implementation. Do not introduce a large
    permissions framework unless it is genuinely needed.

For the first deployment, a single admin account is acceptable. Keep the
code ready for an assistant account without making it a launch
dependency.

## 3. Public website information architecture

Main navigation:

1.  Home
2.  About Me
3.  My Work
4.  Events & News
5.  Gallery
6.  Contact

Citizen services should be prominent on the home page and reachable from
the navigation or a clear call-to-action.

### 3.1 Home page

Recommended section order:

1.  Header with configurable logo/name and navigation.
2.  Hero/profile banner:
    -   Modern, image-led banner with strong typography and layered visual
        treatment rather than a plain text-and-photo layout.
    -   Optional approved wide banner photograph, managed in Member
        Profile separately from the portrait. Support upload, preview,
        replacement, removal, and a required image description.
    -   Responsive image cropping with readable text overlays. Use a
        clearly decorative neighbourhood illustration when no approved
        banner is supplied; never fabricate a photograph.
    -   Member portrait.
    -   Member name.
    -   Designation: Ward Member / पार्षद.
    -   Ward number and city.
    -   Short introduction/tagline.
    -   Calls to action: "View My Work" and "Contact / Submit Request".
3.  Short "About Me" section.
4.  Development work highlights.
5.  Recent activities.
6.  Upcoming events.
7.  Latest announcements.
8.  Photo gallery preview.
9.  Citizen connect section:
    -   Submit a complaint/request.
    -   Share a suggestion.
    -   WhatsApp / phone contact.
10. Footer with contact information, social links, and privacy notice.

Do not display invented metrics, achievements, project counts, budgets,
endorsements, or claims. Only display information entered and approved
by the admin.

### 3.2 About Me

Display: - Biography. - Profile photograph. - Designation. - Ward number
and locality/city. - Public office/contact details. - Optional public
experience and responsibilities.

All content must be editable in the admin panel.

### 3.3 My Work

Show published development activities and achievements as cards.

Each activity should support: - Title. - Slug. - Description. -
Category. - Activity date. - Location/locality (optional). - Status
(e.g. Proposed, In Progress, Completed, On Hold). - Cover image and
additional images. - Published/unpublished state. - Created and updated
timestamps.

Activity detail pages should have shareable URLs and social preview
metadata. Do not present an activity as completed unless its status is
set to Completed.

### 3.4 Events & News

Events support: - Title. - Description. - Event date and time. -
Venue. - Optional map/location URL. - Poster/cover image. - Status:
Upcoming, Completed, Cancelled. - Published/unpublished state.

Announcements support: - Title. - Short summary. - Body/content. -
Optional image. - Publication date. - Optional expiry date. -
Published/unpublished state.

Show upcoming events separately from past events. Clearly mark cancelled
events. Allow an admin to share event pages through the native share
mechanism where supported, with copy-link fallback and WhatsApp share
link.

### 3.5 Gallery

-   Support albums with title and description.
-   Support multiple images per album.
-   Support video links (e.g. YouTube) rather than uploading large video
    files initially.
-   Only published albums/media are public.
-   Validate uploaded file type and size.
-   Provide image alt text where practical.

### 3.6 Contact

Display configurable: - Phone number. - WhatsApp number. - Office
address. - Office hours. - Email (optional). - Social media links. -
Map/location link (optional).

Provide a simple contact form only if it can be protected against spam.
Phone and WhatsApp links should be prominent on mobile.

## 4. Citizen Connect

This is a lightweight request intake feature, not a municipal complaint
ERP.

### 4.1 Citizen request form

No citizen account is required.

Fields: - Citizen name (required). - Mobile number (required). - Submission
type: Request, Complaint, or Suggestion (required). - Issue category
(required for requests/complaints; suggestions may use Other). - Locality/address (optional but
recommended). - Description (required). - Photo attachment (optional). -
Consent checkbox acknowledging the privacy notice (required).

Suggested request categories: - Road / pothole. - Water supply. - Street
light. - Garbage / cleanliness. - Drainage. - Park / public space. -
Other.

The admin may manage the category list or use a simple fixed list
initially. Submission type is independent of category; suggestions use
the same private intake and staff-processing workflow, not a public feed.

### 4.2 Submission behaviour

-   Validate all fields server-side.
-   Apply rate limiting and spam protection.
-   Generate a unique, non-sequential public reference number.
-   Show a confirmation screen with the reference number.
-   Do not expose citizen information publicly.
-   Send an admin notification through email if configured.
-   Provide admin-only Citizen Connect settings to pause/enable intake and
    configure the approved privacy contact, notice version, positive
    citizen/backup retention periods, and deletion-responsible role.
    Explicit privacy approval is required; incomplete configuration keeps
    the public form closed and shows administrators a readiness checklist.
-   Reject submissions from stale forms after the notice version changes.
-   Provide encrypted admin-managed SMTP credentials and a test-email
    action. Require the current administrator password for mail settings.
    Do not claim inbox delivery based only on provider acceptance.
-   SMS/WhatsApp notifications are optional integrations and must not
    block submission if unavailable.

### 4.3 Request management

Admin can: - View and search requests. - Filter by status and
category. - View request details and attachment. - Update status. - Add
an internal note. - Add a citizen-visible update/remark. - View status
history.

Statuses: - New. - In Progress. - Resolved. - Closed.

Store every status change in a history table. Do not overwrite history.

For the first release, citizens do not need a self-service tracking
account. They can contact the office and quote the reference number. An
OTP-based tracking feature may be considered later, but is out of scope
for the initial build.

Important: The website is independently operated by the ward member. Do
not claim that a submission is officially registered with a municipal
department unless a real integration and authorization exist. Use
wording such as "Request received by the ward office."

## 5. Admin panel

Provide a secure `/admin` area with a simple dashboard.

### Dashboard

Show useful counts: - New citizen requests. - Requests in progress. -
Resolved requests. - Upcoming events. - Published activities.

Counts must be calculated from database records. Never hardcode sample
metrics in production.

### Admin navigation

-   Dashboard.
-   Member Profile.
-   My Work / Activities.
-   Events.
-   Announcements.
-   Gallery.
-   Citizen Requests.
-   Website Settings.
-   Users (only if assistant accounts are enabled).
-   My account (including current-password-protected password changes).

### Content management expectations

-   Create, edit, publish/unpublish, and delete/archive records as
    appropriate.
-   Use confirmation before destructive actions.
-   Provide clear validation errors and success messages.
-   Support image preview and replacement.
-   Use pagination and search for lists.
-   Use sensible empty states.
-   Ensure forms are usable on mobile and desktop.
-   Make Draft, Scheduled, Published, and Expired states explicit. Provide
    Save changes, Save as draft, Publish now, and Schedule actions.
    Saving by keyboard must not implicitly publish a draft.
-   Provide authenticated, non-indexable, non-cacheable private previews;
    do not offer public share controls for a private preview.
-   Keep work-completion status independent of publication. Categorize
    events by their actual date, with past events visible in Past dates.
-   Support twelve 5 MB gallery images plus a 5 MB cover in one request;
    configure the aggregate web/PHP request ceiling accordingly.
-   Administrators can create/update staff, change roles, reset passwords,
    and deactivate accounts after confirming their current password.
    Prevent self-demotion/deactivation and removal of the final active
    administrator. Revoke sessions when passwords or access change.
-   Provide secure interactive CLI recovery, never command-line passwords.

## 6. Branding, design, and UX

### Visual direction

Use a modern, trustworthy civic design. Avoid an overly flashy or
aggressively political visual style.

The initial deployment uses a BJP-inspired saffron, green, and white
identity. Party branding must be configurable from Phase 1, not deferred.
Use a professional civic presentation rather than political persuasion
or targeting features.

### Configurable party branding

-   Keep member identity and party identity separate. Changing party
    settings must not change the member profile or historical content.
-   Provide an admin-only Branding section under Website Settings:
    party name, abbreviation, approved party logo, primary colour,
    secondary colour, accent colour, independent site logo, favicon,
    and a show/hide party identity toggle.
-   Initial party identity: Bharatiya Janata Party (BJP). Suggested
    starting colours: saffron `#C64F00`, green `#176B3A`, accent
    `#FFB347`, light surface `#FFF9F2`, and dark text `#202820`.
    These are design defaults, not a claim of official brand standards.
-   Use owner-supplied, authorized logo assets. Until supplied, show
    text identity rather than inventing or downloading a party symbol.
-   Store branding in the existing settings table. Use shared semantic
    CSS tokens for brand colours, surfaces, text, and interactive states.
    Apply them consistently to Bootstrap components and public layouts.
-   Validate colour values and uploaded branding assets server-side.
    Ensure readable contrast, visible focus states, and accessible
    button/link states. Do not assume white text is readable on saffron.
-   Only admins may change branding. Assistants cannot alter it.
-   Keep semantic request-status colours independent of party branding.
-   Branding changes must affect shared layouts and default social
    sharing metadata without rewriting existing photos or content.
-   Support other parties and a neutral presentation without code edits,
    separate templates, tenancy, a theme builder, or a custom CSS editor.

Use: - Clear typography and readable font sizes. - Large, high-quality
member portrait. - Consistent content cards. - Clear buttons and status
labels. - Good contrast and keyboard accessibility. - Responsive
layouts, especially for small Android phones. - Hindi and English
support. The initial interface may launch in one language if translation
content is not yet supplied, but structure should support localization.

Do not use stock or AI-generated imagery as if it were the real ward
member or real development work. Use clearly marked placeholders until
authentic, approved assets are supplied.

### Promotion and sharing

The site is the central digital profile destination. Include: -
SEO-friendly page titles and descriptions. - Open Graph metadata for
social sharing. - Shareable URLs for activities and events. - WhatsApp
share links. - Copy-link action. - QR-code-friendly canonical homepage
URL (QR image generation can be a later admin utility). - Sitemap and
robots configuration.

Paid advertising is not part of the software build. If the member
chooses to advertise, they must comply with applicable Indian election
laws, expenditure/disclosure requirements, and platform policies. Do not
create ad targeting or political persuasion features.

## 7. Technology stack

Use the following stack unless the repository already has a compatible,
established choice:

-   Backend: Laravel.
-   Frontend: Blade server-rendered templates.
-   CSS: Bootstrap 5.
-   Dynamic components: Livewire 4, used selectively for admin
    interactions and forms.
-   Lightweight JavaScript: Alpine.js where needed.
-   Database: MySQL.
-   Authentication: Laravel authentication using a maintained,
    compatible Laravel starter/auth package, with Blade/Bootstrap views.
    Do not introduce a second CSS framework. Avoid loading Alpine twice
    if the selected Livewire version already provides it.
-   Authorization: Simple role middleware/policies. Avoid unnecessary
    complexity.
-   File storage: Laravel filesystem; local storage initially, with
    S3-compatible storage support kept straightforward.
-   Hosting: DigitalOcean VPS or equivalent managed VPS.
-   Web server: Nginx with PHP-FPM.
-   Queue: Use Laravel queues only where needed for email/notifications
    or image processing. A Redis dependency is not required at launch.
-   Development: Docker Compose using the existing local Docker engine,
    with project-scoped PHP application, Nginx, and MySQL services.
    Use a persistent named MySQL volume, health checks, and configurable
    host ports. Do not modify or remove unrelated containers or volumes.
    Run migrations and automated feature tests in the Docker environment
    against a separate MySQL testing database, never the development data.

Do not use React, Vue, a separate SPA, microservices, Kubernetes, or a
complex multi-tenant architecture.

Before installing dependencies, inspect the existing repository and
Laravel/PHP versions. Choose package versions compatible with the
project. Do not assume a framework version without checking.

## 8. Simple database design

Use migrations, foreign keys, indexes, timestamps, and appropriate soft
deletes.

Suggested tables:

### `users`

-   id
-   name
-   email (unique)
-   password
-   role (e.g. admin, assistant)
-   is_active
-   email_verified_at (if used)
-   remember_token
-   timestamps

### `member_profiles`

One profile row for this installation. - id - name - designation -
ward_number - locality - city - district (optional) - state - biography
(long text) - short_intro - profile_photo - phone - whatsapp - email
(optional) - office_address - office_hours (optional) - social_links
(JSON or normalized fields) - timestamps

Also store optional `banner_image` and `banner_alt` independently of
`profile_photo`. Removing the banner restores the illustrated homepage
without changing the portrait or party branding.

### `activities`

-   id
-   title
-   slug (unique)
-   summary
-   description
-   category
-   location (nullable)
-   activity_date (nullable)
-   status
-   cover_image (nullable)
-   is_published
-   published_at (nullable)
-   timestamps
-   soft deletes if appropriate

### `activity_media`

-   id
-   activity_id (foreign key)
-   file_path
-   alt_text (nullable)
-   sort_order
-   timestamps

### `events`

-   id
-   title
-   slug (unique)
-   summary (nullable)
-   description
-   event_date
-   venue
-   location_url (nullable)
-   poster_path (nullable)
-   status (upcoming, completed, cancelled)
-   is_published
-   published_at (nullable)
-   timestamps

### `announcements`

-   id
-   title
-   slug (unique)
-   summary (nullable)
-   content
-   image_path (nullable)
-   published_at (nullable)
-   expires_at (nullable)
-   is_published
-   timestamps

### `galleries`

-   id
-   title
-   slug (unique)
-   description (nullable)
-   is_published
-   published_at (nullable)
-   timestamps

### `gallery_media`

-   id
-   gallery_id (foreign key)
-   file_path
-   media_type (image or video_link)
-   video_url (nullable)
-   alt_text (nullable)
-   sort_order
-   timestamps

### `request_categories` (optional if categories are configurable)

-   id
-   name
-   is_active
-   sort_order
-   timestamps

### `citizen_requests`

-   id
-   reference_number (unique, non-sequential)
-   citizen_name
-   mobile
-   submission_type (request, complaint, suggestion; separate from category)
-   category_id (nullable) or category string
-   locality (nullable)
-   description
-   attachment_path (nullable)
-   status (new, in_progress, resolved, closed)
-   privacy_consent_at
-   privacy_notice_version
-   received_at
-   resolved_at (nullable)
-   timestamps

### `request_updates`

-   id
-   citizen_request_id (foreign key)
-   user_id (nullable foreign key)
-   old_status (nullable)
-   new_status (nullable)
-   note
-   visibility (internal or citizen_visible)
-   created_at

### `settings`

-   id
-   key (unique)
-   value (text/JSON)
-   timestamps

Avoid adding organization, ward, tenant, municipality, or
member-assignment tables. The ward details live in `member_profiles`.

## 9. Suggested Laravel project structure

Keep the application conventional and easy for another developer to
understand.

``` text
app/
  Models/
    User.php
    MemberProfile.php
    Activity.php
    ActivityMedia.php
    Event.php
    Announcement.php
    Gallery.php
    GalleryMedia.php
    CitizenRequest.php
    RequestUpdate.php
    Setting.php
  Http/
    Controllers/
      Public/
      Admin/
    Requests/
    Middleware/
  Policies/
  Notifications/
  Jobs/

resources/
  views/
    layouts/
      public.blade.php
      admin.blade.php
    public/
      home.blade.php
      about.blade.php
      activities/
      events/
      announcements/
      gallery/
      citizen/
      contact.blade.php
    admin/
      dashboard.blade.php
      profile/
      activities/
      events/
      announcements/
      gallery/
      requests/
      settings/
    components/

routes/
  web.php
  admin.php

database/
  migrations/
  seeders/
  factories/

tests/
  Feature/
  Unit/
```

Use service classes only when a workflow genuinely benefits from them.
Do not create layers or abstractions merely for architectural
appearance.

## 10. URL structure

Public: - `/` - `/about` - `/my-work` - `/my-work/{slug}` - `/events` -
`/events/{slug}` - `/announcements` - `/announcements/{slug}` -
`/gallery` - `/gallery/{slug}` - `/citizen-request` - `/contact` -
`/privacy`

Admin: - `/admin` - `/admin/profile` - `/admin/activities` -
`/admin/events` - `/admin/announcements` - `/admin/gallery` -
`/admin/requests` - `/admin/settings`

Use named routes and route model binding. Protect all admin routes with
authentication and authorization middleware.

### Publication and event timing rules

Public content must have its published flag enabled and a non-null
publication timestamp at or before the current time. Announcements must
also have no expiry or an expiry in the future. Apply the same rules to
home previews, listings, detail pages, related content, metadata, and the
sitemap; unavailable detail pages return 404.

Use the configurable site timezone, initially `Asia/Kolkata`, for input
and display; store timestamps consistently in UTC. Event placement into
upcoming/past lists is determined by event time, not solely by manually
maintained status. Preserve explicit Completed and Cancelled labels;
never imply an event was completed just because its scheduled time passed.

## 11. Security and privacy requirements

This application stores citizens' personal information. Treat it as
private data.

-   Use CSRF protection and secure session settings.
-   Validate all input server-side.
-   Rate-limit citizen submissions and login attempts.
-   Add spam protection (honeypot and/or CAPTCHA where appropriate).
-   Validate uploaded file MIME type, extension, and size.
-   Generate safe server-side filenames; do not trust user-supplied
    paths.
-   Store citizen request attachments in private storage, not a public
    directory.
-   Require authorization for viewing citizen details and attachments.
-   Never expose citizen mobile numbers or names on public pages.
-   Escape user-generated content; sanitize any permitted rich text.
-   Use policies to ensure assistants only perform permitted actions.
-   Log important admin actions and status changes.
-   Keep secrets in environment variables.
-   Configure HTTPS.
-   Provide a privacy notice and collect explicit consent at request
    submission.
-   Define a reasonable data retention and deletion process.
-   Record the accepted privacy-notice version with consent. Before
    launch, the owner must approve the privacy contact, request retention
    period, deletion responsibility, and backup-retention period.
    Document a deliberate staff-operated deletion process; do not silently
    enable automated deletion or retain citizen data indefinitely by default.
-   Take regular database and media backups and test restoration.
-   Follow applicable Indian data-protection requirements, including the
    DPDP framework and rules in force at deployment time.

The website must clearly state that it is an independently operated
ward-member website, not an official municipal government portal, unless
formal authorization says otherwise.

## 12. Notifications

Initial release: - Show successful submission confirmation with
reference number. - Notify admin by email if email is configured. - Do
not make external messaging services mandatory.

Later optional enhancements: - SMS OTP. - WhatsApp Business API
notifications. - Citizen-visible status updates. - Event reminders.

Do not use unofficial WhatsApp automation or scrape personal contact
lists.

For the initial release, a citizen-visible remark means wording staff may
communicate manually to the citizen. It is not a public feed or reference-
number lookup endpoint. No citizen details, attachments, or updates may
be retrieved publicly by knowing a reference number.

## 13. Testing and quality requirements

Create automated tests for at least:

### Public website

-   Homepage loads.
-   Only published activities/events/announcements/gallery content is
    visible.
-   Detail pages return 404 for unpublished or missing content.
-   Contact links and share URLs are correct.

### Admin

-   Guests cannot access admin routes.
-   Admin can create/update/publish content.
-   Assistant permissions are enforced if assistants are enabled.
-   Validation errors are shown correctly.
-   Destructive actions require confirmation.

### Citizen requests

-   Valid request can be submitted.
-   Invalid input is rejected.
-   Rate limiting works.
-   Reference number is unique and not predictable.
-   Private attachments cannot be accessed publicly.
-   Citizen personal details are not exposed in public responses.
-   Status changes create history records.

### General

-   Responsive layouts on mobile and desktop.
-   Accessible labels and keyboard navigation.
-   No broken links or missing images.
-   Production configuration has debug disabled.
-   Database backup and restore procedure is documented.
-   Admin branding changes persist and appear consistently on public
    layouts; assistants cannot change them.
-   Invalid branding colours/assets are rejected and supported palettes
    preserve contrast and keyboard focus visibility.
-   Future-dated and expired content is excluded everywhere public.
-   Requests, complaints, and suggestions use the correct submission type.
-   Consent records include the privacy-notice version.

## 14. Delivery phases

Build incrementally. Do not attempt every feature in one large
code-generation step.

### Phase 1 --- Foundation

-   Inspect repository and runtime versions.
-   Set up Laravel application.
-   Configure MySQL.
-   Create migrations and models.
-   Configure authentication.
-   Create admin layout and public layout.
-   Add profile management.
-   Add admin-only configurable party branding, initially BJP-inspired,
    with independent member identity and accessible shared design tokens.
-   Provide Docker Compose development services and MySQL configuration.

**Acceptance:** Admin can log in and update the member profile; public
homepage displays the saved profile. Admin can change party identity,
logos, and colours without editing application code. Branding changes
preserve accessibility and do not alter member content or citizen data.
Docker services are healthy and migrations/tests run against MySQL.

### Phase 2 --- Portfolio content

-   Activities CRUD and public detail pages.
-   Events CRUD and event listing/detail pages.
-   Announcements CRUD.
-   Gallery albums and media.
-   Contact details and social links.

**Acceptance:** Admin can publish content and it appears correctly on
the public website, including mobile.

### Phase 3 --- Citizen Connect

-   Citizen request form.
-   Server-side validation and spam/rate protection.
-   Unique reference number.
-   Admin request list and detail.
-   Status changes and history.
-   Optional admin email notification.

**Acceptance:** A citizen can submit a request without an account; admin
can process it and view its full history securely.

### Phase 4 --- Launch readiness

-   SEO and social metadata.
-   Hindi/English public and administrator interface, including validation;
    owner-entered editorial content is not automatically translated.
-   Privacy notice.
-   Security review.
-   Responsive and accessibility checks.
-   Opt-in encrypted MySQL/public-media/private-attachment backups,
    manifest/checksum verification, approved retention, guarded restore,
    and an isolated MySQL restore-check that never overwrites live media.
-   Production deployment.
-   Admin handover instructions.

**Acceptance:** The site is secure, usable on mobile, populated with
approved content, and deployable from documented instructions.

## 15. Out of scope for initial release

Do not build: - Organizations or tenants. - Ward management module. -
Municipality-level dashboards. - Multi-ward or multi-member
administration. - Citizen login/account portal. - OTP-based self-service
complaint tracking. - Complex complaint assignment engine. -
Government/municipal API integrations. - Accounting, budgets,
procurement, or payments. - Staff attendance or HR. - Native Android/iOS
applications. - Advanced analytics. - Paid advertising management or
political targeting.

## 16. Content and launch checklist

The implementation agent should provide a content checklist for the site
owner to supply:

-   Approved member name and designation.
-   Ward number and locality.
-   City, district, and state.
-   Authentic profile photograph.
-   Short introduction and biography.
-   Verified contact details and office address.
-   Approved social media URLs.
-   Verified activity/project descriptions and photographs.
-   Upcoming event details and posters.
-   Announcements.
-   Gallery photographs and captions.
-   Privacy notice text and consent wording.
-   Approved party identity, authorized party/site logos and favicon,
    or approval to launch with text-only party branding.
-   Privacy contact, notice version, retention/deletion policy, and
    backup-retention policy.

Do not fabricate any of this information. Use clearly marked
placeholders until the site owner supplies it.

## 17. Instructions to the AI coding agent

1.  First inspect the existing repository, framework version, installed
    packages, and current implementation.
2.  If the repository is empty, create a clean Laravel application using
    versions compatible with the available PHP runtime.
3.  Present a concise implementation plan and list any essential
    assumptions before making broad changes.
4.  Implement one delivery phase at a time.
5.  Use migrations, models, controllers, Blade views, Livewire
    components, validation requests, policies, and tests consistently.
6.  Keep code readable and conventional. Avoid overengineering.
7.  Do not replace the selected stack with React, Vue, a SPA,
    microservices, or a multi-tenant architecture.
8.  Do not add features outside this specification without explaining
    why and receiving approval.
9.  Run migrations and automated tests after each meaningful phase.
10. Fix failing tests and obvious UI/security issues before proceeding.
11. Do not claim a feature is complete unless it is implemented and
    tested.
12. At the end of each phase, report:
    -   Files created/modified.
    -   Database changes.
    -   Routes and features implemented.
    -   Tests executed and results.
    -   Configuration or credentials still needed.
    -   Any known limitations.
13. Never commit real credentials, API keys, citizen personal data, or
    production database dumps.
14. Provide a README with local setup, environment variables,
    migrations, seeding, tests, storage setup, deployment, backup, and
    restore instructions.

## 18. Definition of done

The first release is complete when:

-   The ward member has a professional, mobile-friendly public profile.
-   The admin can update profile information without editing code.
-   The admin can publish development activities, events, announcements,
    and gallery content.
-   Citizens can submit a complaint/request or suggestion without
    registering.
-   The admin can securely view and update citizen requests.
-   Request status history is retained.
-   Private citizen information and attachments are protected.
-   Public pages show only approved/published content.
-   Website pages have working SEO and social-sharing metadata.
-   The application has automated tests and deployment documentation.
-   Party name, colours, approved logos, and visibility can be changed
    by an admin without editing code or altering member/citizen records.
-   The development environment starts with Docker Compose and uses
    persistent MySQL storage; tests use an isolated MySQL database.
-   No organization, ward hierarchy, tenancy, or unnecessary ERP modules
    have been introduced.

------------------------------------------------------------------------

**Final product definition:** A simple, single-ward-member digital
portfolio website with an admin panel, event announcements, development
activity showcase, gallery, contact options, and lightweight citizen
request management.
