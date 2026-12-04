# StudyHub

Online collaborative learning platform (HTML, CSS, vanilla JavaScript, PHP, MySQL). Runs on XAMPP and InfinityFree.
Needs PHP 7.4 or newer with PDO MySQL, mbstring and GD (image library).

## Folder guide
- `config/` settings (`config.local.php` for XAMPP, `config.production.php` for InfinityFree, `constants.php` for limits and lists)
- `includes/` shared code: database, login/roles, CSRF, uploads, post visibility rules, study calendar maths, layout parts
- `student/`, `admin/` the pages; `actions/` small fetch() endpoints (favorite, theme, timer save)
- `assets/` CSS, JavaScript, logo; `uploads/` profile pictures and post images; `sql/` schema and seed data

## Run locally (XAMPP)
1. Copy the `studyhub` folder to `C:\xampp\htdocs\`. Start Apache and MySQL in the XAMPP Control Panel.
2. phpMyAdmin (`http://localhost/phpmyadmin`): create a database named `studyhub` (collation `utf8mb4_unicode_ci`), select it, Import `sql/schema.sql`, then `sql/seed.sql`.
   **Already imported an earlier version?** Do not re-import. Select `studyhub`, open the SQL tab and run `sql/update_v2.sql` once (active status, problem reports), then `sql/update_v3.sql` once (follow system), then `sql/update_v4.sql` once (StudyHub IDs).
3. Check `config/config.local.php` (defaults: user `root`, empty password, `base_url` `/studyhub`).
4. Open `http://localhost/studyhub/test-db.php`: expect connection OK, 18 of 18 tables, 12 subject tags, GD available.
5. Open `http://localhost/studyhub/setup-admin.php` and create the administrator. Then **delete `setup-admin.php` and `test-db.php`**.
6. Students: `http://localhost/studyhub/`. Administrator: `http://localhost/studyhub/admin/login.php`.

## What is new in v5
Every member now has a permanent **StudyHub ID** (like SH-7K3Q9X), shown on the profile with a Copy button and in People. Room members are added by ID. The intro under the login and sign-up forms is now a short, borderless text far below the form.

## What is new in v4
Follow system: a **People** page in the sidebar to search for people and follow them, Following and Followers lists, a Follow button on profiles, and Privacy Center switches to make the followers list and the following list Public or Private. Study timer now shows popups for start, pause, resume and discard.

## What is new in v3
Confirmation questions (delete, remove, discard, approve...) now appear as a popup inside StudyHub instead of the browser's "localhost says" box.

Popup messages (green for created/saved, red for deleted/errors) that close by themselves; automatic suspension on the 3rd warning in a calendar month; calendar export as a 1096 x 1096 PNG picture (the CSV and printable report were removed); support email in the Help and Support Center.

## What is new in v2
Show/hide password; Settings menu (change password, appearance, Privacy Center, Help and Support, Report a Problem); move a post between General and your rooms when editing; bio; new Home page with a daily motivational line; nicer image pickers; hover shadows; smooth light/dark transition; creator intro on login and register; Rules page with Agree and Exit buttons; admin Problem Reports page.

## Test checklist
**Accounts**
- Register with `abc` as email (rejected), `juan@yahoo.com` (rejected), `juan@gmail.com` (accepted). Leave the rules box unticked (rejected).
- Student ticks "college" and gets a course list; "Other" shows a text box; Teacher shows no course.
- Same email or nickname twice is rejected. Log in with the right and wrong password. Five wrong tries locks login for a minute.
- Profile: change nickname, then try again right away (blocked, shows the next date). Set real name and age Public/Private and check `student/user.php?id=...` from a second account.
- Upload a profile picture (try a 20 MB photo: the browser shrinks it), change it, remove it. Try renaming a `.txt` file to `.jpg` (rejected).

**Posts and discussion**
- Create a post with and without an image. Edit it, replace or remove the image. Delete it.
- Comment from a second account; edit and delete own comment; confirm you cannot edit someone else's.
- Search by title word and keyword; filter by subject. Favorite and unfavorite (no duplicates). Open posts and check Reading History (reopening does not add rows). Clear history.
- Report a post and a comment (the same report twice is refused).

**Rooms**
- Create a private room and add a second student by nickname. The second student sees it; a third student gets "not found" on its URL, and its posts never appear in Explore, search, Home, Favorites or the post image URL.
- Create a public room, join and leave it. Owner removes a member (that member loses access).

**Following**
- People: search a nickname, press Follow (popup appears), press again to unfollow. The other person gets a notification.
- Make your followers list Private in Privacy Center, then view your profile from a second account: it shows "Followers are private" and the list page says it is private. You can still see your own lists.
- A real name appears in search results only if its owner made it public.

**Study calendar**
- Start the timer, pause, resume, end and save (needs at least 1 minute). Reload mid-session: the timer keeps running.
- Add a manual session. Check day totals, shades, streaks (studying yesterday keeps the streak), week starting Monday, and the Week, Month and Year views with previous/next.
- Use "Export as picture" for Weekly, Monthly and Yearly. Each downloads a 1096 x 1096 PNG with your username in the bottom-right corner. Try it in light and dark mode.

**Moderation (admin)**
- Warning without a reason is refused. Issue 3 warnings in the same month: the third one **suspends the account automatically** and the student sees the suspension message. Use "Suspend account (severe violation)" for a serious case before 3 warnings.
- After the automatic suspension, log in as the student: you land on the status page (not the site). Submit an appeal (a second one is refused). Reject it: the student sees the decision. Approve another: the account works again.
- Report review: hide, delete, dismiss; reporter gets a notification. Check Moderation Logs.
- Dark and light theme: switch, change pages, log out and in: the choice stays. Collapse the sidebar and resize to phone width.

## Deploy to InfinityFree
1. Create a hosting account. In its control panel open **MySQL Databases** and create a database. Note the **host name** (like `sql123.infinityfree.com`), the full **database name** and **user** (they start with `if0_`), and the password.
2. Open phpMyAdmin from there, select the new database and import `sql/schema.sql` and `sql/seed.sql`. (If you want your local data, export your local database and import that instead.)
3. Edit `config/config.production.php` with those four values. Keep `base_url` as `''` if the site is in `htdocs` directly.
4. Upload everything inside `studyhub/` into the account's `htdocs` folder (File Manager or FTP). Make sure `uploads/avatars` and `uploads/private_posts` exist after uploading.
5. Visit `/test-db.php`, then `/setup-admin.php`, then delete both files.
6. Test the live site with the checklist above. Check especially image upload and the timer (they use fetch()).

## Known limits
- InfinityFree rejects files over 10 MB and POST bodies over about 30 MB, so photos are shrunk in the browser before upload (picking up to 50 MB is allowed). HEIC photos are not supported.
- Gmail addresses are checked for format only (not verified). There is no password recovery or email change.
- Rooms are discussion rooms (posts and comments), not live chat.
