---
name: Play-reminder timezone behavior
description: Why the daily play-reminder scheduling is timezone-self-consistent, and the one place tz still matters.
---

The `reminders:send-play` command writes `first_played_at` with `now()` and re-matches it with
`whereTime('first_played_at', ...)` against `now()->format('H:i')`. Both sides use the same app
clock, so a reminder fires at the **same real-world wall-clock moment** the player first played,
**regardless of `APP_TIMEZONE`**. Changing the timezone does NOT shift when reminders go out.

**Why it still matters:** the `{first_time}` placeholder rendered *inside the SMS* formats
`first_played_at` in the app timezone. If the app runs in UTC, the message text shows a time ~3h
off Kenya local. Fix: set `APP_TIMEZONE=Africa/Nairobi` (Kenya = UTC+3, no DST).

**How to apply:** on the live server set `APP_TIMEZONE=Africa/Nairobi` in `.env` then
`php artisan config:clear`. In Replit dev, `.env` is read-only — set it via the env-vars tool
(setEnvVars) which the immutable Dotenv loader lets override the `.env` default.
