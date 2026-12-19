# Yu-Gi-Oh! Tournaments in Hungary

A web application that lists upcoming Yu-Gi-Oh! tournaments in Hungary. The app fetches tournament data from the Konami Card Game Network API and displays it in an easy-to-browse format with filtering capabilities.

**Note**: This web app was developed with the help of [Cursor](https://cursor.sh), an AI-powered code editor.

## Features

- **Tournament Listings**: View all upcoming Yu-Gi-Oh! tournaments in Hungary
- **Store Filtering**: Filter tournaments by store location (Metagame, Remetebarlang, SAS és KOS, etc.)
- **Event Category Filtering**: Filter by tournament type (Local, OTS, Regional, Nemzeti)
- **Week Organization**: Tournaments are grouped by week with clear separators
- **Detailed Information**: Each tournament card shows:
  - Tournament name and number
  - Event type and structure
  - Date and time (with day of week in Hungarian)
  - Location and address (clickable Google Maps link)
  - Player count and reservation status
  - Store type badges

## Live Demo

🌐 **Live Site**: [https://yugiohverseny.hu](https://yugiohverseny.hu)

## Tech Stack

- **React 19** with TypeScript
- **Vite** for build tooling
- **Axios** for API requests
- Modern CSS with gradients and animations

## Development

```bash
# Install dependencies
pnpm install

# Start development server
pnpm dev

# Build for production
pnpm build

# Preview production build
pnpm preview
```

### Tests

Tests run against a separate MySQL database configured in `.env.testing` (copy `.env.testing.example`); the regular `.env` is never used, and tests refuse to run unless the database name ends in `_test`. Each test runs inside a transaction that is rolled back, so tests don't migrate anything themselves.

```bash
# Create/rebuild the test database (only needed initially and when migrations change)
bin/setup-test-db

# Run the tests
php artisan test
```

## Visitor statistics

The frontend sends one anonymous beacon per page load to `POST /api/visits`, which stores a row in the `visits` table. No cookies are set and neither the IP address nor the full user agent is stored: visitors are identified by `visitor_hash`, a SHA-256 of IP + user agent salted with a secret that is replaced every day (UTC). This means visitors can be counted uniquely per day, but not linked across days, so weekly/monthly figures below are sums of daily uniques. Bots are filtered out.

```sql
-- Unique visitors and page views per day
SELECT DATE(visited_at) AS day, COUNT(DISTINCT visitor_hash) AS visitors, COUNT(*) AS views
FROM visits GROUP BY day ORDER BY day DESC;

-- Visitors per week, starting Monday (sum of daily uniques)
SELECT DATE_SUB(day, INTERVAL WEEKDAY(day) DAY) AS week, SUM(visitors) AS visitors
FROM (SELECT DATE(visited_at) AS day, COUNT(DISTINCT visitor_hash) AS visitors FROM visits GROUP BY day) d
GROUP BY week ORDER BY week DESC;

-- Top referrers in the last 30 days
SELECT COALESCE(referrer_host, '(direct)') AS referrer, COUNT(DISTINCT DATE(visited_at), visitor_hash) AS visitors
FROM visits WHERE visited_at > NOW() - INTERVAL 30 DAY
GROUP BY referrer ORDER BY visitors DESC;

-- Device / browser split in the last 30 days
SELECT device, browser, COUNT(DISTINCT DATE(visited_at), visitor_hash) AS visitors
FROM visits WHERE visited_at > NOW() - INTERVAL 30 DAY
GROUP BY device, browser ORDER BY visitors DESC;
```

## License

MIT License - see [LICENSE](LICENSE) file for details.
