# Local preview

Runs the theme in WordPress Playground, with a copy of the live site's pages. You don't need PHP or MySQL installed, only Node.js.

```bash
cd dev
python3 build_seed.py   # first time, or to refresh: copies the live pages into seed-pages.json
npx @wp-playground/cli@3.1.65 server --port=9400 --blueprint=blueprint.json \
  --mount="../rda-gallery:/wordpress/wp-content/themes/rda-gallery" \
  --mount=".:/dev-seed"
```

Then open http://127.0.0.1:9400. You're logged in as admin automatically. The data resets on every run.

`seed-pages.json` is not committed, because it can be regenerated from the live site's public REST API.
The "project types" in the preview are guessed from keywords. On the real site, editors set them under Pages → Project types.
