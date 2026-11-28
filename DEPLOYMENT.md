# Deploy Family Fun to Cloudflare Pages

This guide puts the Family Fun games online using the files in
[yomiade1/familyfun](https://github.com/yomiade1/familyfun).
You can do the first deployment in your browser. You do not need to install
anything on your computer or rent a server.

> This guide publishes the **games only**, as a plain website with no sign-in.
> The full Family Fun platform (a Laravel application) runs on a server with
> Docker instead; see [docs/INSTALL.md](docs/INSTALL.md). Both can run side by
> side until the platform is ready.

Cloudflare runs the small build script included in this repository. The script
makes a `dist` folder containing only the website files. In the repository the
games now live in `public/classic/` and the home page in `docs/prototype/`; the
script puts them back together in the same flat layout the website has always
had, so every address stays the same. Cloudflare publishes
that folder; the guide, other Markdown files, and development scripts stay out
of the published website.

## Before you start

Have these ready:

- A Cloudflare account. Sign in at [the Cloudflare dashboard](https://dash.cloudflare.com/).
- A GitHub account with permission to connect `yomiade1/familyfun` to Cloudflare.
- A project name. Cloudflare will show the available website address during setup.

A domain you own is optional. You can start with the address Cloudflare provides.
The games need no database, API keys, passwords, or environment variables.

## 1. Connect the repository

1. In Cloudflare, open **Workers & Pages**.
2. Choose **Create application**, then select **Pages**.
3. Choose **Import an existing Git repository**. If the wording differs, look for
   the option to connect a Git repository under Pages.
4. Connect GitHub when prompted. Grant Cloudflare access to this repository.
5. Select **yomiade1/familyfun** and continue to setup.

These steps follow [Cloudflare's static HTML setup guide](https://developers.cloudflare.com/pages/framework-guides/deploy-anything/).

## 2. Enter the build settings

Use these values exactly:

| Setting | What to enter |
| --- | --- |
| Project name | A name you choose, such as `familyfun`, if available |
| Production branch | `main` |
| Framework preset | `None` |
| Build command | `node scripts/build.mjs` |
| Build output directory | `dist` |
| Root directory | Leave blank to use the repository's top folder |
| Environment variables | Leave empty, or add `SKIP_DEPENDENCY_INSTALL` = `1` (see below) |

The repository now has a `package.json` (for the platform's browser tests).
Cloudflare may install those test packages before building; that is harmless
but slower. Adding the variable `SKIP_DEPENDENCY_INSTALL` with the value `1`
skips it. The build script itself needs only Node.js.

The build command prepares the website files. The output directory tells
Cloudflare which folder to publish. Use `dist`, rather than `.` or the whole
repository, so documentation and development files are left out.

Choose **Save and Deploy** or the equivalent deployment button. Wait for the
build to finish. Open the website link shown by Cloudflare, which will look like
`https://your-project-name.pages.dev`. Use the actual link Cloudflare gives you;
`your-project-name` is a placeholder.

## 3. Check the live website

Before sharing the link, do these checks on a computer and a phone if available:

- Open the home page and each age-group page. Check that game links work.
- Start a game, enter player names, and play a round.
- Try Story Chain and Who Am I. Where a game saves progress, reload it and check
  that the progress is still there in the same browser.
- In a game that offers printing, open print preview and check the layout.
- In a game with keepsake files, export one and try importing it again.
- Open a made-up address, such as `/missing/nested/page`, after your website's
  domain. It should show **Page not found**, with a link back home.
- Check that text and buttons look normal. Fonts are included in the website;
  visitors do not need a connection to Google Fonts.

Cloudflare may remove `.html` from page addresses. For example,
`/story-chain.html` can become `/story-chain`; that is expected.
See [Cloudflare's page-serving behavior](https://developers.cloudflare.com/pages/configuration/serving-pages/).

Saved progress belongs to the browser and website address where it was created.
It will not automatically move from a local file, another browser, a preview
address, or the `pages.dev` address to a custom domain. Keep any available
keepsake exports before switching addresses. Hosting does not add shared online
sessions or cloud saves.

## 4. Add your own domain, if wanted

You can keep the supplied `pages.dev` address, or add a domain you own:

1. Open the Pages project and select **Custom domains**.
2. Choose **Set up a domain**, enter the address, and follow the prompts.
3. For a root domain such as `example.com`, Cloudflare requires the domain's DNS
   to be managed in the same Cloudflare account. Follow its nameserver steps.
4. For a subdomain such as `games.example.com`, DNS can remain with another
   provider. Follow Cloudflare's instructions for adding a CNAME record pointing
   to your project's `pages.dev` address.
5. Wait until Cloudflare reports the domain as active, then open its HTTPS address
   and repeat the live checks above.

Register the domain in the Pages project before adding a DNS record yourself.
For details, see [Cloudflare's custom domain instructions](https://developers.cloudflare.com/pages/configuration/custom-domains/).

## Publish future changes

With automatic deployments enabled, pushing a commit to `main` starts a new
production deployment. A commit is a saved set of changes; pushing sends it to
GitHub. A local commit alone does not update the website.

Check the project's **Deployments** list after each push. Confirm the deployment
succeeded and matches the intended GitHub commit, then check the live site.

To review a change before publishing it, use a separate branch and a pull
request. With preview builds enabled, Cloudflare provides a preview link for
checking the change before it is merged into `main`. Preview addresses have
their own browser saves.

See [Cloudflare's Git integration guide](https://developers.cloudflare.com/pages/configuration/git-integration/).

## If something goes wrong

| Problem | What to check |
| --- | --- |
| GitHub repository is missing during setup | Check that the connected GitHub account can access it and that Cloudflare's GitHub integration has access to `familyfun`. |
| Build fails | Open the failed deployment's build log. Check the first error and confirm the command is `node scripts/build.mjs`, the root directory is blank, and `scripts/build.mjs`, `public/classic/` and `docs/prototype/` exist in the selected branch. |
| Home page is missing | Confirm the output directory is `dist`. The build must finish and produce `dist/index.html`. |
| A game looks unstyled or its font is missing | Confirm the latest deployment succeeded. It must include `family.css`, `family.js`, and `assets/fonts/` (copied from `public/classic/`). Try a hard refresh. |
| A new change does not appear | Check that it was pushed to `main`, automatic production deployments are enabled, and the latest deployment succeeded. |
| Saved progress seems missing | Use the same browser and website address as before. Private browsing, cleared browser data, and different domains can affect saves. |
| Custom domain does not work | Check its status in the Pages project's Custom domains screen, then check the DNS instructions there. |

### Restore a working version

If an update causes a problem:

1. Open the Pages project's **Deployments** list.
2. Find an earlier successful production deployment that worked.
3. Open its three-dot menu and choose **Rollback to this deployment**.
4. Confirm, then check the live website.

Preview deployments cannot be used as rollback targets. A rollback changes the
live website, but does not undo the source changes on GitHub. Fix or revert the
problem there before the next production deployment.

See [Cloudflare's rollback instructions](https://developers.cloudflare.com/pages/configuration/rollbacks/).

## Optional: preview on your computer

This is useful when editing the site; it is not required for the browser-based
setup above. Install Node.js and, for the preview command below, Python.
Open a terminal in the repository folder and run:

```sh
node scripts/build.mjs
python -m http.server 8080 --directory dist
```

Open [the local preview](http://localhost:8080). Press Ctrl+C in the terminal to
stop the server. Do not commit the generated `dist` folder; Cloudflare rebuilds
it from the source files.

This simple local server does not apply Cloudflare's security headers, clean
page addresses, or custom not-found handling. Check those on the hosted website.
