# WITS

A lightweight community blogging platform built with PHP and MySQL.

## Features
- User registration and login
- Create, edit and delete posts
- Image uploads on posts
- Comments (with moderation by post owner)
- CSRF protection on all forms
- Secure password hashing (bcrypt)

## Deploy to Railway (free)

1. Fork or clone this repo to your GitHub account
2. Go to [railway.app](https://railway.app) and sign in with GitHub
3. Click **New Project → Deploy from GitHub repo** and select this repo
4. Click **New Service → Database → MySQL** to add a MySQL database
5. Railway automatically injects `MYSQL_HOST`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD` — no manual config needed
6. Click **Deploy** — the site goes live at your Railway URL
7. (Optional) Add a custom domain in Railway → Settings → Domains

## Run locally

1. Install PHP 8.2+ and MySQL
2. Clone the repo
3. Copy `.env.example` to `.env` and fill in your local DB credentials
4. Create a local MySQL database named `wits`
5. Run: `php -S localhost:8000`
6. Visit: http://localhost:8000

The database tables are created automatically on first visit.

## Environment variables

| Variable         | Description              |
|------------------|--------------------------|
| `MYSQL_HOST`     | Database host            |
| `MYSQL_PORT`     | Database port (default 3306) |
| `MYSQL_DATABASE` | Database name            |
| `MYSQL_USER`     | Database username        |
| `MYSQL_PASSWORD` | Database password        |
