import { expect, test } from "@playwright/test";

const PNG = Buffer.from(
    "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==",
    "base64",
);

async function login(page, name) {
    await page.goto("/login");
    await page.locator("input[type=email]").fill(`${name}@example.com`);
    await page.locator("input[type=password]").fill("password");
    await page.getByRole("button", { name: "ログイン", exact: true }).click();
    await expect(page).toHaveURL(/\/portfolios$/);
}

test("検索したあとにページを移っても、絞り込みと件数が変わらない", async ({ page }) => {
    await page.goto("/portfolios");
    await expect(page.getByText("見本の作品10", { exact: true })).toBeVisible(); // 新しい順に並ぶ
    await expect(page.getByText("検索結果")).toHaveCount(0); // 検索するまでは出さない

    await page.locator("select").selectOption("PHP");
    await page.getByRole("button", { name: "検索", exact: true }).click();
    await expect(page.getByText("検索結果：11件")).toBeVisible();

    await page.getByRole("button", { name: "次へ" }).click();
    await expect(page.getByText("2 / 2")).toBeVisible();
    await expect(page.getByText("検索結果：11件")).toBeVisible();
    await expect(page.locator("span", { hasText: /^Ruby$/ })).toHaveCount(0);

    await page.reload();
    await expect(page.getByText("検索結果：11件")).toBeVisible();
    await expect(page.locator("select")).toHaveValue("PHP");
    await page.getByRole("button", { name: "前へ" }).click();
    await expect(page.getByText("1 / 2")).toBeVisible();
    await expect(page.getByText("検索結果：11件")).toBeVisible();
});

test("条件を入れずに検索しても、ページを移ったあとに件数が消えない", async ({ page }) => {
    await page.goto("/portfolios");
    await page.getByRole("button", { name: "検索", exact: true }).click();
    await expect(page.getByText("検索結果：13件")).toBeVisible();
    await page.getByRole("button", { name: "次へ" }).click();
    await expect(page.getByText("2 / 2")).toBeVisible();
    await expect(page.getByText("検索結果：13件")).toBeVisible();
});

test("ユーザー名の候補を選んで検索できる", async ({ page }) => {
    await page.goto("/portfolios");
    const input = page.getByPlaceholder("例: Tanaka");
    await input.pressSequentially("見本作");
    await page.getByRole("listitem").filter({ hasText: "見本作者" }).click();
    await expect(input).toHaveValue("見本作者");

    await page.getByRole("button", { name: "検索", exact: true }).click();
    await expect(page).toHaveURL(/user_name=/);
    await expect(page.getByText("検索結果：13件")).toBeVisible();
});

test("Enterキーで検索でき、クリアを押すと元の一覧に戻る", async ({ page }) => {
    await page.goto("/portfolios");
    const clear = page.getByRole("button", { name: "クリア", exact: true });
    await page.getByLabel("タグで検索").selectOption("Ruby");
    await expect(clear).toBeDisabled(); // 検索結果が出るまでは押せない
    const input = page.getByLabel("ユーザー名で検索");
    await input.pressSequentially("見本作");
    await expect(page.getByRole("listitem").filter({ hasText: "見本作者" })).toBeVisible();
    await input.press("Enter");
    await expect(page.getByText("検索結果：2件")).toBeVisible();
    await expect(page.getByRole("listitem").filter({ hasText: "見本作者" })).toHaveCount(0); // 候補は閉じる

    await clear.click();
    await expect(page).toHaveURL(/\/portfolios$/);
    await expect(page.getByText("検索結果")).toHaveCount(0);
    await expect(clear).toBeDisabled();
    await expect(page.getByLabel("タグで検索")).toHaveValue("");
    await expect(input).toHaveValue("");
    await expect(page.getByText("1 / 2")).toBeVisible();
});

test("一覧のカードに評価と件数が出て、画像がなくても押すと詳細が開く", async ({ page }) => {
    await page.goto("/portfolios?page=2"); // 評価のある作品2は、2ページ目に出る
    await expect(page.getByText(/★.*\d\.\d \/ 5（1件）/).first()).toBeVisible();

    await page.getByRole("link", { name: "画像はありません" }).first().click();
    await expect(page).toHaveURL(/\/portfolio\/\d+$/);
});

test("開けないサイトではお詫びの画面が出て、公開終了の印を付けるとリンクが消える", async ({ page }) => {
    await login(page, "owner");
    await page.goto("/portfolio/12/visit");
    await expect(page.getByRole("heading", { name: "このサービスを開けませんでした" })).toBeVisible();

    await page.getByRole("link", { name: "編集画面" }).click();
    await page.getByLabel("このサービスの公開は終了しました").check();
    await page.getByRole("button", { name: "更新", exact: true }).click();
    await expect(page.getByText("ポートフォリオを更新しました")).toBeVisible();

    await page.goto("/portfolio/12");
    await expect(page.getByText("公開は終了しました")).toBeVisible();
    await expect(page.locator('a[href$="/visit"]')).toHaveCount(0);

    await page.goto("/portfolio/12/visit");
    await expect(page.getByRole("heading", { name: "このサービスは公開を終了しました" })).toBeVisible();
});

test("アクセス分析で合計の人数を見られ、作品の詳細に戻れる", async ({ page }) => {
    await login(page, "owner");
    await page.goto("/portfolio/2/accesses");
    await expect(page.getByText("これまでにサイトを開いた人")).toContainText("1人");
    await expect(page.getByRole("img", { name: /^日ごとの人数/ })).toBeVisible();
    await expect(page.getByText("使っている技術のタグを登録した人は、まだ開いていません")).toBeVisible();
    await page.getByRole("link", { name: "作品の詳細に戻る" }).click();
    await expect(page).toHaveURL(/\/portfolio\/2$/);

    await page.goto("/portfolio/3/accesses");
    await expect(page.getByText("まだ、だれもサイトを開いていません")).toBeVisible();
});

test("ランキングにレビューの件数が出る", async ({ page }) => {
    await page.goto("/review/rankings/technical");
    await expect(page.getByText("見本の作品2")).toBeVisible();
    await expect(page.getByText("1 件のレビュー")).toBeVisible();
});

test("レビューを書いて、作者が確認済みにできる", async ({ page, browser }) => {
    await login(page, "reviewer");
    await page.goto("/portfolio/1");
    await expect(page.getByRole("link", { name: "アクセス分析を見る" })).toHaveCount(0); // アクセス分析は作者だけ

    // 長すぎるコメントは、理由が出る
    await page.getByLabel("コメント").fill("あ".repeat(1001));
    await expect(page.getByRole("button", { name: "レビューを投稿", exact: true })).toBeDisabled(); // 点数を選ぶまで押せない
    await page.getByLabel("技術力").selectOption("5");
    await page.getByRole("button", { name: "レビューを投稿", exact: true }).click();
    await expect(page.getByText("1000 文字以下で入力してください")).toBeVisible();

    await page.locator("form textarea").fill("使いやすいです");
    await page.getByRole("button", { name: "レビューを投稿", exact: true }).click();
    await expect(page.getByText("レビュー済みです")).toBeVisible();
    await expect(page.getByText("評価: 5.0 / 5")).toBeVisible();

    const ownerPage = await (await browser.newContext()).newPage();
    await login(ownerPage, "owner");
    await ownerPage.goto("/portfolio/1");
    await expect(ownerPage.getByText("自分の作品にはレビューできません")).toBeVisible();
    const saved = ownerPage.waitForResponse((r) => r.url().endsWith("/check"));
    await ownerPage.getByLabel("確認済みにする").click();
    expect((await saved).ok()).toBe(true);
    await expect(ownerPage.getByLabel("確認済みにする")).toBeChecked();

    await page.reload();
    await expect(page.getByText("作成者が確認済み")).toBeVisible();
});

test("詳細画面で、改行を残した説明・サイトへの入口・Xの共有・アクセス分析を使える", async ({ page }) => {
    await login(page, "owner");
    await page.goto("/portfolios/11/edit");
    await page.getByLabel("作品説明").fill(`1行目\n2行目${"長い説明です。".repeat(60)}`);
    await page.getByRole("button", { name: "更新", exact: true }).click();
    await page.waitForURL("**/portfolios");

    await page.goto("/portfolio/11");
    expect(await page.getByText("1行目").innerText()).toMatch(/1行目\s*\n2行目/);
    await expect(page.getByText("まだ、レビューがありません")).toBeVisible();
    await expect(page.getByRole("link", { name: "サイトを見る →" })).toHaveAttribute("href", "/portfolio/11/visit");

    // Xの投稿は、日本語で約140文字までに収める
    const share = new URL(await page.getByRole("link", { name: "Xでシェア" }).getAttribute("href"));
    const text = share.searchParams.get("text");
    expect(share.host).toBe("x.com");
    expect(text).toContain("見本の作品11\n\n1行目\n2行目");
    expect(text).toContain("…\n作成者: 見本作者");
    expect(text.length).toBeLessThan(140);

    await expect(page.getByRole("link", { name: "作品を編集" })).toHaveAttribute("href", "/portfolios/11/edit");
    await page.getByRole("link", { name: "アクセス分析を見る" }).click();
    await expect(page).toHaveURL(/\/portfolio\/11\/accesses$/);
});

test("ログインしていなくてもレビューを読め、サイトを見るときはログインを案内する", async ({ page }) => {
    await page.goto("/portfolio/2");
    await expect(page.getByRole("img", { name: /^レビューの平均点。/ })).toBeVisible();
    await expect(page.getByText("投稿者: 見本評価者")).toBeVisible();
    await expect(page.getByRole("button", { name: "レビューを投稿" })).toHaveCount(0);
    await expect(page.getByRole("heading", { name: "AIレビュー分析" })).toHaveCount(0);

    const dialog = page.getByRole("dialog", { name: "サイトを見るにはログインが必要です" });
    await page.getByRole("button", { name: "サイトを見る →" }).click();
    await page.keyboard.press("Escape");
    await expect(dialog).toHaveCount(0);

    // ログインすると、見ていた作品に戻る
    await page.getByRole("button", { name: "サイトを見る →" }).click();
    await expect(dialog.getByRole("link", { name: "ログインする" })).toBeFocused();
    await dialog.getByRole("link", { name: "ログインする" }).click();
    await page.locator("input[type=email]").fill("reviewer@example.com");
    await page.locator("input[type=password]").fill("password");
    await page.getByRole("button", { name: "ログイン", exact: true }).click();
    await expect(page).toHaveURL(/\/portfolio\/2$/);
    await expect(page.getByRole("link", { name: "サイトを見る →" })).toBeVisible();

    // 「編集」を押すと入力欄まで動き、書きかけなら離れる前に確かめる
    await page.getByRole("button", { name: "編集", exact: true }).click();
    await expect(page.getByRole("heading", { name: "レビューを編集する" })).toBeInViewport();
    await expect(page.locator("#review-technical")).toBeFocused();
    await page.locator("#review-comment").fill("書きかけ");
    await page.getByRole("link", { name: "一覧に戻る" }).click();
    const leave = page.getByRole("dialog", { name: "入力した内容が保存されていません" });
    await leave.getByRole("button", { name: "入力を続ける" }).click();
    await expect(page.locator("#review-comment")).toHaveValue("書きかけ");
    await page.getByRole("button", { name: "キャンセル" }).click();
    await page.getByRole("link", { name: "一覧に戻る" }).click(); // やめたあとは確かめない
    await expect(page).toHaveURL(/\/portfolios$/);
});

test("AIレビュー分析は、投稿者にだけ見える", async ({ page, browser }) => {
    const title = { name: "AIレビュー分析" };

    await login(page, "owner");
    await page.goto("/portfolio/2");
    await expect(page.getByRole("heading", title)).toBeVisible();
    await expect(page.getByText("見本の強みです。")).toBeVisible();
    await expect(page.getByText("技術力 4.0 / 5")).toBeVisible();
    await expect(page.getByText("見本のアドバイス")).toBeVisible();

    // テストでは AI のキーがないため失敗する。前の結果は残り、もう一度試せる
    await page.getByRole("button", { name: "もう一度分析する" }).click();
    await expect(page.getByRole("alert")).toContainText("うまく分析できませんでした");
    await expect(page.getByText("見本の強みです。")).toBeVisible();
    await expect(page.getByText("分析は、1つの作品につき1日1回です")).toBeVisible();

    // レビューがない作品では、ボタンを出さない
    await page.goto("/portfolio/13");
    await expect(page.getByText("レビューが届くと使えるようになります。")).toBeVisible();
    await expect(page.getByRole("button", { name: "強みと改善点を見る" })).toHaveCount(0);

    const other = await (await browser.newContext()).newPage();
    await login(other, "reviewer");
    await other.goto("/portfolio/2");
    await expect(other.getByRole("heading", { name: "レビュー", exact: true })).toBeVisible();
    await expect(other.getByRole("heading", title)).toHaveCount(0);
});

test("レビューの削除は、モーダルで確かめてから行う", async ({ page }) => {
    await login(page, "reviewer");
    await page.goto("/portfolio/3");
    await page.locator("form textarea").fill("消すレビュー");
    await page.locator("form select").first().selectOption("5");
    await page.getByRole("button", { name: "レビューを投稿", exact: true }).click();
    await expect(page.getByText("レビュー済みです")).toBeVisible();

    await page.getByRole("button", { name: "削除", exact: true }).click();
    const dialog = page.getByRole("dialog", { name: "このレビューを削除しますか？" });
    await expect(dialog.getByRole("button", { name: "キャンセル" })).toBeFocused();
    await page.keyboard.press("Escape");
    await expect(dialog).toHaveCount(0);
    await expect(page.getByText("消すレビュー")).toBeVisible();

    await page.getByRole("button", { name: "削除", exact: true }).click();
    await dialog.getByRole("button", { name: "削除する" }).click();
    await expect(page.getByText("レビューを削除しました")).toBeVisible();
    await expect(dialog).toHaveCount(0);
    await expect(page.getByText("消すレビュー")).toHaveCount(0);
});

test("ログインは入力がそろうと押せ、新規登録と再設定の画面へも進める", async ({ page }) => {
    await page.goto("/login");
    const form = page.locator(".auth-card");
    const submit = form.getByRole("button", { name: "ログイン", exact: true });
    await expect(submit).toBeDisabled();
    await page.locator("#email").fill("owner@example.com");
    await expect(submit).toBeDisabled();
    await page.locator("#password").fill("password");
    await expect(submit).toBeEnabled();

    await form.getByRole("link", { name: "新規登録", exact: true }).click();
    await expect(page).toHaveURL(/\/register$/);
    await page.goBack();
    await form.getByRole("link", { name: "パスワードを忘れた方", exact: true }).click();
    await expect(page).toHaveURL(/\/forgot-password$/);

    // 再設定の画面も、メールアドレスを入れるまで送れない
    await page.clock.install(); // 60秒待たずに、時計を進めて確かめる
    await page.goto("/forgot-password");
    const send = page.getByRole("button", { name: "再設定のリンクを送る" });
    await expect(send).toBeDisabled();
    await page.getByLabel("メールアドレス").fill(" ");
    await expect(send).toBeDisabled();
    await page.getByLabel("メールアドレス").fill("nobody@example.com");
    await send.click();
    await expect(page.getByRole("status")).toContainText("登録があれば、再設定のリンクをメールでお送りしました");

    // 同じメールアドレスには、60秒たつまで送れない（違うメールアドレスには、すぐ送れる）
    await expect(page.getByRole("button", { name: /^あと(60|5\d)秒で、もう一度送れます$/ })).toBeDisabled();
    await page.getByLabel("メールアドレス").fill("other@example.com");
    await expect(send).toBeEnabled();
    await page.getByLabel("メールアドレス").fill("nobody@example.com");
    await page.clock.runFor(61_000);
    await expect(send).toBeEnabled();

    await page.route("**/forgot-password", (route) => route.abort());
    await send.click();
    await expect(page.getByText("送れませんでした")).toBeVisible();
    await expect(page.getByRole("status")).toHaveCount(0);

    // メールのリンクを開いた画面は、2つの欄を入れるまで押せない
    await page.goto("/reset-password/token?email=owner@example.com");
    const reset = page.getByRole("button", { name: "パスワードを再設定" });
    await expect(reset).toBeDisabled();
    await page.locator("#password").fill("new-password");
    await expect(reset).toBeDisabled();
    await page.locator("#password_confirmation").fill("new-password");
    await expect(reset).toBeEnabled();
});

test("新規登録して、作品を投稿できる", async ({ page }) => {
    await page.goto("/register");
    await page.locator("#name").fill("新しい人");
    await page.locator("#email").fill("new@example.com");
    await page.locator("#password").fill("password123");
    await page.locator("#password_confirmation").fill("password123");
    await page.getByRole("button", { name: "パスワードを表示する", exact: true }).click(); // 目のアイコン
    await expect(page.locator("#password")).toHaveAttribute("type", "text");
    await expect(page.locator("#password_confirmation")).toHaveAttribute("type", "password"); // 押した欄だけ見える
    await page.getByRole("button", { name: "パスワードを隠す", exact: true }).click();
    await expect(page.locator("#password")).toHaveAttribute("type", "password");
    const submit = page.getByRole("button", { name: "登録する", exact: true });
    await expect(submit).toBeDisabled(); // 規約に同意するまでは押せない
    await page.getByRole("checkbox", { name: /に同意する/ }).check();
    for (const id of ["#name", "#email", "#password", "#password_confirmation"]) {
        const value = await page.locator(id).inputValue();
        await page.locator(id).fill(""); // 必須の項目が1つでも空なら押せない
        await expect(submit).toBeDisabled();
        await page.locator(id).fill(value);
        await expect(submit).toBeEnabled();
    }
    await submit.click();
    const message = page.getByText("新規登録が完了しました");
    await expect(message).toBeVisible();
    expect((await message.boundingBox()).y).toBeGreaterThan(64); // ヘッダーのボタンと重ならない

    await page.goto("/portfolios/create");
    await page.getByLabel("作品タイトル").fill("わたしの作品");
    await page.getByLabel("作品説明").fill("はじめての作品です");
    await page.getByLabel("サービスURL").fill("http://127.0.0.1:1/"); // 外のサイトにはつながない
    await page.getByLabel("タグ").click();
    await page.getByRole("button", { name: "Laravel", exact: true }).click();
    await page.getByRole("button", { name: "投稿", exact: true }).click();

    await expect(page.getByText("ポートフォリオを作成しました")).toBeVisible();
    await page.getByRole("button", { name: "検索", exact: true }).click();
    await expect(page.getByText("検索結果：14件")).toBeVisible();
});

test("必須の項目が入るまで投稿できず、断られたときは直す欄まで動く", async ({ page }) => {
    await login(page, "owner");
    await page.goto("/portfolios/create");
    const title = page.getByLabel("作品タイトル");
    const tags = page.getByLabel("タグ");
    const repository = page.getByLabel("このサービスのリポジトリURL（任意）");
    const submit = page.locator("form button[type=submit]");

    await expect(submit).toBeDisabled();
    await title.fill("わたしの作品");
    await page.getByLabel("作品説明").fill("   "); // 空白だけでは、入力したことにならない
    await page.getByLabel("サービスURL").fill("http://127.0.0.1:1/");
    await expect(submit).toBeDisabled();
    await page.getByLabel("作品説明").fill("説明");
    await tags.click();
    await page.getByRole("button", { name: "PHP", exact: true }).click();
    await expect(submit).toBeEnabled();
    await page.getByRole("heading", { name: "新規ポートフォリオ作成" }).click(); // 候補を閉じる

    // サーバーで断られたとき。送っている間は、ボタンの文字が変わる
    await repository.fill("https://example.com/" + "a".repeat(255));
    await page.route("**/portfolios", async (route) => {
        await new Promise((resolve) => setTimeout(resolve, 500));
        await route.continue();
    });
    await submit.click();
    await expect(submit).toHaveText("投稿中…");
    await expect(repository).toBeFocused();
    await expect(repository).toHaveAccessibleDescription("リポジトリURL は 255 文字以下で入力してください。");
    await expect(submit).toHaveText("投稿");
});

test("編集の画面で、選んであるタグは候補に出ず、すべて外すと更新できない", async ({ page }) => {
    await login(page, "owner");
    await page.goto("/portfolios/5/edit");
    const submit = page.getByRole("button", { name: "更新", exact: true });
    const option = page.getByRole("button", { name: "PHP", exact: true });
    await expect(submit).toBeEnabled();

    await page.getByLabel("タグ").click();
    await expect(page.getByRole("button", { name: "Ruby", exact: true })).toBeVisible();
    await expect(option).toHaveCount(0);

    await page.getByRole("button", { name: "PHPを外す" }).click();
    await page.getByLabel("タグ").click();
    await expect(option).toBeVisible();
    await expect(submit).toBeDisabled();
});

test("タグはEnterで選べて投稿されず、通信できないときは理由が出る", async ({ page }) => {
    await login(page, "owner");
    await page.goto("/portfolios/create");
    const submit = page.locator("form button[type=submit]");
    await page.getByLabel("作品タイトル").fill("わたしの作品");
    await page.getByLabel("作品説明").fill("説明");
    await page.getByLabel("サービスURL").fill("http://127.0.0.1:1/");
    let sent = 0;
    await page.route("**/portfolios", (route) => {
        sent++;
        return route.abort();
    });

    for (const name of ["PHP", "Ruby"]) {
        await page.getByLabel("タグ").fill(name.toLowerCase());
        await expect(page.getByRole("button", { name, exact: true })).toBeVisible();
        await page.keyboard.press("Enter");
        await expect(page.getByRole("button", { name: `${name}を外す` })).toBeVisible();
    }
    // 候補は、Escキーか、ほかの欄へ移ると閉じる
    const option = page.getByRole("button", { name: "Python", exact: true });
    const description = page.getByLabel("作品説明");
    for (const close of [() => page.keyboard.press("Escape"), () => description.focus()]) {
        await description.focus();
        await page.getByLabel("タグ").focus();
        await expect(option).toBeVisible();
        await close();
        await expect(option).toHaveCount(0);
    }
    await page.getByLabel("タグ").focus();
    await page.keyboard.press("Enter"); // 何も入れずにEnterを押しても、投稿しない
    expect(sent).toBe(0);
    await page.keyboard.press("Escape"); // 候補がボタンに重なるため閉じる

    await submit.click();
    await expect(page.getByRole("alert")).toContainText("通信できませんでした");
    expect(sent).toBe(1);
    await expect(submit).toBeEnabled();
    await expect(page.getByLabel("作品タイトル")).toHaveValue("わたしの作品");
});

test("書きかけで離れようとすると確かめ、何も変えていなければ確かめない", async ({ page }) => {
    await login(page, "owner");
    const dialog = page.getByRole("dialog", { name: "入力した内容が保存されていません" });
    const stay = dialog.getByRole("button", { name: "入力を続ける" });
    const leave = dialog.getByRole("button", { name: "移動する" });
    const back = page.getByRole("link", { name: "一覧に戻る" });
    const title = page.getByLabel("作品タイトル");
    const open = async () => {
        await page.goto("/portfolios");
        await page.getByRole("link", { name: "投稿", exact: true }).click();
        await page.waitForURL("**/portfolios/create");
    };

    // 何も変えていないとき
    await open();
    await back.click();
    await expect(page).toHaveURL(/\/portfolios$/);

    // リンクで離れるとき
    await open();
    await title.fill("書きかけ");
    await back.click();
    await expect(stay).toBeFocused();
    await stay.click();
    await expect(dialog).toHaveCount(0);
    await expect(title).toHaveValue("書きかけ");
    await back.click();
    await leave.click();
    await expect(page).toHaveURL(/\/portfolios$/);

    // ブラウザの「戻る」で離れるとき（続けて2回押しても、入力は残る）
    await open();
    await title.click();
    await page.keyboard.type("書きかけ2");
    for (let i = 0; i < 2; i++) {
        await page.goBack();
        await stay.click();
        await expect(title).toHaveValue("書きかけ2");
    }
    await page.goBack();
    await leave.click();
    await expect(page).toHaveURL(/\/portfolios$/);
    await expect(page.getByText("見本の作品10", { exact: true })).toBeVisible();

    // 書いた文を消して元に戻したときは、「戻る」1回で確かめずに戻る
    await open();
    await title.click();
    await page.keyboard.type("a");
    await page.keyboard.press("Backspace");
    await page.goBack();
    await expect(page).toHaveURL(/\/portfolios$/);
    await expect(dialog).toHaveCount(0);

    // タブを読み込み直すときは、ブラウザが確かめる
    await open();
    await title.click();
    await page.keyboard.type("書きかけ3");
    const asked = page.waitForEvent("dialog");
    const reload = page.reload().catch(() => {});
    const browserDialog = await asked;
    expect(browserDialog.type()).toBe("beforeunload");
    await browserDialog.accept();
    await reload;
});

test("作品の画像を選ぶと確認でき、外したり、保存できない理由を見たりできる", async ({ page }) => {
    await login(page, "owner");
    await page.goto("/portfolios/4/edit");
    const input = page.getByLabel("クリックまたはドラッグで追加");
    const preview = page.getByRole("img", { name: "選んだ画像" });

    await input.setInputFiles({ name: "memo.txt", mimeType: "text/plain", buffer: Buffer.from("a") });
    await expect(page.getByRole("alert")).toHaveText("JPEG・PNGの画像を選んでください");
    await input.setInputFiles({ name: "big.png", mimeType: "image/png", buffer: Buffer.alloc(2 * 1024 * 1024 + 1) });
    await expect(page.getByRole("alert")).toHaveText("2MBまでの画像を選んでください");

    // WebPは案内には書かないが、選べる
    await input.setInputFiles({ name: "work.webp", mimeType: "image/webp", buffer: Buffer.from("a") });
    await expect(preview).toHaveCount(1);
    await page.getByRole("button", { name: "画像を外す" }).click();

    await input.setInputFiles({ name: "work.png", mimeType: "image/png", buffer: PNG });
    await expect(preview).toBeVisible();
    await expect(page.getByRole("alert")).toHaveCount(0);
    await page.getByRole("button", { name: "画像を外す" }).click();
    await expect(preview).toHaveCount(0);

    // ドラッグして入れる
    const data = await page.evaluateHandle((base64) => {
        const transfer = new DataTransfer();
        const bytes = Uint8Array.from(atob(base64), (c) => c.charCodeAt(0));
        transfer.items.add(new File([bytes], "work.png", { type: "image/png" }));
        return transfer;
    }, PNG.toString("base64"));
    await page.getByText("クリックまたはドラッグで追加").dispatchEvent("drop", { dataTransfer: data });
    await expect(preview).toBeVisible();

    // このテストでは、画像の保存先につながらない
    await page.getByRole("button", { name: "更新", exact: true }).click();
    await expect(page.getByRole("alert")).toContainText("画像を保存できませんでした", { timeout: 15_000 });
    await expect(preview).toBeVisible(); // 選んだ画像は残る
});

test("点数だけのレビューもお知らせが届き、押すと作品が開き、読んだあとも残る", async ({ page, browser }) => {
    test.slow(); // お知らせが届くのを待つ
    const other = await (await browser.newContext()).newPage();
    await login(other, "editor");
    await other.goto("/portfolio/7");
    await other.locator("#review-technical").selectOption("3");
    await other.getByRole("button", { name: "レビューを投稿", exact: true }).click();
    await expect(other.getByText("レビュー済みです")).toBeVisible();

    await login(page, "owner");
    const bell = page.getByRole("button", { name: /^お知らせ(（|$)/ });
    const item = page.getByRole("button", { name: /さんから評価が届きました.*見本の作品7/s });
    await expect(bell).toHaveAccessibleName(/未読/);

    // 外を押すかEscキーで閉じる
    for (const close of [() => page.keyboard.press("Escape"), () => page.mouse.click(5, 300)]) {
        await bell.click();
        await expect(item).toBeVisible();
        await close();
        await expect(item).toHaveCount(0);
    }

    await bell.click();
    await expect(item).toContainText("たった今");
    await item.click();
    await expect(page).toHaveURL(/\/portfolio\/7#reviews$/);
    await expect(page.getByRole("heading", { name: "レビュー", exact: true })).toBeInViewport();

    // 一覧の画面から開いて「戻る」と、読んだことになっている
    await other.getByRole("button", { name: "編集", exact: true }).click();
    await other.locator("#review-technical").selectOption("5");
    await other.getByRole("button", { name: "更新", exact: true }).click();
    await expect(other.getByText("レビューを更新しました")).toBeVisible();
    const changed = page.getByRole("button", { name: /評価を変更しました.*見本の作品7/s });
    await page.goto("/notifications");
    await expect(changed).toContainText("未読");
    await changed.click();
    await expect(page).toHaveURL(/#reviews$/);
    await page.goBack();
    await expect(changed).not.toContainText("未読");
    await page.goto("/portfolio/7");

    // 読んだあとも、一覧の画面に残る
    await bell.click();
    await page.getByRole("link", { name: "すべてのお知らせを見る" }).click();
    await expect(page).toHaveURL(/\/notifications$/);
    await expect(item).toBeVisible();
    await expect(item).not.toContainText("未読");

    const readAll = page.getByRole("button", { name: "すべて既読にする" });
    if (await readAll.isEnabled()) await readAll.click();
    await expect(readAll).toBeDisabled();
    await expect(bell).toHaveAccessibleName("お知らせ");

    // トップ画面の件数は、開いたままでもベルと一緒に変わる
    await page.goto("/");
    const unread = page.getByRole("link", { name: /未読のお知らせ/ });
    await expect(unread).toContainText("0 件");
    await other.getByRole("button", { name: "編集", exact: true }).click();
    await other.locator("#review-technical").selectOption("4");
    await other.getByRole("button", { name: "更新", exact: true }).click();
    await expect(unread).toContainText("1 件", { timeout: 10000 });
});

test("スマホでも、お知らせとマイページを開け、下のボタンを押せる", async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await login(page, "owner");
    await page.goto("/portfolio/1");
    await expect(page).toHaveTitle("見本の作品1 - PortfolioReview");

    await page.getByRole("button", { name: /^お知らせ(（|$)/ }).click();
    await expect(page.getByRole("link", { name: "すべてのお知らせを見る" })).toBeInViewport({ ratio: 1 });
    await page.getByRole("button", { name: /^お知らせ(（|$)/ }).click();

    // 下の帯に隠れていると、押せずに失敗する
    await page.getByRole("link", { name: "一覧に戻る" }).click();
    await expect(page).toHaveURL(/\/portfolios$/);

    await page.getByRole("button", { name: "メニュー" }).click();
    await page.getByRole("link", { name: "マイページ" }).click();
    await expect(page).toHaveURL(/\/profile\/1$/);
});

test("マイページで評価を見られ、プロフィール編集へ進める（ほかの人のページには出ない）", async ({ page }) => {
    await login(page, "owner");
    await page.getByRole("button", { name: "見本作者" }).click();
    await page.getByRole("link", { name: "マイページ" }).click();
    await expect(page.getByRole("heading", { name: "投稿した作品" })).toBeVisible();
    await expect(page.getByText(/総合評価 \d\.\d/).first()).toBeVisible();
    await expect(page.getByText("画像はありません").first()).toBeVisible();
    await expect(page.getByText("（自分だけに表示）")).toBeVisible();
    const ownUrl = page.url();
    await page.getByRole("link", { name: "プロフィールを編集" }).click();
    await page.waitForURL("**/profile");

    await page.goto(ownUrl.replace(/\d+$/, (id) => Number(id) + 1));
    await expect(page.getByRole("heading", { name: "見本評価者" })).toBeVisible();
    await expect(page.getByText("まだポートフォリオは投稿されていません。")).toBeVisible();
    await expect(page.getByRole("link", { name: "プロフィールを編集" })).toHaveCount(0);
    await expect(page.getByText("メールアドレス")).toHaveCount(0);
});

test("パスワードを変えると、ほかの端末だけログアウトされる", async ({ page, browser }) => {
    await login(page, "reviewer");
    const other = await (await browser.newContext()).newPage();
    await login(other, "reviewer");

    await page.goto("/profile");
    await page.getByPlaceholder("現在のパスワードを入力してください").fill("password");
    await page.getByPlaceholder("パスワード(8文字以上)", { exact: true }).fill("newpassword");
    await page.getByPlaceholder("パスワード(確認)(8文字以上)").fill("newpassword");
    await page.getByRole("button", { name: "保存", exact: true }).last().click();
    await expect(page.getByText("パスワードを更新しました").first()).toBeVisible();

    await page.goto("/profile");
    await expect(page).toHaveURL(/\/profile$/);
    await other.goto("/profile");
    await expect(other).toHaveURL(/\/login$/);
});

test("Googleで登録した人は、「退会する」と入力して退会できる", async ({ page }) => {
    await login(page, "google");
    await page.goto("/profile");
    await expect(page.getByText("現在のパスワード")).toHaveCount(0);

    await page.getByRole("button", { name: "アカウント削除" }).click();
    const dialog = page.getByRole("dialog");
    await dialog.getByRole("button", { name: "アカウント削除" }).click();
    await expect(dialog.getByText("「退会する」と入力してください。")).toBeVisible();

    await dialog.getByRole("textbox").fill("退会する");
    await dialog.getByRole("button", { name: "アカウント削除" }).click();
    await expect(page.getByText("アカウントと関連データがすべて削除されました")).toBeVisible();
});

test("利用規約・プライバシーポリシー・お問い合わせを開ける", async ({ page }) => {
    for (const [url, title] of [["/terms", "利用規約"], ["/privacy", "プライバシーポリシー"], ["/contact", "お問い合わせ"]]) {
        await page.goto(url);
        await expect(page.getByRole("heading", { level: 1, name: title })).toBeVisible();
    }

    // 規約の中のリンクから、ポリシーとお問い合わせへ進める
    for (const [name, url] of [["プライバシーポリシー", /\/privacy$/], ["お問い合わせの画面", /\/contact$/]]) {
        await page.goto("/terms");
        await page.locator("section").getByRole("link", { name }).click();
        await expect(page).toHaveURL(url);
    }
});

test("ログインしていなくても、お問い合わせを送れる", async ({ page }) => {
    await page.goto("/contact");
    const submit = page.getByRole("button", { name: "送信する" });
    await page.getByLabel("お名前").fill("見本の人");
    await page.getByLabel("メールアドレス").fill("visitor@example.com");
    await expect(submit).toBeDisabled(); // 内容を書くまで押せない

    const content = page.getByLabel("お問い合わせ内容");
    const sent = page.getByText("お問い合わせを送信しました");
    for (const text of ["1回目", "2回目", "3回目"]) {
        await content.fill(text);
        await submit.click();
        await expect(content).toHaveValue(""); // 続けて送っても、前の文が残らない
        await expect(sent).toBeVisible();
    }

    // 送れなかったときは、書いた文を残し、前の「送信しました」は消す
    await content.fill("4回目");
    await submit.click();
    await expect(page.getByRole("alert")).toContainText("送信の回数が多すぎます");
    await expect(content).toHaveValue("4回目");
    await expect(sent).toHaveCount(0);

    // ログイン中は、名前とメールアドレスがはじめから入っている
    await login(page, "owner");
    await page.goto("/contact");
    await expect(page.getByLabel("お名前")).toHaveValue("見本作者");
    await expect(page.getByLabel("メールアドレス")).toHaveValue("owner@example.com");
});

test("ヘッダーの名前のメニューは、外を押すかEscキーで閉じる", async ({ page }) => {
    await login(page, "owner");
    const button = page.getByRole("button", { name: "見本作者" });
    const item = page.getByRole("link", { name: "プロフィール編集" });

    await button.click();
    await expect(item).toBeVisible();
    await page.mouse.click(5, 400);
    await expect(item).toHaveCount(0);

    await button.click();
    await page.keyboard.press("Escape");
    await expect(item).toHaveCount(0);
    await expect(button).toBeFocused();

    await button.click();
    await item.click();
    await page.waitForURL("**/profile");
});

test("トップ画面から、規約を開いたり、ログアウトしたりできる", async ({ page }) => {
    await page.goto("/");
    for (const name of ["ポートフォリオ一覧", "ログイン", "新規登録"]) {
        await expect(page.getByRole("link", { name })).toHaveCount(1); // ヘッダーにだけ出す
    }
    await page.getByRole("link", { name: "利用規約" }).click();
    await expect(page).toHaveURL(/\/terms$/);

    await login(page, "owner");
    await page.goto("/");
    await expect(page.getByRole("link", { name: /投稿した作品/ })).toHaveAttribute("href", /\/profile\/\d+$/);
    await expect(page.getByRole("link", { name: /未読のお知らせ/ })).toHaveAttribute("href", "/notifications");
    // 自分の作品は、レビューを待っている作品に出さない（ほかの人の作品があるかは、前のテストで変わる）
    await expect(page.getByRole("region", { name: "レビューを待っている作品" }).getByText("見本作者", { exact: true })).toHaveCount(0);
    await expect(page.getByRole("region", { name: "新しい作品" }).getByText("見本作者", { exact: true }).first()).toBeVisible();
    await expect(page.getByRole("link", { name: "ポートフォリオ投稿" })).toHaveCount(0); // ヘッダーにあるので、出さない
    await expect(page.getByRole("link", { name: "最初の作品を投稿する" })).toHaveCount(0); // まだ投稿していない人にだけ出す
    await page.getByRole("link", { name: "すべての作品を見る" }).click();
    await expect(page).toHaveURL(/\/portfolios$/);
    await page.goto("/");
    await expect(page.getByRole("region", { name: "新しい作品" }).getByRole("img").or(page.getByRole("region", { name: "新しい作品" }).getByText("画像はありません"))).toHaveCount(3);
    await page.getByRole("button", { name: "見本作者" }).click();
    await page.getByRole("button", { name: "ログアウト" }).click();
    await expect(page.getByRole("link", { name: "ログイン" })).toBeVisible();
    await expect(page.getByRole("button", { name: "見本作者" })).toHaveCount(0);
});

test("プロフィール画像を選ぶと確認でき、保存できないときは理由が出る", async ({ page }) => {
    await login(page, "owner");
    await page.goto("/profile");
    await page.locator("input[type=file]").setInputFiles({ name: "me.png", mimeType: "image/png", buffer: PNG });
    await expect(page.locator("form img").first()).toHaveAttribute("src", /^(blob|data):/);
    const first = await page.locator("form img").first().getAttribute("src");
    await page.getByLabel("画像を変更").setInputFiles({ name: "me2.png", mimeType: "image/png", buffer: PNG });
    await expect(page.locator("form img").first()).not.toHaveAttribute("src", first);
    await page.getByRole("button", { name: "画像を外す" }).click();
    await expect(page.locator("form img")).toHaveCount(0);
    await page.locator("input[type=file]").setInputFiles({ name: "me.png", mimeType: "image/png", buffer: PNG });

    // このテストでは、画像の保存先につながらない
    await page.getByRole("button", { name: "保存", exact: true }).first().click();
    await expect(page.getByText("画像を保存できませんでした")).toBeVisible({ timeout: 15_000 });
});

test("プロフィールは、名前が空だと直す欄が分かり、保存中は押せず、マイページに戻れる", async ({ page }) => {
    await login(page, "editor");
    await page.goto("/profile");
    const name = page.getByLabel("名前");
    const save = page.locator("form").first().locator("button[type=submit], button:not([type])").last();

    await name.fill("");
    await save.click();
    await expect(page.getByText("名前を入力してください")).toBeVisible();
    await expect(name).toBeFocused();
    await expect(name).toHaveAttribute("aria-invalid", "true");

    // サーバーで断られたときも、直す欄が選ばれる
    const email = page.getByLabel("メールアドレス");
    await name.fill("新しい名前");
    await email.fill("owner@example.com");
    await save.click();
    await expect(email).toBeFocused();
    await expect(page.getByText("既に登録されています")).toBeVisible();
    await email.fill("Editor@Example.com"); // 大文字は、小文字にそろえて保存する
    const tag = page.getByRole("button", { name: "見本の技術" });
    await tag.click();
    await expect(tag).toHaveAttribute("aria-pressed", "true");
    await page.route("**/profile", async (route) => {
        await new Promise((resolve) => setTimeout(resolve, 500));
        await route.continue();
    });
    await save.click();
    await expect(save).toHaveText("保存中…");
    await expect(save).toBeDisabled();
    await expect(page.getByText("プロフィール情報を更新しました")).toBeVisible();
    await expect(save).toHaveText("保存");
    await expect(email).toHaveValue("editor@example.com");

    await page.getByRole("link", { name: "マイページに戻る" }).click();
    await expect(page.getByRole("heading", { name: "新しい名前" })).toBeVisible();
});

test("作品の削除は、モーダルで確かめてから行い、失敗したら理由が出る", async ({ page }) => {
    await login(page, "owner");
    await page.goto("/portfolios/search?tag=Ruby");
    const card = page.locator("main div.grid > div", { hasText: "見本の作品13" });
    const open = card.getByRole("button", { name: "削除", exact: true });
    const dialog = page.getByRole("dialog", { name: "このポートフォリオを削除しますか？" });

    await open.click();
    await expect(dialog).toContainText("見本の作品13");
    await dialog.getByRole("button", { name: "キャンセル" }).click();
    await expect(dialog).toHaveCount(0);
    await expect(card).toBeVisible();

    await page.route("**/portfolio/13", (route) => route.abort());
    await open.click();
    await dialog.getByRole("button", { name: "削除する" }).click();
    await expect(dialog.getByRole("alert")).toContainText("削除できませんでした");
    await page.unroute("**/portfolio/13");

    await dialog.getByRole("button", { name: "削除する" }).click();
    await expect(page.getByText("ポートフォリオを削除しました")).toBeVisible();
    await expect(card).toHaveCount(0);
    await expect(page.getByText("検索結果：1件")).toBeVisible();
});
