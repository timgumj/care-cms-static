# Backend colour rules

Care administration uses white, black, neutral gray and one lime: `#E2F755`.

- White surfaces; black main text; neutral gray supporting text and borders.
- Lime for primary actions and enabled controls. Do not introduce pale green surfaces or alternative lime hover colours.
- Active settings tabs use bold black text on white, without an active underline or coloured strip.
- Checked controls use lime with black marks; unchecked controls use white/gray with a black or gray border.
- Code editors use black and neutral gray with white text.

These rules apply to administration and editing controls. Website previews, media images, theme colour swatches and client-selected website colours retain their actual colours.

Run `node tests/backend-palette.cjs` to check the shared administration styles. New backend components should use the `--care-ui-*` tokens defined in `admin-theme.css`.
