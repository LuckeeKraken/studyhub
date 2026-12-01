# Study Hub

A self-hosted certification study site: chapter-based reading, end-of-chapter questions, progress, a readiness tracker, XP/streaks/badges and themes. PHP 8 + SQLite + Apache. First course included: **Microsoft SC-300 (Identity and Access Administrator)**, 27 chapters in 4 sections.

## Quick start on Windows (Docker)

1. Install **Docker Desktop**.
2. Unzip this folder, open a terminal in it, and run `start.bat` (or `docker compose up -d --build`).
3. Open <http://localhost:8080>.
4. **Register the first account: it becomes the admin.** Other users can register themselves (username, password, email; no verification).

Stop with `stop.bat`. Your data lives in the Docker volume `studyhub-data`, so rebuilding does not erase it.

### No Docker? PHP fallback
Install PHP 8.1+ with `pdo_sqlite` enabled and run: `php -S localhost:8080 -t public`. Data is stored in `data/studyhub.sqlite`.

## Moving to Linux with Apache

```bash
sudo apt install apache2 php libapache2-mod-php php-sqlite3
sudo a2enmod rewrite headers expires
# copy the project to /var/www/studyhub, then point DocumentRoot at its public/ folder
sudo mkdir -p /var/www/studyhub/data && sudo chown -R www-data:www-data /var/www/studyhub/data
```
Vhost: `DocumentRoot /var/www/studyhub/public` with `AllowOverride All`. To keep data outside the web tree, set `STUDYHUB_DATA=/var/lib/studyhub` (e.g. `SetEnv STUDYHUB_DATA /var/lib/studyhub` in the vhost). Use HTTPS if exposing it to the internet.

**Backup:** copy `studyhub.sqlite` (or the Docker volume). **Move servers:** copy that file to the new data folder.

## Adding another study guide

1. Create `content/<slug>/course.json` (copy the SC-300 one for the structure: sections > chapters with `id`, `title`, `minutes`, `file`).
2. Add `chapters/<file>.md` and `chapters/<file>.questions.json` for each chapter.
3. Reload. It appears on the dashboard automatically. No code changes needed.

Markdown callouts: `> [!TIP]`, `[!EXAM]`, `[!WARNING]`, `[!NOTE]`, `[!REMEMBER]`, `[!LAB]`. Chapter frontmatter holds `objectives` and `sources`.

Question format: `[{"id":"q1","type":"single|multi","q":"...","options":[...],"answer":[index],"explain":"..."}]`. Multi-select questions should say "Choose two".

## How readiness is computed
- **Material** = completed chapters / total chapters.
- **Practice** = questions whose **latest** answer is correct / all questions (unanswered count as not yet mastered).
- **Ready** when both are at or above **85%** (set in `course.json`).

## Videos
Each chapter has an optional video slot. Admins can paste a YouTube link or an `.mp4` URL from the chapter page. The course page lists the official Microsoft exam prep resources. No third-party per-chapter videos were verified, so none are pre-filled.

## Voice
Read-aloud and speech-to-text buttons are present but marked "soon" (disabled).

## About the SC-300 content
Written from Microsoft Learn pages (links at the bottom of every chapter) and aligned to the official study guide outline effective **Oct 28, 2026**. It is a paraphrased study aid, not a replacement for the official docs, and Microsoft changes features often. Verify against the linked pages and the current study guide before your exam. The weslbo/sc-300 repo predates the Entra renaming, and the cterpening guide is unofficial, so neither was used as authority.

## Publishing to GitHub
```bash
git init -b main && git add . && git commit -m "Study Hub"
git remote add origin https://github.com/<you>/study-hub.git && git push -u origin main
```
Pushing to `main` runs `.github/workflows/docker.yml`, which builds the image and publishes it to `ghcr.io/<you>/study-hub`. On any machine you can then run:
```bash
docker run -d -p 8080:80 -v studyhub-data:/var/www/data ghcr.io/<you>/study-hub:main
```
(Make the package public in GitHub > Packages if you want to pull it without logging in. Keep the repo private if you don't want the course text public.)

## Adding resources (YouTube, playlists, links)
Each course can have a hand-edited `content/<course>/resources.json` (no rebuild, just refresh):
```json
{
  "groups": [
    { "title": "John Savill", "note": "optional", "items": [
      { "title": "AZ-104 Study Cram v2", "url": "https://www.youtube.com/watch?v=...", "type": "video", "note": "4 hrs" },
      { "title": "AZ-104 study list", "url": "https://www.youtube.com/playlist?list=...", "type": "playlist" }
    ]}
  ],
  "chapters": { "2.4": [ { "title": "Conditional Access deep dive", "url": "https://...", "type": "video" } ] }
}
```
`type` is `video`, `playlist`, `book`, `practice` or `link` (it only sets the icon). Groups appear on the course page; `chapters` entries appear on that chapter. Only `http(s)` links are rendered.

## Keeping courses in a separate folder
Courses are plain folders, so you can add or update one by dropping/replacing `content/<course>/` (it needs `course.json` and `chapters/`). To keep them outside the app, point Docker at your own folder in `docker-compose.yml`:
```yaml
    volumes:
      - D:/study-courses:/var/www/html/content
```
(or set `STUDYHUB_CONTENT` when not using Docker). Progress is stored by course folder name and chapter id, so keep those stable when updating a course.

## Included courses
- **sc-300**: complete (27 chapters, 201 questions).
- **az-104**: 15 chapters (20 min each) and 157 questions across the five sections of the official outline (effective Apr 17, 2026), written from Microsoft Learn. Includes the John Savill AZ-104 Study Cram v2 video (it predates the Apr 2026 outline) and a channel search link in `resources.json`.
