# Deploying the theme

The GitHub Actions workflow in [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml) copies the `rda-gallery` theme folder to the server:

| Push to   | Goes to                   | GitHub environment |
|-----------|---------------------------|--------------------|
| `staging` | t.rdagames.net (the test copy) | `staging`          |
| `main`    | rdagames.net (the live site)  | `production`       |

The workflow only copies theme files. Pages, images and settings live in WordPress's database and are never touched.
Before anything is copied, it checks every PHP file for syntax errors. A broken file stops the deploy.

Until an environment's secrets are added, a deploy step is skipped with a notice instead of failing.

## One-time setup

### 1. Create the GitHub repository
Create an empty, private repository on GitHub (no README). Then, in this folder:

```bash
git remote add origin git@github.com:<your-org>/<repo>.git
```

```bash
git push -u origin main staging
```

### 2. Staging site
t.rdagames.net is already a copy of the live site rdagames.net, so it serves as staging. Both are on the same Infomaniak hosting.
Make sure t.rdagames.net has "Discourage search engines" ticked under Settings → Reading, so it doesn't compete with the live site in Google.

### 3. Get the server's SSH/SFTP details
These details are **not in WordPress**. They belong to the hosting account at Infomaniak, so whoever manages rdagames.net's hosting has to provide them (for example RDA's IT, or whoever made the t.rdagames.net copy).
In the Infomaniak Manager (manager.infomaniak.com), they're under the web hosting product, in the FTP / SSH section:
- **Host**, e.g. `xxxx.ftp.infomaniak.com`
- **User** (an FTP/SSH account; create one limited to this site if you can)
- **Path** to the theme folder: the site's root folder followed by `/wp-content/themes/rda-gallery/`. The workflow refuses any path that doesn't end in that, because it deletes files in the target folder that aren't in the theme.

If your plan includes SSH, use the **SSH key method** (step 4a). Otherwise use **SFTP with a password** (step 4b).

### 4a. SSH key method (recommended)
1. On your own computer, make a key used only for deploys:
   ```bash
   ssh-keygen -t ed25519 -f ~/.ssh/rda_deploy -C "github-deploy-rda" -N ""
   ```
2. Add the **public** key (`~/.ssh/rda_deploy.pub`) to the SSH user in the Infomaniak Manager, or to `~/.ssh/authorized_keys` on the server.
3. Get the server's host fingerprint (replace HOST):
   ```bash
   ssh-keyscan -t ed25519,rsa HOST
   ```
   Check it against the fingerprint the Infomaniak Manager or support shows, so you know it really is your server.

### 4b. SFTP password method (only if there's no SSH)
Use the FTP/SSH account's password, and get the host fingerprint with `ssh-keyscan` as in 4a, step 3.

### 5. Add the secrets in GitHub
On GitHub, open the repository's Settings → Environments. Create `staging` and `production`, and add these to each with that site's values:

| Name | Type | Value |
|------|------|-------|
| `DEPLOY_HOST` | Secret | the SSH/SFTP host |
| `DEPLOY_USER` | Secret | the SSH/SFTP user |
| `DEPLOY_PATH` | Secret | full path ending in `/wp-content/themes/rda-gallery/` |
| `DEPLOY_KNOWN_HOSTS` | Secret | the full output of `ssh-keyscan` |
| `DEPLOY_SSH_KEY` | Secret | contents of the **private** key `~/.ssh/rda_deploy` (method 4a) |
| `DEPLOY_PASSWORD` | Secret | the account password (method 4b only) |
| `DEPLOY_METHOD` | Variable | `ssh` (default) or `sftp` |
| `DEPLOY_PORT` | Variable | only if it isn't `22` |

For `production`, consider turning on **Required reviewers** in the environment settings. Then a deploy to the live site waits for someone to click Approve.

Once the private key is stored in GitHub, delete it from your computer if you don't need it elsewhere.

### 6. First deploy and activation
1. Push to `staging`. When the workflow finishes, the theme is in t.rdagames.net's theme folder.
2. On t.rdagames.net, go to Appearance → Themes and activate **RDA Gallery**. This is needed only once.
3. Set project types (Pages → Project types) and featured images, and check everything against Figma.
4. Merge `staging` into `main` and push. Then activate the theme on the live site.

## Day to day
- Design changes start in Figma. Claude updates the theme on the `staging` branch and pushes, and you review the staging site.
- When it looks right, merge to `main` to publish.
- To undo a release, revert the commit on `main` and push. The previous version is deployed again.
- You can also re-run a deploy by hand from the Actions tab ("Run workflow").
