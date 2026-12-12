# Yapyard

**A discussion forum where every topic starts with a photo, and comments can be pinned to the exact spot on it.**

Built with Laravel 10, plain JavaScript and Sass. 72 automated tests cover the features, the permissions and the uploads.

![Pinning a comment to a spot on a photo](docs/spots.webp)

Saying "the thing on the left, behind the sign" gets old quickly. In Yapyard you tap the photo, write your comment, and it gets a numbered marker that links the two. It works with the keyboard as well: arrow keys move the spot, Enter sets it.

## A look around

| Home page | Discussions |
| --- | --- |
| ![Home page with the photo of the week](docs/home.webp) | ![Discussions sorted by likes](docs/list.webp) |

| A discussion | Approvals for admins |
| --- | --- |
| ![A discussion with pinned comments and a best answer](docs/discussion.webp) | ![Queue of discussions waiting for approval](docs/admin.webp) |

![The home page, a discussion and its comments on a phone](docs/phone.webp)

## Features

**Visitors** can search titles, descriptions and comments, filter by category, and sort by newest, recently active, most liked or not yet answered. The most liked discussion of the last seven days becomes the photo of the week.

**Members** can start discussions, pin comments, reply in threads, like, save, report and pick the best answer. They get notifications for comments, replies, approvals and best answers, and have a profile they can edit or delete.

**Admins** approve discussions or reject them with a reason, so the author can fix and resend them. They also handle reports, lock or highlight discussions, suspend members and manage categories.

## Under the hood

A few decisions that are easy to miss from the outside:

- **Permissions live in policies, not in the views.** Every rule is checked on the server. One test walks through every admin route and confirms that guests and members are turned away. An unapproved discussion answers with 404, so outsiders can't tell that it exists. See [`app/Policies`](app/Policies).
- **Uploads are judged by their contents.** A script renamed to `photo.jpg` is refused, and stored names are random. See [`app/Support/Photos.php`](app/Support/Photos.php).
- **Photos are prepared in the browser.** They are scaled down before they are sent, so phone photos fit the server's upload limit. Drawing them again also drops hidden data such as GPS coordinates. See [`resources/js/resize.js`](resources/js/resize.js).
- **Spots are stored in percent**, so they stay on the right detail at every screen size. Replacing a photo removes its spots but keeps the comments. See [`resources/js/spots.js`](resources/js/spots.js).
- **Deleting an account really deletes it**, without breaking conversations. If others replied to a comment, an empty placeholder stays until the last reply is gone. See `erase()` in [`app/Models/User.php`](app/Models/User.php).
- **Moderation scales with trust.** After five approved discussions a member publishes directly, so the approval queue holds newcomers only.
- **Pages stay light.** With the demo content, a page needs 7 to 10 database queries, and the number doesn't grow with the length of the list. The CSS is written for this project, without a framework.
- **It works without JavaScript**, apart from extras such as placing spots and the live preview. Likes, replies and forms are normal HTML forms that JavaScript only makes smoother.

## Run it

You need PHP 8.1 to 8.3, Composer and Node 18 or newer. SQLite is the default, so there is no database server to set up.

```bash
git clone https://github.com/borchekojikj/Forum-webpage-laravel-auth.git yapyard
cd yapyard
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder
php artisan serve
```

Open http://localhost:8000 and log in as `ana@demo.example` with the password `password`. To see the admin pages, make one of the demo members an admin:

```bash
php artisan forum:make-admin ivo@demo.example
```

`php artisan forum:remove-demo` removes the demo members and everything they posted. They are never added when `APP_ENV=production`.

Run the tests with:

```bash
php artisan test
```

They use a database in memory and a temporary photo folder, so they never touch your data.

<details>
<summary>Before putting it online</summary>

- Set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL` in `.env`, and serve the site over HTTPS.
- Set up email (`MAIL_*`). Until then, password resets are only written to `storage/logs/laravel.log`.
- MySQL settings are in `.env.example`. So far the project has been run and tested on SQLite.
- Back up the database and `public/storage/images/products`, where uploaded photos are kept.
- The fonts load from Fontshare. Check that its license fits your use.

</details>

## Where to find things

| Folder | What is in it |
| --- | --- |
| [`app/Http/Controllers`](app/Http/Controllers) | One controller per area, admin pages in `Admin` |
| [`app/Policies`](app/Policies) | Who may do what |
| [`app/Models`](app/Models) | Data and its rules, shared behavior in `Concerns` |
| [`resources/views`](resources/views) | Blade templates |
| [`resources/js`](resources/js), [`resources/sass`](resources/sass) | Browser code and styles |
| [`tests/Feature`](tests/Feature) | The tests, grouped by area |

The demo photos are public domain. Their sources are listed in [`database/demo/CREDITS.md`](database/demo/CREDITS.md).
