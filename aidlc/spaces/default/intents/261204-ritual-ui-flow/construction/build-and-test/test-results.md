# Test Results：ritual-ui-flow

依 D-28（使用者：「先不管測試了快點做完上線 最後１小時」），本 spec 沒有新增自動測試。既有的 Scene、I18n、Bootstrap 測試 89 個仍全部通過；`npm run build` 通過。

## 畫面確認（puppeteer + headless Chrome，`npm run build` 後 `php artisan serve`）

腳本像使用者一樣點按鈕，全程使用伺服器回傳的結果：

| 步驟 | 結果 |
|---|---|
| 首頁 | 標題、說明、「Begin」、語言切換 |
| 默想 | 提示文字與 60 秒倒數，按「I’m ready」 |
| 搖籤 | 伺服器抽出第四十一首，動畫播放後顯示籤號 |
| 擲筊 | 伺服器回傳聖筊，筊杯一平一凸落定，顯示「The gods say OK.」與「Get your poem slip」，右上角「Draw 1 of 3」 |
| 籤詩 | 籤詩櫃打開第四十一首；右側面板顯示「Stick No. 41 · 第四十一首 · 庚申」、Moderate Fortune 中吉、Favorable 吉、4 句原詩、「Show English translation」 |
| 分享 | 輸入 Mei，取得 `/r/{ULID}` 連結 |

console 沒有錯誤。笑筊、陰筊、立筊、用完 3 次的畫面這次沒有實際走到（伺服器第一擲就是聖筊）；這些分支的按鈕只依伺服器狀態（`phase`、`can_draw`）顯示。
