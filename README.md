# Oracle Sticks — 決策籤筒

**A temple ritual, stitched to a decision tool.** (Kiroween 2026 — Frankenstein category)

For generations, our people in Taiwan have thrown *Pua-h-pue* （擲筊， moon blocks) to ask the gods a question: draw a fortune stick from the tube, then throw two moon blocks to confirm the stick is really yours. One flat, one round — the gods say yes. Both flat — the gods are laughing; ask again. Only after a divine yes may you open the poem.

Oracle Sticks rebuilds that ritual as a decision tool for the questions you keep re-asking at 2 a.m. The temple never commits on the first draw — it validates. So does this app.

**Live demo:** https://kiro2026.dindin168.com （3D prototype at `/demo/`)

## How it works

- **60 sticks = an array.** Shaking the tube is `random.choice` — server-side, CSPRNG-backed, never client-side.
- **The stick number is a key** into a 60-poem map （六十甲子籤， the traditional sixty Jiazi fortune poems used in Taiwan's Mazu temples).
- **Moon blocks are a validation loop:** propose → verify → commit. A poem is only revealed after a 聖筊 (one flat, one round).
- **Retry with limits:** 笑筊 (both flat) rethrows, 陰筊 (both round) redraws, 立筊 (standing block) doesn't count — maximum 3 draws, then the temple stops answering.
- **AI at build time, never at runtime:** poem interpretations and English translations are generated during development and reviewed into static data, so the app runs free, forever.

## Built with Kiro

This project was built spec-first in Kiro: every mechanic started as a spec (requirements → design → tasks, in EARS format) before code. Temple rules live in Kiro steering (`.kiro/steering/`) — no poem without confirmation, three draws and the gods go silent. Kiro hooks guard the poem catalog and run the translation pipeline. Laravel Boost runs as an MCP server so the agent reads real Laravel docs instead of guessing. Pest + Larastan guard every commit in CI, including property-based tests on the RNG and ritual invariants.

Specs live in [`.kiro/specs/`](.kiro/specs/): rng-engine, moon-block-throw, stick-draw, poem-catalog, poem-content, ritual-session, ritual-http, fortune-reveal, scene-foundation, and more.

## Poem sources

The 60 poem texts are the traditional public-domain 六十甲子籤 (sixty Jiazi fortune poems), following the widely used Taiwan temple version as compiled by 台灣好廟網 (temples.tw/stick/fs60), cross-checked against two independent transcriptions. Each poem record carries its source. Fortune grades follow named reference gradings (no unified standard exists across temples; see the poem data for attribution). Interpretations and English translations are this project's own.

## Tech

Laravel 12 · Livewire · three.js ritual stage · SQLite · Pest · Larastan · GitHub Actions CI

## License

MIT — see [LICENSE](LICENSE).
