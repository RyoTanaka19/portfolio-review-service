# ポートフォリオレビューサービス

![ポートフォリオレビューサービス](https://github.com/user-attachments/assets/ccbf9d39-73c8-4a54-8ad7-e3a5053b1469)

作ったポートフォリオを見せ合い、レビューをもらって改善につなげるサービスです。

## 作った理由

プログラミングスクールで初めてポートフォリオを公開したとき、ほかの人に使ってもらうことで、自分では気づけなかった改善点がたくさん見つかりました。また、ほかの人のサービスを使うことが、自分の学びにもなりました。

一方で、最初の卒業制作では「何を作ればよいか」がわからず、悩む時間が長くなりました。

この2つの経験から、**ほかの人の意見で作品を磨き、次の作品のアイデアも見つけられるサービス**を作りたいと考えました。

### 想定している利用者

- 作ったサービスを、ほかの人の意見で改善したい方
- 何を作ればよいか迷っていて、ほかの人の作品を参考にしたい方

## 主な機能

| 機能 | できること |
|---|---|
| 作品の投稿・検索 | 作品をタグ付きで投稿し、タグやユーザー名で探せる。画像は自分で選べ、選ばないときはサイトの紹介画像（OGP画像）が自動で表示される |
| レビュー | 技術力・使いやすさ・デザイン性・ユーザー目線の4項目とコメントで評価できる |
| お知らせ | レビューが届いたときや、自分のレビューが確認されたときにわかる |
| ランキング | 総合と4つの項目別に、評価の高い作品を見られる |
| アクセス分析 | 作品へのアクセス数を、日別と利用者のタグ別にグラフで見られる |
| AIレビュー分析 | 届いた点数とコメントをAIが分析し、強みと弱み・改善点・AI独自のアドバイスを伝える（投稿者だけが見られる） |
| お気に入り・シェア | 気になる作品を保存し、X（旧Twitter）でシェアできる |
| アカウント | メールアドレスまたはGoogleでログインし、プロフィールを編集できる |

### 新規登録・ログイン・パスワードの再設定・プロフィール編集

<img width="1920" height="996" alt="new-regitration-explanation" src="https://github.com/user-attachments/assets/3687edd4-dcb7-48c4-a985-dcad50e3908d" />

<img width="1911" height="996" alt="login-explanation" src="https://github.com/user-attachments/assets/478d1183-bffa-4ff1-8018-9f4ca3837f6a" />

<img width="1916" height="993" alt="password-reset-explanation" src="https://github.com/user-attachments/assets/2362c904-8c83-470c-a128-2cde0237f4c8" />

![profile-edit-show-explanation](https://github.com/user-attachments/assets/95633a9c-f4de-48df-a6d5-3e71c9f9b628)

### 作品の一覧・投稿

<img width="1100" height="648" alt="portfolio-list-explanation" src="https://github.com/user-attachments/assets/57056362-0a21-4f88-b10c-db94c3ab2252" />

![portfolio-post-explanation](https://github.com/user-attachments/assets/5ce73a5b-94f9-4091-974d-d593f1b8063d)

### レビュー・お知らせ

![portfolio-review-notificationexplanation](https://github.com/user-attachments/assets/d4d383c9-2b5d-4866-a5a3-41be9f5880be)

### ランキング

<img width="1921" height="922" alt="review-ranking-explanation" src="https://github.com/user-attachments/assets/0236d5d9-c683-48e7-90bc-a93d1b804fd3" />

### お気に入り

![bookmark-explanation](https://github.com/user-attachments/assets/f7dc7091-bdac-4c81-a9ae-8977df6ebd5d)

### アクセス分析

<img width="1921" height="931" alt="portfolio-access-explanation" src="https://github.com/user-attachments/assets/50717e85-5f97-4959-bc27-77ee1dd52563" />

### X（旧Twitter）でシェア

![twiiter-share-explanation](https://github.com/user-attachments/assets/b1ee5ffa-c276-42bb-8531-c2537b6d1b8c)

## 工夫した点

### 1. ランキングの点数を不正に上げられないようにした

自分の作品を自分で評価したり、同じ人が何度も評価したりすると、ランキングを操作できてしまいます。

- 自分の作品にはレビューできない
- レビューは1人1作品につき1回（あとから編集できる）
- 「確認済み」にできるのは、作品の投稿者だけ

画面で隠すだけでなくサーバーでも断り、同時に2回送られた場合に備えて、データベースの一意制約でも防いでいます。

### 2. 一覧の表示を、約10秒から0.1秒以下にした

以前は一覧を開くたびに、すべての作品のサイトへ順番にアクセスしてOGP画像を探していました。投稿・編集のときに1回だけ取得して保存する形に変えました。

| | 一覧の表示にかかる時間 |
|---|---|
| 変更前 | 約10.2秒 |
| 変更後 | 0.1秒以下 |

※ 返事に1秒かかるサイトの作品を10件並べて、手元の環境で計測

### 3. 入力されたURLから、サーバーの内部に入られないようにした

OGP画像を取得するとき、利用者が入力したURLへサーバーからアクセスします。内部のアドレスを入力されても見に行かないように、アクセス前に接続先を確かめています（SSRF対策）。転送先も毎回確かめ、時間は5秒、大きさは2MBで打ち切ります。

### 4. AIを、このサービスにしかない情報で使うようにした

以前は、サービスの悩みを自分で入力してAIに相談する機能でした。しかし、それは一般のAIサービスに直接聞いても同じです。そこで、この作品に実際に届いた点数とコメントをもとに、強みと弱み、改善点を伝える形に作り直しました。さらに、直すときに守りたい良さや、作品の目的に対して足りないものなど、レビューを読むだけでは気づきにくいこともAIが助言します。

- 平均点はサーバーで計算し、AIには分析と助言だけを任せる（AIの計算間違いを防ぐ）
- レビューした人の名前は、AIに送らない
- コメントに「満点と書いて」などの指示があっても、従わないようにAIに伝える
- 料金が増えすぎないように、1つの作品につき1日1回・1人1日3回・全体で1日30回までにし、レビューが変わったときだけ分析し直せるようにする

### 5. PRを作るたびに、自動でテストが動くようにした

GitHub Actionsで、本番と同じ種類のデータベース（PostgreSQL）を使って全テストを実行しています。他人の作品を編集・削除できないことなど、権限のテストも含みます。

さらに、Playwrightでブラウザを自動で動かし、新規登録から投稿まで、検索、レビューなどの画面の操作も確かめています。

## 使用技術

| 分類 | 技術 | 選んだ理由 |
|---|---|---|
| サーバー側 | PHP 8.2 / Laravel 12 | 認証・通知・入力チェックなど、必要な機能が標準でそろっているため |
| 画面 | React 18 / Inertia.js 2 / Tailwind CSS 3 | APIを別に作らずに、Laravelの認証やルートを使いながらReactで画面を作れるため |
| データベース | PostgreSQL 15 | 作品・レビュー・タグなど、関係のあるデータを制約で正しく保てるため |
| AI | Claude API（Claude Sonnet 5.6） | 日本語の文章の質と、料金のバランスがよいため |
| 画像の保存 | Cloudflare R2 | S3と同じ方法で使え、無料の範囲が広いため |
| ログイン | Laravel Breeze / Laravel Socialite（Google） | 安全な認証の仕組みを、自分で一から作らずに使えるため |
| グラフ | Chart.js | レビューとアクセスの傾向を、見てわかる形にするため |
| 開発環境・テスト | Docker / PHPUnit / Playwright / GitHub Actions | どの環境でも同じように動かし、確かめられるようにするため |

## ER図

![ER図](docs/er/er-diagram.png)
