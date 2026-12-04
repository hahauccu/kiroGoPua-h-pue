# Project-Level Rules

> Oracle Sticks 的專案層規則。合作規則的唯一來源是 `.kiro/steering/project-rules.md`，本檔只記錄 AI-DLC 專用的設定。

## Way of Working

- AI-DLC 方法論以手動方式執行，不安裝 `aidlc` CLI，見 `.kiro/steering/project-rules.md`「AI-DLC 流程」。
- 一個 intent 只處理一個機制。
- **Integration branch**: main
- 2026-12-04 起為加速模式（D-26，見 `.kiro/steering/project-rules.md`）：問題由 Kiro 依建議作答、核准預先授權、精簡路線。

## Walking Skeleton

<!-- 待 project-bootstrap intent 決定。 -->

## Testing Posture

- Pest，包含 property-based test。
- 涉及 RNG 或機率的規則必須有 property-based test。

## Guard Policy

- Mode: strict（每個階段都要使用者核准後才能進入下一階段）

## Deployment

<!-- 待 scope intent 決定部署平台。 -->

## Code Style

<!-- 待 project-bootstrap intent 決定（預計使用 Laravel Pint）。 -->
