# Dogwood Child Theme

Child theme for Hello Elementor, used on every Dogwood Media Solutions website.

- The theme is **the same on every site**. Nothing site-specific lives in it.
- Each site's own PHP and CSS live in the **Dogwood Utility** plugin.
- This repository is where the theme is edited. Publishing a release here is what
  sends a new version to every site.

## How an update reaches a site

1. You change the theme on `main` and raise the `Version` line in `style.css`.
   Pushing to `main` never reaches a site.
2. You open a pull request from `main` into `production`. Someone other than you
   approves it and the PHP checks pass, then you merge it.
3. GitHub checks the PHP for syntax errors, builds `dogwood-child.zip`, and
   publishes it as a **pre-release**. No site can see a pre-release.
4. You install that zip on a staging site and test it.
5. You mark the release as the **latest release**.
6. Each site checks GitHub about twice a day, sees the higher version, verifies
   the download and installs it. No one logs in to any site.

The pull request approval and step 5 are what stand between a commit and every
client site. Both are there on purpose.

Sites set up with Deployer for Git get the theme from the `production` branch
instead, when step 5 runs the "Notify sites of release" workflow. Pick one way
per site: a site installed from the release zip updates itself, a site on
Deployer for Git does not (its copy has no real `Update URI`).

## One-time setup

You need a GitHub account or organization that Dogwood owns, with two-factor
authentication switched on.

**With GitHub Desktop (no typing):**

1. Unzip the download. You get a folder called `dogwood-child`.
2. In GitHub Desktop choose File > Add Local Repository and pick that folder.
3. Click Publish repository. Name it `dogwood-child`, choose your organization,
   and **untick "Keep this code private"** (see "Why the repository is public").
4. On github.com open the repository and click the Actions tab. A run called
   "Release theme" starts on its own and takes a minute or two.
5. When it turns green, open Releases. "Dogwood Child 5.0.0" is there, marked
   Pre-release, with `dogwood-child.zip` attached. That zip is the one to install.

**With Terminal instead:** create an empty public repository on github.com called
`dogwood-child` (no README), then:

```
cd ~/Downloads/dogwood-child
git remote add origin https://github.com/YOUR-ACCOUNT/dogwood-child.git
git push -u origin main
```

The folder already contains two commits: the 4.6.0 theme exactly as it was, then
5.0.0. On github.com, open Commits and click the 5.0.0 commit to see every line
that changed between them.

### Always install the zip from Releases

GitHub writes the repository's own address into the `Update URI` line of
`style.css` when it builds a release. That line is how a site knows where its
updates come from. A copy zipped by hand, or downloaded with the green Code
button, still has the placeholder and **will never update itself**.

## Before any client site gets it: prove the pipe works

Do this once, with only a staging site on 5.x.

1. Install `dogwood-child.zip` from the 5.0.0 pre-release on a staging site that
   runs the current WordPress and PHP, with `WP_DEBUG` on. Check:
   - the login screen shows the Dogwood tree and links to the site;
   - the Theme Builder item is in the admin menu, and disappears when Elementor
     Pro is deactivated;
   - the "back to WordPress editor" buttons are red when editing a page;
   - Appearance > Themes shows the 5.0.0 image and "Auto-updates enabled";
   - the debug log is clean.
2. On GitHub, edit the 5.0.0 release: untick "Set as a pre-release", tick "Set as
   the latest release", save.
3. Ship a harmless 5.0.1 (see below), mark it as latest, then open Dashboard >
   Updates on the staging site. The update should be offered within a minute and
   install cleanly. Now you know the whole route works.

## Shipping a new version

1. Make your changes on github.com (open a file, click the pencil) or in GitHub
   Desktop. Commit as often as you like. Nothing ships yet.
2. When you are ready, in one commit:
   - raise `Version` in `style.css` (5.0.0 to 5.0.1 for a fix, 5.1.0 for a new
     feature, 6.0.0 for a change that needs work on each site);
   - add an entry at the top of `changelog.txt` that starts with the new number
     in square brackets, like `[5.0.1] - (01/15/2027)`. The build stops without it.
3. Wait for the Actions run to turn green, test the zip from the new pre-release,
   then mark it as the latest release.

The version number only needs changing in `style.css`. Everything else reads it
from there.

To send releases straight to every site without the approval step, change
`REQUIRE_APPROVAL: "true"` to `"false"` near the top of
`.github/workflows/release.yml`.

## Undoing a bad release

WordPress never installs a lower version, so a release cannot be pulled back from
sites that already took it.

1. Stop the spread: edit the bad release on GitHub and tick "Set as a pre-release"
   again. Sites that have not updated yet will stay where they are.
2. Fix it, or put the old code back, and ship it as a **higher** version.

## Moving existing sites to 5.0.0

Sites on 4.6.0 or earlier have no updater, so the first install is by hand, or
pushed from ManageWP. After that they look after themselves.

**Before installing 5.0.0 on a site, move its custom code out of the theme.**
Installing replaces `functions.php` and `style.css`. Anything a developer added
below "ADD YOUR CUSTOM CODES BELOW THIS LINE", and any CSS added to `style.css`,
would be lost. The Dogwood Utility plugin's README has the steps, in the order
that avoids an error.

Also check the theme's folder name on the site (Appearance > Themes > Theme
Details shows it in the address bar). If it is not `dogwood-child`, uploading the
zip installs a second theme beside the old one instead of replacing it. Activate
the new one and delete the old. Later updates keep whatever folder the theme is in.

## Switches for a single site

| To do this | Add this |
|---|---|
| Keep one site on manual updates | `define( 'DOGWOOD_CHILD_AUTO_UPDATE', false );` in that site's `wp-config.php` |
| Turn off the Dogwood login branding (for example when LoginPress runs the login screen) | `add_filter( 'dogwood_child_login_branding', '__return_false' );` in that site's Dogwood Utility plugin |

## Where a site will not update itself

The update still shows under Dashboard > Updates on most of these, and the zip
can always be uploaded by hand.

- WordPress older than 6.1.
- The Dogwood theme is installed but is not the active theme.
- `DISALLOW_FILE_MODS` or `AUTOMATIC_UPDATER_DISABLED` is set in `wp-config.php`.
- The host keeps code read-only (Pantheon's live environment, for example).
- WordPress scheduled tasks (WP-Cron) are not running.
- The host blocks outgoing requests to github.com.

One cosmetic quirk: the "View version details" link WordPress shows beside the
update may open a blank pop-up, because GitHub does not allow its pages inside one.

## Security: this repository is the key to every site

Anyone who can publish a release here can run code on every Dogwood website.

- Two-factor authentication for everyone with access. Give write access to as few
  people as possible.
- `production` is locked by a ruleset (Settings > Rules > Rulesets): changes need
  an approved pull request and passing PHP checks, with no force pushes or
  deletion. Release tags (`v*`) are locked by a tag ruleset so they cannot be
  moved or deleted.
- The site list (`WP_UPDATE_URLS`) lives only in the `production` environment's
  secrets (Settings > Environments > production), never in the repository's
  general Actions secrets.
- **Do not rename or delete the account or the repository.** Sites trust the
  address written into their `style.css`. If the name is ever given up, someone
  else can register it and those sites would trust them. If it must move, first
  ship a release from the old address that carries the new one.
- Never commit passwords, keys or tokens.

### Why the repository is public

Sites download the release zip without logging in to GitHub, which only works for
a public repository. The theme holds nothing secret. A private repository would
need an access token stored on every site; 5.0.0 does not support that.

## What is in here

| File | What it is |
|---|---|
| `style.css` | Theme header (name, version, requirements) and styles shared by every site |
| `functions.php` | Everything the theme does, in the order it always has |
| `inc/updater.php` | Updates from GitHub. Explained step by step at the top of the file |
| `assets/css/login.css` | Login logo |
| `assets/css/editor-button.css` | Red "back to WordPress editor" buttons |
| `assets/images/` | The Dogwood tree used on the login screen |
| `screenshot.png` | The image shown under Appearance > Themes |
| `changelog.txt` | History. Stays in the repository, is not installed on sites |
| `.github/workflows/release.yml` | The checks and the release build |
| `.github/scripts/build-release.sh` | Builds the zip and `update.json` |

Requires WordPress 6.1 or later and PHP 7.4 or later, with Hello Elementor as the
parent theme.
