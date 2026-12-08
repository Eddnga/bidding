# Icon Auctioneers — Case & Document System (pilot)

A Laravel + MySQL app for running Icon Auctioneers' instructions from receipt to remittance:

- **Dashboard.** A sidebar layout with a work queue (All / Overdue / Next 7 days), summary cards, redemption countdowns, the pipeline and recent activity.
- **Instructions & register.** Letters of instruction and court warrants are entered once. They get a register number (ICN/2026/0001) and a register entry document.
- **Statutory workflow.** Each case follows the movable (7-day notice) or immovable (45-day notice) steps. Every step has a due date. Redemption periods close themselves when they expire. An immovable sale can't be recorded until 14 days after the advert.
- **Documents.** Completing a step generates its documents from the case data. These are the proclamation (Sale Form 2), 7-day notification (Sale Form 3), notification of sale, 45-day notice, auction advert, report of sale, certificate of sale, itemised account, receipts and fee notes. Each one opens as a print-ready page: **Print / save as PDF**.
- **Field app.** Agents log in on their phones and see only their own jobs. They list goods with photos and values, and confirm proclamation, service and removal on site.
- **Finance.** Covers the sale price, charges and expenses, the net amount owed to the client, the 15-day remittance deadline, and numbered receipts (M-Pesa code / bank ref).
- **Roles.** Admin (also manages users), office staff, and field agents.
- **Audit trail.** Every action is logged with who did it and when.

No Vite/npm build is needed. The one stylesheet is in `public/css/icon.css`.

## Install

Requirements: PHP 8.2+, Composer, MySQL 8 (or MariaDB 10.6+). No Node/npm build is needed.

```bash
git clone https://github.com/Eddnga/bidding.git icon-cms
cd icon-cms
composer install
cp .env.example .env
php artisan key:generate

# Edit .env: DB_DATABASE, DB_USERNAME, DB_PASSWORD (and APP_URL on the server).
# APP_TIMEZONE is already Africa/Nairobi. Deadlines count in days, so keep it.

php artisan migrate
php artisan db:seed                 # pilot logins + 6 sample cases (for training)
# php artisan db:seed --class=PilotUsersSeeder   # logins only, for the live pilot
php artisan storage:link

php artisan serve                   # http://localhost:8000
```

On shared hosting (cPanel), point the domain's document root at the `public/` folder.

### Daily automation (cron)

Redemption periods close every morning even if nobody opens the app. Add this to the server's crontab:

```
* * * * * cd /path/to/icon-cms && php artisan schedule:run >> /dev/null 2>&1
```

You can also run it by hand: `php artisan icon:tick`.

## Pilot logins

All starter passwords are `ChangeMe2026!`. **Change them on the Users page before staff start.**

| Role | Email |
|---|---|
| Admin | admin@iconauctions.co.ke |
| Office | office@iconauctions.co.ke |
| Field agent | peter@ / grace@ / samuel@iconauctions.co.ke |

## Where to change things

- **Timelines, steps and document names:** `config/icon.php`. Days, step order, which documents each step generates, and which steps agents can confirm in the field.
- **Document wording:** `resources/views/documents/show.blade.php`. One section per document.
- **Firm details on the letterhead:** `config/icon.php` → `firm`.

## Before the pilot goes live

1. **Have the firm's advocate check every template and timeline** against the Auctioneers Act and Rules and the forms Icon actually uses. The wording here is sample wording.
2. Enter the **auctioneer's charges** per the scale of fees for each case. The system does not calculate the scale yet.
3. Serve it over **HTTPS**. Set up **daily database backups** (mysqldump + off-server copy). Also back up `storage/app/public` for photos.
4. Run the training cases with staff, then clear them before real data goes in: `php artisan migrate:fresh` and `php artisan db:seed --class=PilotUsersSeeder`.

## Suggested next phase

- PDF files stored per document (e.g. dompdf), with emailing to the instructing bank.
- SMS to debtors on service and expiry (Africa's Talking), and M-Pesa receipt matching (Daraja).
- A client portal where banks/SACCOs send instructions and see case status.
- Link to the iconauctions.africa bidding site, so advertised lots publish automatically.
- Offline field capture with GPS on each item.
