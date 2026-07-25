# Quillpost

Quillpost is a Symfony JSON API for short journal entries. Capture drafts, publish when ready, archive older notes, and filter by status, tag, or text.

## Stack

- PHP 8.2+
- Symfony 7.4 (FrameworkBundle)
- Validator + Serializer
- JSON file entry store
- PHPUnit + BrowserKit

## Features

- Journal entries with title, body, optional mood, and tags
- Status workflow: `draft` → `published` → `archived` (plus unpublish back to draft)
- Dedicated publish and archive actions
- Filter by status, tag, or free-text search (`q`)
- Request payload validation with `422` responses
- Seeded demo entries on startup

## Architecture

```
Client
  │
  ▼
Controllers (Health, Entry)
  │
  ▼
EntryService
  │
  └── JsonEntryStore (var/quillpost/entries.json)
```

Entries persist in `var/quillpost/entries.json` for the lifetime of your local process tree. Delete that file to reseed demo data.
## Project layout

```
quillpost/
├── bin/console
├── config/
├── public/index.php
├── src/
│   ├── Controller/
│   ├── Dto/
│   ├── Enum/
│   ├── Exception/
│   ├── Model/
│   ├── Repository/
│   └── Service/
├── tests/
├── composer.json
├── LICENSE
├── README.md
└── requests.http
```

## Setup

```bash
git clone https://github.com/<your-username>/quillpost.git
cd quillpost
composer install
```

Copy `.env` values as needed. `APP_SECRET` is required by Symfony; the committed `.env` includes a development default.

## Run

```bash
php -S localhost:8000 -t public
```

- Health: http://localhost:8000/health
- Entries: http://localhost:8000/api/v1/entries

## API overview

| Method | Path | Description |
|--------|------|-------------|
| `GET` | `/health` | Liveness check |
| `GET` | `/api/v1/entries` | List entries (`status`, `tag`, `q`) |
| `POST` | `/api/v1/entries` | Create an entry |
| `GET` | `/api/v1/entries/{id}` | Get one entry |
| `PATCH` | `/api/v1/entries/{id}` | Update an entry |
| `DELETE` | `/api/v1/entries/{id}` | Delete an entry |
| `POST` | `/api/v1/entries/{id}/publish` | Mark published |
| `POST` | `/api/v1/entries/{id}/archive` | Mark archived |

### Example

```bash
# Create a draft
curl -X POST http://localhost:8000/api/v1/entries \
  -H "Content-Type: application/json" \
  -d "{\"title\":\"Harbor light\",\"body\":\"Three paragraphs before lunch.\",\"mood\":\"focused\",\"tags\":[\"writing\"]}"

# Publish it
curl -X POST http://localhost:8000/api/v1/entries/<entry-id>/publish

# Filter published writing notes
curl "http://localhost:8000/api/v1/entries?status=published&tag=writing"
```

## Tests

```bash
vendor/bin/phpunit
```

## License

MIT
