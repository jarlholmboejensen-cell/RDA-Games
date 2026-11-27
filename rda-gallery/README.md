# RDA Gallery theme

A WordPress theme for t.rdagames.net based on the MAIN and PROJECT PAGE style frames.

## How content maps to the design
- **Projects** are the existing pages under `Projects → Year 20XX → <project>`. You don't need to migrate anything.
- **Thumbnail** (in the sphere and the grid) comes from the page's *Featured image*. If a page has none, the first image in the content is used. Set a featured image to choose the best thumbnail.
- **Category tabs** (GAMES, CHARACTER DESIGN, …) come from *Pages → Project types*. Tick the types in the sidebar of each project page. A tab appears only when it has at least one project.
- **FILTER** opens a year filter and a search over titles and student names.
- **"What is this page"** shows the About page's text (its cover banner is left out).
- **Project page**: text blocks go in the left column. Images, galleries and videos go on the right: the first one large, videos full width, and the rest in a two-column masonry. Clicking an image opens it in a lightbox.

## Install
Zip the `rda-gallery` folder, then go to Appearance → Themes → Add New → Upload, and activate it.

## Design source
The layout follows the Figma file "RDA hjemmeside" (frames MAIN and PROJECT PAGE, drawn 1512px wide).
In `style.css`, every Figma pixel value N is written as `calc(N * var(--px))`, so the page is exact at 1512px wide and scales to other widths.
When a frame changes in Figma, update the matching numbers. Each section of `style.css` notes which Figma values it uses.
