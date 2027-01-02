# Database migrations

Each file changes a database that already has data. A new installation does not need them: `schema.sql` already has every change.

**How to run one (phpMyAdmin):** make a backup first (database `plantfolio` → **Export** → Go). Then open **Import**, choose the
file and press Go. Run the files in number order, each one once. The SQL that undoes a file is at its end, as a comment.

| File | What it does |
|---|---|
| `001_exchange_requests.sql` | An owner can accept or decline a request |
| `002_saved_listings.sql` | Members can save listings |
| `003_safety.sql` | Report a listing, limits on sign-ups and AI requests, log out everywhere after a password change |
| `004_private_chat.sql` | Private messages between two members |
| `005_chat_safety.sql` | Block a member, report a conversation |
