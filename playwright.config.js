import { defineConfig } from "@playwright/test";

// 画面の操作のテスト。サーバーは先に起動しておく
export default defineConfig({
    testDir: "./e2e",
    workers: 1, // 同じデータベースを使うため、順番に動かす
    retries: 0,
    timeout: 20_000,
    forbidOnly: !!process.env.CI,
    reporter: "list",
    use: {
        baseURL: process.env.E2E_BASE_URL || "http://127.0.0.1:8000",
        channel: process.env.E2E_CHANNEL, // 手元のChromeを使うときは chrome
        locale: "ja-JP",
        screenshot: "only-on-failure",
    },
});
